<?php

namespace Tests\Feature\HR;

use App\Jobs\RunAiAgentJob;
use App\Models\AiLog;
use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\OnboardingChecklist;
use App\Models\User;
use App\Services\AI\AIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function nextMonday(): string
    {
        return now()->addWeeks(2)->startOfWeek()->toDateString();
    }

    public function test_leave_goes_through_manager_then_hr_and_deducts_balance(): void
    {
        Queue::fake();
        $staff = $this->user('staff');
        $start = $this->nextMonday();
        $end = now()->addWeeks(2)->startOfWeek()->addDays(2)->toDateString(); // Thứ 2 -> Thứ 4 = 3 ngày

        $this->actingAs($staff)->post(route('hr.leaves.store'), [
            'leave_type' => 'annual', 'start_date' => $start, 'end_date' => $end, 'reason' => 'Về quê',
        ])->assertRedirect();

        $leave = LeaveRequest::firstOrFail();
        $this->assertEquals(3.0, (float) $leave->days);
        Queue::assertPushed(RunAiAgentJob::class, fn ($j) => $j->agentName === 'LeaveAgent');

        $approval = ApprovalRequest::where('reference_type', 'leave')->firstOrFail();
        $this->assertSame(1, $approval->current_step);

        // HR không duyệt được bước 1 (của manager)
        $this->actingAs($this->user('hr'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('error');

        // Manager cùng phòng IT duyệt bước 1
        $this->actingAs($this->user('manager'))->get(route('hr.approvals.index'))->assertSee('Nghỉ phép #'.$leave->id);
        $this->actingAs($this->user('manager'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('success');
        $this->assertSame(2, $approval->refresh()->current_step);
        $this->assertSame('pending', $leave->refresh()->status);

        // HR duyệt bước cuối
        $this->actingAs($this->user('hr'))->post(route('hr.approvals.approve', $approval), ['comment' => 'OK'])->assertSessionHas('success');
        $this->assertSame('approved', $approval->refresh()->status);
        $this->assertSame('approved', $leave->refresh()->status);
        // Quỹ phép được trừ ở đúng năm của đơn (test có thể chạy sang năm mới nên không lấy dòng đầu tiên)
        $this->assertEquals(3.0, (float) LeaveBalance::where('user_id', $staff->id)
            ->where('year', $leave->start_date->year)->value('used_days'));
        $this->assertSame(3, $approval->histories()->count()); // submitted + 2 approved

        $this->assertTrue(AuditLog::where('target_table', 'leave_requests')->where('event', 'updated')->exists());
    }

    public function test_reject_and_overlap_and_balance_rules(): void
    {
        Queue::fake();
        $staff = $this->user('staff');
        $start = $this->nextMonday();

        $this->actingAs($staff)->post(route('hr.leaves.store'), [
            'leave_type' => 'annual', 'start_date' => $start, 'end_date' => $start, 'reason' => 'Việc riêng',
        ]);
        // Trùng ngày -> báo lỗi
        $this->actingAs($staff)->post(route('hr.leaves.store'), [
            'leave_type' => 'sick', 'start_date' => $start, 'end_date' => $start, 'reason' => 'Ốm',
        ])->assertSessionHas('error');
        // Vượt quỹ phép
        $this->actingAs($staff)->post(route('hr.leaves.store'), [
            'leave_type' => 'annual', 'start_date' => now()->addMonths(2)->startOfMonth()->toDateString(),
            'end_date' => now()->addMonths(2)->startOfMonth()->addDays(25)->toDateString(), 'reason' => 'Du lịch',
        ])->assertSessionHas('error');

        $approval = ApprovalRequest::firstOrFail();
        $this->actingAs($this->user('manager'))->post(route('hr.approvals.reject', $approval), [])->assertSessionHasErrors('comment');
        $this->actingAs($this->user('manager'))->post(route('hr.approvals.reject', $approval), ['comment' => 'Đang cao điểm']);
        $this->assertSame('rejected', LeaveRequest::firstOrFail()->status);
    }

    public function test_leave_agent_detects_colleague_overlap_without_api_key(): void
    {
        Queue::fake();
        $start = $this->nextMonday();
        foreach (['it', 'staff'] as $u) { // cùng phòng IT
            $this->actingAs($this->user($u))->post(route('hr.leaves.store'), [
                'leave_type' => 'annual', 'start_date' => $start, 'end_date' => $start, 'reason' => 'Nghỉ',
            ]);
        }
        $leave = LeaveRequest::latest('id')->firstOrFail();

        $result = app(AIService::class)->run('LeaveAgent', 'leave', $leave->id);

        $this->assertStringContainsString('Trùng lịch nghỉ', implode(' ', $result['warnings']));
        $this->assertTrue(AiLog::where('agent_name', 'LeaveAgent')->exists());
        $this->actingAs($this->user('staff'))->get(route('hr.leaves.show', $leave))->assertOk()->assertSee('Trùng lịch nghỉ');
    }

    public function test_gemini_response_is_merged(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => '{"summary":"Nên duyệt.","warnings":["Cảnh báo từ AI"]}']]]]],
        ])]);
        Queue::fake();

        $this->actingAs($this->user('staff'))->post(route('hr.leaves.store'), [
            'leave_type' => 'annual', 'start_date' => $this->nextMonday(), 'end_date' => $this->nextMonday(), 'reason' => 'Nghỉ',
        ]);
        $result = app(AIService::class)->run('LeaveAgent', 'leave', LeaveRequest::firstOrFail()->id);

        $this->assertSame('Nên duyệt.', $result['summary']);
        $this->assertContains('Cảnh báo từ AI', $result['warnings']);
        Http::assertSent(fn ($r) => $r->hasHeader('x-goog-api-key', 'test-key'));
    }

    public function test_onboarding_flow(): void
    {
        Queue::fake();
        $newbie = User::factory()->create(['department_id' => $this->user('staff')->department_id]);

        $this->actingAs($this->user('staff'))->get(route('hr.onboarding.create'))->assertForbidden();
        $this->actingAs($this->user('hr'))->post(route('hr.onboarding.store'), [
            'employee_id' => $newbie->id, 'start_date' => now()->toDateString(),
        ])->assertRedirect(route('hr.onboarding.show', $newbie));

        $this->assertSame(7, OnboardingChecklist::where('employee_id', $newbie->id)->count());

        $itTask = OnboardingChecklist::where('assigned_role_slug', 'it')->firstOrFail();
        $this->actingAs($this->user('warehouse'))->post(route('hr.onboarding.tasks.update', $itTask), ['status' => 'completed'])->assertSessionHas('error');
        $this->actingAs($this->user('it'))->post(route('hr.onboarding.tasks.update', $itTask), ['status' => 'completed'])->assertSessionHas('success');
        $this->assertSame('completed', $itTask->refresh()->status);

        foreach (['hr', 'it', 'manager', 'admin'] as $u) {
            $this->actingAs($this->user($u))->get(route('hr.onboarding.index'))->assertOk();
            $this->actingAs($this->user($u))->get(route('hr.onboarding.show', $newbie))->assertOk();
        }
        $this->actingAs($this->user('admin'))->get(route('hr.audit-logs.index'))->assertOk()->assertSee('onboarding_checklists');
        $this->actingAs($this->user('admin'))->get(route('hr.ai-logs.index'))->assertOk();
        $this->actingAs($this->user('staff'))->get(route('hr.audit-logs.index'))->assertForbidden();
    }

    public function test_pages_render_and_purchase_reject_cancels_order(): void
    {
        Queue::fake();
        $staff = $this->user('staff');
        $this->actingAs($staff)->get(route('dashboard'))->assertOk()->assertSee('Nhân sự & phê duyệt', false)->assertSee('Chờ duyệt');
        $this->actingAs($this->user('admin'))->get(route('dashboard'))->assertOk()->assertSee('Nhật ký AI');
        $this->actingAs($staff)->get(route('hr.leaves.index'))->assertOk();
        $this->actingAs($staff)->get(route('hr.leaves.create'))->assertOk();
        $this->actingAs($this->user('hr'))->get(route('hr.leaves.index', ['scope' => 'all']))->assertOk();
        $this->actingAs($this->user('hr'))->get(route('hr.onboarding.create'))->assertOk();

        $purchase = \App\Models\Purchase::create([
            'invoice_number' => 'PO-TEST', 'supplier_id' => \App\Models\Supplier::first()->id,
            'purchase_date' => now(), 'status' => 'draft', 'created_by' => $this->user('warehouse')->id, 'total' => 100,
        ]);
        app(\App\Services\Warehouse\PurchaseOrderService::class)->submitForApproval($purchase, $this->user('warehouse')->id);
        $approval = ApprovalRequest::where('reference_type', 'purchase')->firstOrFail();

        $this->actingAs($this->user('procurement'))->get(route('hr.approvals.index'))->assertSee('Mua hàng #'.$purchase->id);
        $this->actingAs($this->user('procurement'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('success');
        $this->actingAs($this->user('approver'))->post(route('hr.approvals.reject', $approval), ['comment' => 'Vượt ngân sách']);
        $this->assertSame('cancelled', $purchase->refresh()->status->value);
    }
}
