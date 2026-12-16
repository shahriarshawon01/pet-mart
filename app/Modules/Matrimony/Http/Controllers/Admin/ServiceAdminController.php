<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Models\User;
use App\Modules\Matrimony\Models\Appointment;
use App\Modules\Matrimony\Models\ClientAssignment;
use App\Modules\Matrimony\Models\Consultant;
use App\Modules\Matrimony\Models\Lead;
use App\Modules\Matrimony\Models\Profile;
use App\Rules\BdMobile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Assisted service: consultants (staff), weekly schedules, leave, appointments, dedicated executives, and sales leads. */
class ServiceAdminController extends AdminController
{
    public function consultants(): JsonResponse
    {
        return $this->ok(Consultant::with(['user:id,name,phone,email', 'schedules', 'leaves' => fn ($q) => $q->where('date', '>=', today())])->withCount(['appointments as upcoming' => fn ($q) => $q->where('start_at', '>=', now())->whereIn('status', ['requested', 'confirmed'])])->get());
    }

    public function saveConsultant(Request $request, ?int $id = null): JsonResponse
    {
        $data = $request->validate([
            'user_id' => [$id ? 'prohibited' : 'required', 'integer', 'unique:mat_consultants,user_id'],
            'branch' => ['nullable', 'string', 'max:60'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'schedules' => ['nullable', 'array', 'max:21'],
            'schedules.*.weekday' => ['required', 'integer', 'between:0,6'],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i', 'after:schedules.*.start_time'],
        ]);
        if (! $id) {
            abort_unless(User::whereKey($data['user_id'])->where('type', 1)->exists(), 422, 'A consultant must be a staff (admin panel) account.');
        }

        $consultant = DB::transaction(function () use ($data, $id) {
            $consultant = $id ? tap(Consultant::findOrFail($id))->update(collect($data)->only(['branch', 'bio', 'is_active'])->all())
                : Consultant::create(collect($data)->only(['user_id', 'branch', 'bio', 'is_active'])->all());
            if (array_key_exists('schedules', $data)) {
                $consultant->schedules()->delete();
                $consultant->schedules()->createMany($data['schedules'] ?? []);
            }

            return $consultant;
        });
        Audit::record('matrimony.consultant.saved', $consultant);

        return $this->ok(['id' => $consultant->id], 'Consultant saved.', $id ? 200 : 201);
    }

    public function addLeave(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date', 'after_or_equal:today'], 'note' => ['nullable', 'string', 'max:200']]);
        Consultant::findOrFail($id)->leaves()->updateOrCreate(['date' => $data['date']], ['note' => $data['note'] ?? null]);

        return $this->ok(null, 'Leave saved.');
    }

    public function appointments(Request $request): JsonResponse
    {
        $f = $request->validate(['status' => ['nullable', 'in:requested,confirmed,completed,cancelled,no_show'], 'consultant_id' => ['nullable', 'integer'], 'from' => ['nullable', 'date']]);
        $page = Appointment::query()
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['consultant_id'] ?? null, fn ($q, $v) => $q->where('consultant_id', $v))
            ->where('start_at', '>=', $f['from'] ?? today())
            ->with(['user:id,name,phone', 'consultant.user:id,name', 'profile:id,profile_code'])->orderBy('start_at')->paginate($this->perPage($request));

        return $this->ok($this->paginated($page, fn (Appointment $a) => $a->only(['id', 'start_at', 'end_at', 'mode', 'branch', 'status', 'notes']) + [
            'member' => $a->user?->only(['id', 'name', 'phone']), 'profile' => $a->profile?->profile_code, 'consultant' => $a->consultant?->user?->name,
        ]));
    }

    public function saveAppointment(Request $request, ?int $id = null): JsonResponse
    {
        $data = $request->validate([
            'user_id' => [$id ? 'prohibited' : 'required_without:profile_code', 'nullable', 'integer', 'exists:users,id'],
            'profile_code' => [$id ? 'prohibited' : 'nullable', 'string', 'exists:mat_profiles,profile_code'],
            'consultant_id' => ['required', 'integer', 'exists:mat_consultants,id'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'mode' => ['required', 'in:online,offline'],
            'branch' => ['nullable', 'string', 'max:60'],
            'status' => ['required', 'in:requested,confirmed,completed,cancelled,no_show'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $clash = Appointment::where('consultant_id', $data['consultant_id'])->whereNotIn('status', ['cancelled'])
            ->when($id, fn ($q) => $q->whereKeyNot($id))
            ->where('start_at', '<', $data['end_at'])->where('end_at', '>', $data['start_at'])->exists();
        abort_if($clash, 422, 'The consultant already has an appointment at this time.');

        if (! $id) {
            $profile = ! empty($data['profile_code']) ? Profile::where('profile_code', $data['profile_code'])->first() : Profile::where('user_id', $data['user_id'])->first();
            $data['user_id'] ??= $profile?->user_id;
            $data['profile_id'] = $profile?->id;
            unset($data['profile_code']);
        }
        $appointment = $id ? tap(Appointment::findOrFail($id))->update($data) : Appointment::create($data);
        Audit::record('matrimony.appointment.saved', $appointment, ['status' => $appointment->status]);

        return $this->ok(['id' => $appointment->id], 'Appointment saved.', $id ? 200 : 201);
    }

    public function assign(Request $request): JsonResponse
    {
        $data = $request->validate(['profile_code' => ['required', 'exists:mat_profiles,profile_code'], 'consultant_id' => ['nullable', 'integer', 'exists:mat_consultants,id']]);
        $profile = Profile::where('profile_code', $data['profile_code'])->firstOrFail();

        DB::transaction(function () use ($profile, $data, $request) {
            ClientAssignment::where('profile_id', $profile->id)->where('is_active', true)->update(['is_active' => false]);
            if ($data['consultant_id'] ?? null) {
                ClientAssignment::create(['profile_id' => $profile->id, 'consultant_id' => $data['consultant_id'], 'assigned_by' => $request->user()->id, 'is_active' => true]);
            }
        });
        Audit::record('matrimony.client.assigned', $profile, ['consultant_id' => $data['consultant_id'] ?? null]);

        return $this->ok(null, ($data['consultant_id'] ?? null) ? 'Dedicated executive assigned.' : 'Assignment removed.');
    }

    public function leads(Request $request): JsonResponse
    {
        $f = $request->validate(['status' => ['nullable', 'in:new,contacted,converted,lost'], 'mine' => ['nullable', 'boolean']]);
        $page = Lead::query()
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['mine'] ?? false, fn ($q) => $q->where('assigned_to', $request->user()->id))
            ->with('assignee:id,name')->latest()->paginate($this->perPage($request));

        return $this->ok($this->paginated($page, fn (Lead $l) => $l->toArray()));
    }

    public function saveLead(Request $request, ?int $id = null): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', new BdMobile],
            'email' => ['nullable', 'email', 'max:150'],
            'source' => ['nullable', 'string', 'max:60'],
            'interest' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:new,contacted,converted,lost'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $lead = $id ? tap(Lead::findOrFail($id))->update($data) : Lead::create($data);
        Audit::record('matrimony.lead.saved', $lead, ['status' => $lead->status]);

        return $this->ok(['id' => $lead->id], 'Lead saved.', $id ? 200 : 201);
    }
}
