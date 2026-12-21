<?php

namespace App\Services\Core;

use App\Models\ApprovalHistory;
use App\Models\ApprovalRequest;
use App\Models\InventoryTransaction;
use App\Models\LeaveRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\HR\LeaveService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Số liệu cho Dashboard, Báo cáo và API JSON.
 * Gom nhóm theo tháng bằng PHP để chạy được cả MySQL lẫn SQLite.
 */
class StatsService
{
    public const TYPE_LABELS = ['leave' => 'Nghỉ phép', 'purchase' => 'Mua hàng', 'onboarding' => 'Onboarding'];

    public const STATUS_LABELS = ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', 'cancelled' => 'Đã huỷ'];

    public function __construct(
        protected ApprovalService $approvalService,
        protected LeaveService $leaveService
    ) {}

    /** Thẻ số liệu nhanh trên Dashboard. */
    public function summary(User $user): array
    {
        return [
            'pending_for_me' => $this->approvalService->pendingFor($user)->count(),
            'pending_total' => ApprovalRequest::where('status', 'pending')->count(),
            'leave_available' => $this->leaveService->availableDays($user, now()->year),
            'on_leave_today' => LeaveRequest::where('status', 'approved')
                ->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->count(),
            'products_total' => Product::where('is_active', true)->count(),
            'low_stock' => Product::where('is_active', true)->whereColumn('quantity', '<=', 'min_stock')->count(),
            'purchases_open' => Purchase::whereIn('status', ['draft', 'pending_approval', 'ordered'])->count(),
            'purchases_month_total' => (int) Purchase::where('status', '!=', 'cancelled')
                ->whereBetween('purchase_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('total'),
        ];
    }

    /** Nhãn 'mm/YYYY' cho N tháng gần nhất. */
    public function months(int $n = 6): Collection
    {
        return collect(CarbonPeriod::create(now()->startOfMonth()->subMonths($n - 1), '1 month', now()->startOfMonth()))
            ->map(fn (Carbon $d) => $d->format('Y-m'));
    }

    /** Chuỗi số liệu theo tháng cho biểu đồ. */
    public function monthlySeries(int $n = 6): array
    {
        $months = $this->months($n);
        $from = Carbon::createFromFormat('Y-m', $months->first())->startOfMonth();
        $fill = fn (Collection $grouped) => $months->mapWithKeys(fn ($m) => [$m => (float) ($grouped[$m] ?? 0)])->all();

        $tx = InventoryTransaction::where('created_at', '>=', $from)->get(['type', 'quantity', 'created_at']);
        $leaves = LeaveRequest::where('start_date', '>=', $from)->where('status', 'approved')->get(['days', 'start_date']);
        $purchases = Purchase::where('purchase_date', '>=', $from)->where('status', '!=', 'cancelled')->get(['total', 'purchase_date']);
        $approvals = ApprovalRequest::where('created_at', '>=', $from)->get(['status', 'created_at']);

        return [
            'labels' => $months->map(fn ($m) => Carbon::createFromFormat('Y-m', $m)->format('m/Y'))->values()->all(),
            'stock_in' => $fill($tx->where('type', 'in')->groupBy(fn ($t) => $t->created_at->format('Y-m'))->map->sum('quantity')),
            'stock_out' => $fill($tx->where('type', 'out')->groupBy(fn ($t) => $t->created_at->format('Y-m'))->map(fn ($g) => abs($g->sum('quantity')))),
            'leave_days' => $fill($leaves->groupBy(fn ($l) => $l->start_date->format('Y-m'))->map->sum('days')),
            'purchase_total' => $fill($purchases->groupBy(fn ($p) => Carbon::parse($p->purchase_date)->format('Y-m'))->map->sum('total')),
            'approvals' => $fill($approvals->groupBy(fn ($a) => $a->created_at->format('Y-m'))->map->count()),
        ];
    }

    public function lowStock(int $limit = 5): Collection
    {
        return Product::with('unit')->where('is_active', true)
            ->whereColumn('quantity', '<=', 'min_stock')
            ->orderByRaw('quantity - min_stock')
            ->limit($limit)->get(['id', 'name', 'sku', 'quantity', 'min_stock', 'unit_id']);
    }

    /** Số yêu cầu theo loại × trạng thái trong khoảng ngày. */
    public function approvalMatrix(Carbon $from, Carbon $to): array
    {
        $rows = ApprovalRequest::whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('reference_type, status, COUNT(*) as c')
            ->groupBy('reference_type', 'status')->get();

        $matrix = [];
        foreach (array_keys(self::TYPE_LABELS) as $type) {
            foreach (array_keys(self::STATUS_LABELS) as $status) {
                $matrix[$type][$status] = (int) ($rows->first(fn ($r) => $r->reference_type === $type && $r->status === $status)?->c ?? 0);
            }
        }

        return $matrix;
    }

    /** Thời gian xử lý trung bình (giờ) từ lúc gửi tới lúc có kết quả cuối, theo loại. */
    public function avgProcessingHours(Carbon $from, Carbon $to): array
    {
        $requests = ApprovalRequest::with('histories')
            ->whereIn('status', ['approved', 'rejected'])
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get();

        return $requests->groupBy('reference_type')->map(function ($group) {
            $hours = $group->map(function ($r) {
                $end = $r->histories->whereIn('action', ['approved', 'rejected'])->max('acted_at');

                return $end ? round($r->created_at->diffInMinutes($end) / 60, 1) : null;
            })->filter(fn ($h) => $h !== null);

            return $hours->count() ? round($hours->avg(), 1) : null;
        })->all();
    }

    public function leavesByDepartment(Carbon $from, Carbon $to): Collection
    {
        return LeaveRequest::with('user.department')
            ->where('status', 'approved')
            ->whereBetween('start_date', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->groupBy(fn ($l) => $l->user?->department?->name ?? 'Chưa có phòng ban')
            ->map(fn ($g) => ['requests' => $g->count(), 'days' => (float) $g->sum('days')])
            ->sortByDesc('days');
    }

    public function topApprovers(Carbon $from, Carbon $to, int $limit = 5): Collection
    {
        return ApprovalHistory::with('actor.role')
            ->whereIn('action', ['approved', 'rejected'])
            ->whereBetween('acted_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get()
            ->groupBy('actor_id')
            ->map(fn ($g) => [
                'name' => $g->first()->actor?->name,
                'role' => $g->first()->actor?->role?->name,
                'approved' => $g->where('action', 'approved')->count(),
                'rejected' => $g->where('action', 'rejected')->count(),
            ])
            ->sortByDesc(fn ($r) => $r['approved'] + $r['rejected'])
            ->take($limit)->values();
    }

    public function purchasesByStatus(Carbon $from, Carbon $to): Collection
    {
        return Purchase::whereBetween('purchase_date', [$from->toDateString(), $to->toDateString()])
            ->get(['status', 'total'])
            ->groupBy(fn ($p) => $p->status instanceof \BackedEnum ? $p->status->value : $p->status)
            ->map(fn ($g) => ['count' => $g->count(), 'total' => (int) $g->sum('total')]);
    }
}
