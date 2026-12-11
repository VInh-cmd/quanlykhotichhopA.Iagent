<?php

namespace App\Services\AI;

use App\Jobs\RunAiAgentJob;
use App\Models\AiLog;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\OnboardingChecklist;
use App\Models\Purchase;
use App\Models\User;
use App\Services\HR\OnboardingService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * AI Agents (DEV 3).
 *
 * - analyze(): giữ nguyên contract cũ, đẩy việc phân tích vào Laravel Queue (chạy nền).
 * - run(): thực thi agent: gom dữ liệu thật từ DB -> luật kiểm tra cứng -> gửi Gemini tóm tắt/cảnh báo -> lưu ai_logs.
 *   Không có GEMINI_API_KEY hoặc Gemini lỗi thì vẫn lưu kết quả từ luật kiểm tra (không làm hỏng nghiệp vụ).
 *
 * Agents: LeaveAgent (leave), OnboardingAgent (onboarding), ProcurementAgent (purchase).
 */
class AIService
{
    public const AGENTS = [
        'LeaveAgent' => 'Cảnh báo trùng lịch nghỉ, kiểm tra quỹ phép, tóm tắt đơn nghỉ',
        'OnboardingAgent' => 'Kiểm tra hồ sơ/checklist onboarding còn thiếu hoặc trễ hạn',
        'ProcurementAgent' => 'So sánh báo giá, kiểm tra ngân sách đề xuất mua hàng',
    ];

    public function __construct(protected GeminiClient $gemini) {}

    /**
     * @return array{summary: string, warnings: array<int, string>}
     */
    public function analyze(string $agentName, string $referenceType, int $referenceId, array $payload = []): array
    {
        RunAiAgentJob::dispatch($agentName, $referenceType, $referenceId, $payload);

        return [
            'summary' => "[{$agentName}] Đang phân tích nền...",
            'warnings' => [],
        ];
    }

