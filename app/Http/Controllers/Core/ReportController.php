<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use App\Http\Controllers\HR\ApprovalController;
use App\Models\ApprovalRequest;
use App\Services\Core\StatsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Lịch sử & Báo cáo + API JSON cho Dashboard.
 */
class ReportController extends Controller
{
    public function __construct(protected StatsService $stats) {}

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        return view('core.reports.index', [
            'from' => $from,
            'to' => $to,
            'matrix' => $this->stats->approvalMatrix($from, $to),
            'avgHours' => $this->stats->avgProcessingHours($from, $to),
            'leavesByDept' => $this->stats->leavesByDepartment($from, $to),
            'topApprovers' => $this->stats->topApprovers($from, $to),
            'purchases' => $this->stats->purchasesByStatus($from, $to),
            'series' => $this->stats->monthlySeries(6),
        ]);
    }

    public function history(Request $request)
    {
        return view('core.reports.history', [
            'requests' => $this->historyQuery($request)->paginate(20)->withQueryString(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->historyQuery($request)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM để Excel đọc đúng tiếng Việt
            fputcsv($out, ['ID', 'Loại', 'Mã tham chiếu', 'Người gửi', 'Phòng ban', 'Trạng thái', 'Ngày gửi', 'Người xử lý cuối', 'Ngày xử lý', 'Ghi chú']);
            foreach ($rows as $r) {
                $last = $r->histories->whereIn('action', ['approved', 'rejected', 'cancelled'])->last();
                fputcsv($out, [
                    $r->id,
                    StatsService::TYPE_LABELS[$r->reference_type] ?? $r->reference_type,
                    $r->reference_id,
                    $r->requester?->name,
                    $r->requester?->department?->name,
                    StatsService::STATUS_LABELS[$r->status] ?? $r->status,
                    $r->created_at->format('d/m/Y H:i'),
                    $last?->actor?->name,
                    $last?->acted_at?->format('d/m/Y H:i'),
                    $last?->comment,
                ]);
            }
            fclose($out);
        }, 'lich-su-phe-duyet-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** API JSON cho DEV 2 vẽ biểu đồ: GET /core/api/stats */
    public function api(Request $request)
    {
        [$from, $to] = $this->range($request);

        return response()->json([
            'summary' => $this->stats->summary($request->user()),
            'series' => $this->stats->monthlySeries((int) $request->query('months', 6)),
            'low_stock' => $this->stats->lowStock(10),
            'approvals' => $this->stats->approvalMatrix($from, $to),
            'avg_processing_hours' => $this->stats->avgProcessingHours($from, $to),
            'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
        ]);
    }

    public static function referenceUrl(ApprovalRequest $r): ?string
    {
        return ApprovalController::referenceUrl($r);
    }

    protected function historyQuery(Request $request)
    {
        [$from, $to] = $this->range($request, now()->subMonths(3));

        return ApprovalRequest::with(['requester.department', 'histories.actor'])
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($request->query('type'), fn ($q, $t) => $q->where('reference_type', $t))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('q'), fn ($q, $s) => $q->whereHas('requester', fn ($u) => $u->where('name', 'like', "%{$s}%")))
            ->latest('id');
    }

    /** @return array{0: Carbon, 1: Carbon} */
    protected function range(Request $request, ?Carbon $defaultFrom = null): array
    {
        $from = $request->date('from') ?? ($defaultFrom ?? now()->startOfMonth()->subMonths(5));
        $to = $request->date('to') ?? now();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [Carbon::instance($from), Carbon::instance($to)];
    }
}
