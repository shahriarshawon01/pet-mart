<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Billing\Order;
use App\Core\Billing\Payment;
use App\Core\Billing\Subscription;
use App\Core\Sites\SiteContext;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Modules\Matrimony\Models\ContactRequest;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfilePhoto;
use App\Modules\Matrimony\Models\ProfileRevision;
use App\Modules\Matrimony\Models\Report;
use App\Modules\Matrimony\Models\SuccessStory;
use App\Modules\Matrimony\Models\Verification;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends AdminController
{
    public function stats(): JsonResponse
    {
        $byStatus = Profile::select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $from = now()->subDays(13)->startOfDay();
        $signups = Profile::where('created_at', '>=', $from)->selectRaw('DATE(created_at) as d, count(*) as n')->groupBy('d')->pluck('n', 'd');
        $revenue = Order::where('status', 'paid')->where('paid_at', '>=', $from)->selectRaw('DATE(paid_at) as d, sum(amount) as n')->groupBy('d')->pluck('n', 'd');
        $days = collect(range(0, 13))->map(fn ($i) => $from->copy()->addDays($i)->toDateString());

        return $this->ok([
            'profiles' => [
                'total' => (int) $byStatus->sum(),
                'by_status' => $byStatus,
                'verified' => Profile::whereNotNull('verified_at')->count(),
                'male' => Profile::where('status', 'active')->where('gender', 'male')->count(),
                'female' => Profile::where('status', 'active')->where('gender', 'female')->count(),
            ],
            'queues' => [
                'profiles' => (int) ($byStatus['pending'] ?? 0),
                'revisions' => ProfileRevision::where('status', 'pending')->count(),
                'photos' => ProfilePhoto::where('status', 'pending')->count(),
                'verifications' => Verification::where('status', 'pending')->count(),
                'payments' => Payment::where('status', 'pending')->count(),
                'contact_requests' => ContactRequest::where('status', 'pending')->count(),
                'reports' => Report::where('status', 'pending')->count(),
                'stories' => SuccessStory::where('status', 'pending')->count(),
                'deletion_requests' => DB::table('account_deletion_requests')->where('site_id', app(SiteContext::class)->id())->where('status', 'pending')->count(),
            ],
            'revenue' => [
                'today' => (float) Order::where('status', 'paid')->whereDate('paid_at', today())->sum('amount'),
                'month' => (float) Order::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
                'currency' => 'BDT',
            ],
            'subscriptions' => [
                'active_paid' => Subscription::current()->where('source', '!=', 'free')->count(),
                'expiring_week' => Subscription::current()->where('source', '!=', 'free')->whereBetween('ends_at', [now(), now()->addDays(7)])->count(),
            ],
            'trend' => [
                'labels' => $days->map(fn ($d) => Carbon::parse($d)->format('d M'))->values(),
                'signups' => $days->map(fn ($d) => (int) ($signups[$d] ?? 0))->values(),
                'revenue' => $days->map(fn ($d) => (float) ($revenue[$d] ?? 0))->values(),
            ],
        ]);
    }
}