    /**
     * @return array{summary: string, warnings: array<int, string>}
     */
    public function run(string $agentName, string $referenceType, int $referenceId, array $payload = []): array
    {
        [$facts, $ruleWarnings, $fallbackSummary] = match ($agentName) {
            'LeaveAgent' => $this->leaveContext($referenceId),
            'OnboardingAgent' => $this->onboardingContext($referenceId),
            'ProcurementAgent' => $this->procurementContext($referenceId),
            default => [$payload, [], "Agent {$agentName} chưa được hỗ trợ."],
        };

        $summary = $fallbackSummary;
        $warnings = $ruleWarnings;

        if ($this->gemini->isConfigured() && $facts !== null) {
            try {
                $ai = $this->gemini->generateJson(
                    $this->systemPrompt($agentName),
                    json_encode([
                        'du_lieu' => $facts + ['payload' => $payload],
                        'canh_bao_tu_luat' => $ruleWarnings,
                    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
                );

                $summary = trim((string) ($ai['summary'] ?? '')) ?: $fallbackSummary;
                $warnings = array_values(array_unique(array_merge(
                    $ruleWarnings,
                    array_filter(array_map('strval', (array) ($ai['warnings'] ?? [])))
                )));
            } catch (Throwable $e) {
                Log::warning("AI {$agentName} lỗi, dùng kết quả luật kiểm tra", ['error' => $e->getMessage()]);
                $summary .= ' (AI tạm thời không phản hồi, kết quả từ luật kiểm tra.)';
            }
        }

        AiLog::create([
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'agent_name' => $agentName,
            'summary' => $summary,
            'warning_json' => $warnings,
        ]);

        return ['summary' => $summary, 'warnings' => $warnings];
    }

    public function latestFor(string $referenceType, int $referenceId): ?AiLog
    {
        return AiLog::where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->latest('id')
            ->first();
    }

    // ------------------------------------------------------------------ Agents

    /** @return array{0: ?array, 1: array<int,string>, 2: string} */
    protected function leaveContext(int $leaveId): array
    {
        $leave = LeaveRequest::with('user.department')->find($leaveId);
        if (! $leave) {
            return [null, [], 'Không tìm thấy đơn nghỉ phép.'];
        }

        $user = $leave->user;
        $warnings = [];

        $balance = LeaveBalance::firstOrNew(
            ['user_id' => $user->id, 'year' => $leave->start_date->year],
            ['total_days' => 12, 'used_days' => 0]
        );
        $remaining = (float) $balance->total_days - (float) $balance->used_days;

        if ($leave->leave_type === 'annual' && (float) $leave->days > $remaining) {
            $warnings[] = "Số ngày xin nghỉ ({$leave->days}) vượt quỹ phép năm còn lại ({$remaining} ngày).";
        }

        $overlapQuery = LeaveRequest::with('user')
            ->whereIn('status', ['pending', 'approved'])
            ->whereKeyNot($leave->id)
            ->whereDate('start_date', '<=', $leave->end_date)
            ->whereDate('end_date', '>=', $leave->start_date);

        $ownOverlap = (clone $overlapQuery)->where('user_id', $user->id)->count();
        if ($ownOverlap > 0) {
            $warnings[] = "Nhân viên đã có {$ownOverlap} đơn nghỉ khác trùng khoảng thời gian này.";
        }

        $colleagues = (clone $overlapQuery)
            ->where('user_id', '!=', $user->id)
            ->whereHas('user', fn ($q) => $q->where('department_id', $user->department_id))
            ->get();

        if ($colleagues->isNotEmpty()) {
            $names = $colleagues->pluck('user.name')->unique()->implode(', ');
            $warnings[] = "Trùng lịch nghỉ với đồng nghiệp cùng phòng: {$names}.";

            $deptSize = User::where('department_id', $user->department_id)->count();
            $off = $colleagues->pluck('user_id')->unique()->count() + 1;
            if ($deptSize > 0 && $off / $deptSize >= 0.5) {
                $warnings[] = "{$off}/{$deptSize} người của phòng {$user->department?->name} nghỉ cùng lúc (≥ 50%).";
            }
        }

        $noticeDays = now()->startOfDay()->diffInDays($leave->start_date, false);
        if ($noticeDays < 0) {
            $warnings[] = 'Ngày bắt đầu nghỉ đã qua (đơn nộp bù).';
        } elseif ($noticeDays < 2 && $leave->leave_type === 'annual') {
            $warnings[] = 'Đơn nghỉ phép năm nộp sát ngày (báo trước dưới 2 ngày).';
        }

        if ($leave->leave_type === 'sick' && (float) $leave->days > 2 && ! $leave->attachment_path) {
            $warnings[] = 'Nghỉ ốm trên 2 ngày nhưng chưa đính kèm giấy tờ y tế.';
        }

        $facts = [
            'nhan_vien' => $user->name,
            'phong_ban' => $user->department?->name,
            'loai_nghi' => $leave->leave_type,
            'tu_ngay' => $leave->start_date->toDateString(),
            'den_ngay' => $leave->end_date->toDateString(),
            'so_ngay' => (float) $leave->days,
            'ly_do' => $leave->reason,
            'quy_phep_con_lai' => $remaining,
            'dong_nghiep_trung_lich' => $colleagues->map(fn ($c) => [
                'ten' => $c->user->name,
                'tu' => $c->start_date->toDateString(),
                'den' => $c->end_date->toDateString(),
                'trang_thai' => $c->status,
            ])->values()->all(),
        ];

        $summary = "{$user->name} xin nghỉ {$leave->days} ngày ({$leave->start_date->format('d/m')} - {$leave->end_date->format('d/m/Y')}), "
            .'lý do: '.($leave->reason ?: 'không ghi').'. '
            .(count($warnings) ? count($warnings).' cảnh báo cần lưu ý.' : 'Không phát hiện vấn đề.');

        return [$facts, $warnings, $summary];
    }

    /** @return array{0: ?array, 1: array<int,string>, 2: string} */
    protected function onboardingContext(int $employeeId): array
    {
        $employee = User::with(['department', 'role'])->find($employeeId);
        if (! $employee) {
            return [null, [], 'Không tìm thấy nhân viên.'];
        }

        $tasks = OnboardingChecklist::where('employee_id', $employeeId)->get();
        $warnings = [];

        $existing = $tasks->pluck('task_name')->map(fn ($n) => mb_strtolower($n))->all();
        foreach (OnboardingService::DEFAULT_TASKS as $default) {
            if (! in_array(mb_strtolower($default['task_name']), $existing, true)) {
                $warnings[] = "Thiếu hạng mục bắt buộc: {$default['task_name']} ({$default['assigned_role_slug']}).";
            }
        }

        if (! $employee->department_id) {
            $warnings[] = 'Nhân viên mới chưa được gán phòng ban.';
        }

        $overdue = $tasks->filter(fn ($t) => $t->status !== 'completed' && $t->due_date && $t->due_date->isPast());
        foreach ($overdue as $t) {
            $warnings[] = "Trễ hạn: {$t->task_name} (phụ trách: {$t->assigned_role_slug}, hạn {$t->due_date->format('d/m/Y')}).";
        }

        $done = $tasks->where('status', 'completed')->count();
        $total = $tasks->count();

        $facts = [
            'nhan_vien_moi' => $employee->name,
            'phong_ban' => $employee->department?->name,
            'vai_tro' => $employee->role?->name,
            'checklist' => $tasks->map(fn ($t) => [
                'hang_muc' => $t->task_name,
                'phu_trach' => $t->assigned_role_slug,
                'trang_thai' => $t->status,
                'han' => $t->due_date?->toDateString(),
                'ghi_chu' => $t->notes,
            ])->values()->all(),
        ];

        $summary = "Onboarding {$employee->name}: hoàn thành {$done}/{$total} hạng mục"
            .($overdue->count() ? ", {$overdue->count()} hạng mục trễ hạn." : '.');

        return [$facts, $warnings, $summary];
    }

    /** @return array{0: ?array, 1: array<int,string>, 2: string} */
    protected function procurementContext(int $purchaseId): array
    {
        $purchase = Purchase::with(['items.product', 'quotations', 'supplier'])->find($purchaseId);
        if (! $purchase) {
            return [null, [], 'Không tìm thấy đề xuất mua hàng.'];
        }

        $warnings = [];
        $budget = (float) config('services.ai.purchase_budget', 50000000);
        $total = (float) $purchase->total;

        if ($total > $budget) {
            $warnings[] = 'Tổng giá trị '.number_format($total).' đ vượt hạn mức ngân sách '.number_format($budget).' đ.';
        }

        $quotes = $purchase->quotations;
        if ($quotes->count() < 3) {
            $warnings[] = "Chỉ có {$quotes->count()} báo giá (khuyến nghị tối thiểu 3 để so sánh).";
        }

        if ($quotes->isNotEmpty()) {
            $cheapest = $quotes->sortBy('total_price')->first();
            $selected = $quotes->firstWhere('is_selected', true);
            if ($selected && $selected->id !== $cheapest->id && $selected->total_price > $cheapest->total_price) {
                $diff = $selected->total_price - $cheapest->total_price;
                $warnings[] = "Báo giá được chọn ({$selected->vendor_name}) đắt hơn báo giá thấp nhất ({$cheapest->vendor_name}) "
                    .number_format($diff).' đ.';
            }
        }

        foreach ($purchase->items as $item) {
            $ref = (float) ($item->product?->purchase_price ?? 0);
            if ($ref > 0 && $item->unit_price > $ref * 1.2) {
                $pct = round(($item->unit_price / $ref - 1) * 100);
                $warnings[] = "Đơn giá {$item->product->name} cao hơn giá nhập tham chiếu {$pct}%.";
            }
        }

        $facts = [
            'ma_de_xuat' => $purchase->invoice_number,
            'nha_cung_cap' => $purchase->supplier?->name,
            'tong_tien' => $total,
            'han_muc_ngan_sach' => $budget,
            'mat_hang' => $purchase->items->map(fn ($i) => [
                'ten' => $i->product?->name,
                'so_luong' => $i->quantity,
                'don_gia' => $i->unit_price,
                'gia_tham_chieu' => $i->product?->purchase_price,
            ])->values()->all(),
            'bao_gia' => $quotes->map(fn ($q) => [
                'nha_cung_cap' => $q->vendor_name,
                'tong_gia' => $q->total_price,
                'duoc_chon' => (bool) $q->is_selected,
            ])->values()->all(),
        ];

        $summary = "Đề xuất {$purchase->invoice_number}: {$purchase->items->count()} mặt hàng, tổng ".number_format($total)
            ." đ, {$quotes->count()} báo giá.";

        return [$facts, $warnings, $summary];
    }

    protected function systemPrompt(string $agentName): string
    {
        $role = self::AGENTS[$agentName] ?? 'Phân tích dữ liệu nghiệp vụ';

        return <<<PROMPT
Bạn là {$agentName} trong hệ thống quản lý kho & nhân sự của doanh nghiệp. Nhiệm vụ: {$role}.
Bạn nhận JSON gồm "du_lieu" (dữ liệu thật từ hệ thống) và "canh_bao_tu_luat" (cảnh báo hệ thống đã phát hiện).
Yêu cầu:
- Viết "summary": 1-3 câu tiếng Việt, ngắn gọn, giúp người duyệt nắm nhanh và nêu khuyến nghị (duyệt / cân nhắc / bổ sung).
- "warnings": CHỈ thêm cảnh báo MỚI suy ra từ dữ liệu, không lặp lại canh_bao_tu_luat, không bịa số liệu. Không có thì trả [].
Chỉ trả về JSON đúng dạng: {"summary": "...", "warnings": ["..."]}
PROMPT;
    }
}
