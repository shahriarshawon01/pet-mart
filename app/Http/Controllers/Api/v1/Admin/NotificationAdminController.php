<?php

namespace App\Http\Controllers\Api\v1\Admin;

use App\Core\Admin\PendingCounts;
use App\Models\Product;
use App\Services\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The admin bell. Alerts from every site share one list; each item says which site it belongs to and
 * where to go. Pet listing alerts (ListingSubmitted) and generic alerts (AdminAlert) are presented the same way.
 */
class NotificationAdminController extends AdminController
{
    /** Where the current state of each kind of subject lives, so the bell can show "Approved", "Rejected", … */
    private const SUBJECT_TABLES = [
        'mat_profile' => 'mat_profiles',
        'mat_revision' => 'mat_profile_revisions',
        'mat_verification' => 'mat_verifications',
        'mat_report' => 'mat_reports',
        'mat_story' => 'mat_success_stories',
        'payment' => 'payments',
        'deletion' => 'account_deletion_requests',
    ];

    public function index(Request $request): JsonResponse
    {
        $request->validate(['filter' => ['nullable', 'in:all,unread'], 'site' => ['nullable', 'in:all,pet,matrimony']]);
        $user = $request->user();
        $site = $request->input('site', 'all');

        $page = $user->notifications()
            ->when($request->input('filter') === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($site !== 'all', fn ($q) => $q->where('site', $site))
            ->paginate($this->perPage($request, 10));

        $items = collect($page->items());
        $states = $this->subjectStates($items);

        $result = $this->paginated($page, fn (DatabaseNotification $n) => $this->present($n, $states));
        $result += $this->counts($request);

        return $this->ok($result);
    }

    /** Polled by the bell: unread counts, the newest alert (for the toast) and sidebar badge counts. */
    public function summary(Request $request): JsonResponse
    {
        $latest = $request->user()->unreadNotifications()->first();

        return $this->ok($this->counts($request) + [
            'latest' => $latest ? $this->present($latest, $this->subjectStates(collect([$latest]))) : null,
            'badges' => PendingCounts::all(),
        ]);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return $this->ok($this->counts($request));
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->validate(['site' => ['nullable', 'in:all,pet,matrimony']]);
        $site = $request->input('site', 'all');
        $request->user()->unreadNotifications()->when($site !== 'all', fn ($q) => $q->where('site', $site))->update(['read_at' => now()]);

        return $this->ok($this->counts($request), 'Notifications marked as read.');
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->delete();

        return $this->ok($this->counts($request));
    }

    private function counts(Request $request): array
    {
        $bySite = $request->user()->unreadNotifications()->reorder()
            ->selectRaw("COALESCE(site, 'pet') as s, count(*) as n")->groupBy('s')->pluck('n', 's');

        return [
            'unread_count' => (int) $bySite->sum(),
            'unread_by_site' => ['pet' => (int) ($bySite['pet'] ?? 0), 'matrimony' => (int) ($bySite['matrimony'] ?? 0)],
        ];
    }

    /** Current status of every subject on this page, keyed by subject_key. Two small queries per kind at most. */
    private function subjectStates(Collection $items): array
    {
        $states = [];

        $productIds = $items->pluck('product_id')->filter()->unique();
        if ($productIds->isNotEmpty()) {
            Product::withTrashed()->whereIn('id', $productIds)->get(['id', 'status', 'deleted_at'])
                ->each(function (Product $p) use (&$states) {
                    $states['product:'.$p->id] = $p->trashed() ? 'deleted' : $p->status;
                });
        }

        $grouped = $items->pluck('subject_key')->filter()->unique()
            ->map(fn ($key) => explode(':', $key, 2))->filter(fn ($parts) => count($parts) === 2)
            ->groupBy(fn ($parts) => $parts[0]);

        foreach ($grouped as $type => $parts) {
            $ids = collect($parts)->pluck(1)->map(fn ($id) => (int) $id)->all();
            if (isset(self::SUBJECT_TABLES[$type])) {
                $table = self::SUBJECT_TABLES[$type];
                foreach (DB::table($table)->whereIn('id', $ids)->pluck('status', 'id') as $id => $status) {
                    $states["$type:$id"] = $status;
                }
            } elseif ($type === 'mat_photos') {
                // per member: "pending" while any photo still waits
                $waiting = DB::table('mat_profile_photos')->whereIn('profile_id', $ids)->where('status', 'pending')->pluck('profile_id')->unique()->all();
                foreach ($ids as $id) {
                    $states["mat_photos:$id"] = in_array($id, $waiting) ? 'pending' : 'reviewed';
                }
            }
        }

        return $states;
    }

    private function present(DatabaseNotification $n, array $states): array
    {
        $d = $n->data;
        $site = $n->site ?? ($d['site'] ?? 'pet');
        $status = $n->subject_key ? ($states[$n->subject_key] ?? 'deleted') : null;

        if (isset($d['product_id'])) { // pet listing alert
            $price = $d['is_free'] ?? false ? 'Free' : (isset($d['price']) ? '৳'.number_format((float) $d['price']) : null);
            $pending = $status === 'pending';

            return $this->item($n, $site, [
                'title' => $n->type === 'listing_resubmitted' ? 'Listing edited, needs review' : 'New listing request',
                'message' => '“'.($d['title'] ?? 'Listing').'”',
                'meta' => array_values(array_filter([$d['seller_name'] ?? null, $d['category'] ?? null, $price])),
                'image' => ImageStorage::url($d['image'] ?? null),
                'link' => $status === 'deleted' ? null : ($pending ? '/admin/pet-mart/moderation' : '/admin/pet-mart/listings').'?listing='.$d['product_id'],
                'status' => $status,
            ]);
        }

        return $this->item($n, $site, [
            'title' => $d['title'] ?? 'Notification',
            'message' => $d['message'] ?? '',
            'meta' => $d['meta'] ?? [],
            'image' => $d['image'] ?? null,
            'link' => $d['link'] ?? null,
            'status' => $status,
        ]);
    }

    private function item(DatabaseNotification $n, string $site, array $fields): array
    {
        return [
            'id' => $n->id,
            'type' => $n->type,
            'site' => $site,
            'is_read' => $n->read_at !== null,
            'created_at' => $n->created_at?->toIso8601String(),
        ] + $fields;
    }
}
