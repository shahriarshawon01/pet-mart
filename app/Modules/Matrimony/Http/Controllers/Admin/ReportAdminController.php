<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Modules\Matrimony\Enums\ProfileStatus;
use App\Modules\Matrimony\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportAdminController extends AdminController
{
    public function index(Request $request): JsonResponse
    {
        $status = $request->validate(['status' => ['nullable', 'in:pending,actioned,dismissed']])['status'] ?? 'pending';
        $page = Report::where('status', $status)->with(['reason:id,name', 'reporter:id,profile_code', 'target:id,profile_code,display_name,status'])->oldest()->paginate($this->perPage($request));
        $totals = Report::whereIn('target_profile_id', collect($page->items())->pluck('target_profile_id'))->select('target_profile_id', DB::raw('count(*) as n'))->groupBy('target_profile_id')->pluck('n', 'target_profile_id');

        return $this->ok($this->paginated($page, fn (Report $r) => [
            'id' => $r->id, 'reason' => $r->reason?->name, 'note' => $r->note, 'status' => $r->status, 'admin_note' => $r->admin_note,
            'reporter' => $r->reporter?->profile_code, 'created_at' => $r->created_at?->toIso8601String(),
            'target' => $r->target ? ['id' => $r->target->id, 'code' => $r->target->profile_code, 'name' => $r->target->display_name, 'status' => $r->target->status->value] : null,
            'reports_on_profile' => (int) ($totals[$r->target_profile_id] ?? 1),
        ]));
    }

    /** dismiss = no problem found; suspend = hide the reported profile (all its pending reports are closed). */
    public function resolve(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['action' => ['required', 'in:dismiss,suspend'], 'note' => ['required', 'string', 'min:3', 'max:500']]);
        $report = Report::with('target')->findOrFail($id);

        DB::transaction(function () use ($report, $data, $request) {
            $values = ['status' => $data['action'] === 'dismiss' ? 'dismissed' : 'actioned', 'admin_note' => $data['note'], 'handled_by' => $request->user()->id, 'handled_at' => now()];
            if ($data['action'] === 'suspend' && $report->target) {
                $report->target->update(['status' => ProfileStatus::Suspended->value, 'rejection_reason' => $data['note']]);
                Report::where('target_profile_id', $report->target_profile_id)->where('status', 'pending')->update($values);
            }
            $report->update($values);
            Audit::record('matrimony.report.'.$data['action'], $report, ['note' => $data['note']]);
        });

        return $this->ok(null, $data['action'] === 'suspend' ? 'Profile suspended and reports closed.' : 'Report dismissed.');
    }
}
