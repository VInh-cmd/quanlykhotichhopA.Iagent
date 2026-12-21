<?php

namespace Tests\Feature\Warehouse;

use App\Enums\PurchaseStatus;
use App\Models\ApprovalRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Quy trình phê duyệt mua hàng: Draft -> Chờ phê duyệt -> (Procurement -> Approver) -> Ordered -> Nhập kho (Received).
 */
class PurchaseApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Queue::fake();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function draftPurchase(int $qty = 2): Purchase
    {
        $product = Product::where('sku', 'LAP-001')->firstOrFail();
        $purchase = Purchase::create([
            'invoice_number' => 'PO-FLOW-'.uniqid(),
            'supplier_id' => Supplier::firstOrFail()->id,
            'purchase_date' => now()->toDateString(),
            'status' => PurchaseStatus::DRAFT,
            'created_by' => $this->user('warehouse')->id,
            'total' => $qty * 18000000,
        ]);
        $purchase->items()->create([
            'product_id' => $product->id,
            'quantity' => $qty,
            'unit_price' => 18000000,
            'subtotal' => $qty * 18000000,
            'selling_price' => 18000000,
        ]);

        return $purchase;
    }

    public function test_purchase_goes_pending_then_ordered_after_both_approvers_then_receives_stock(): void
    {
        $warehouse = $this->user('warehouse');
        $purchase = $this->draftPurchase(2);
        $product = Product::where('sku', 'LAP-001')->firstOrFail();
        $stockBefore = $product->quantity;

        // 1. Gửi phê duyệt -> trạng thái Chờ phê duyệt (KHÔNG còn bị đặt thành Ordered ngay)
        $this->actingAs($warehouse)->post(route('warehouse.purchases.submit', $purchase))->assertSessionHas('success');
        $this->assertSame(PurchaseStatus::PENDING_APPROVAL, $purchase->refresh()->status);

        $approval = ApprovalRequest::where('reference_type', 'purchase')->where('reference_id', $purchase->id)->firstOrFail();
        $this->assertSame(1, $approval->current_step);

        // Nhập kho chưa được phép khi đơn chưa duyệt xong
        $this->actingAs($warehouse)->post(route('warehouse.purchases.receive', $purchase))->assertSessionHas('error');

        // 2. Bước 1 (Mua hàng) duyệt; người khác cùng vai trò không duyệt được thay bước đó
        $this->actingAs($this->user('warehouse'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('error');
        $this->actingAs($this->user('procurement'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('success');
        $this->assertSame(2, $approval->refresh()->current_step);
        $this->assertSame(PurchaseStatus::PENDING_APPROVAL, $purchase->refresh()->status);

        // 3. Bước 2 (Cấp phê duyệt) duyệt -> Ordered
        $this->actingAs($this->user('procurement'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('error');
        $this->actingAs($this->user('approver'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('success');
        $this->assertSame('approved', $approval->refresh()->status);
        $this->assertSame(PurchaseStatus::ORDERED, $purchase->refresh()->status);

        // 4. Kho xác nhận nhận hàng -> Received, cộng tồn kho
        $this->actingAs($warehouse)->post(route('warehouse.purchases.receive', $purchase))->assertSessionHas('success');
        $this->assertSame(PurchaseStatus::RECEIVED, $purchase->refresh()->status);
        $this->assertSame($stockBefore + 2, (int) $product->refresh()->quantity);
    }

    public function test_requester_cancel_returns_purchase_to_draft_so_it_can_be_resubmitted(): void
    {
        $warehouse = $this->user('warehouse');
        $purchase = $this->draftPurchase();
        $this->actingAs($warehouse)->post(route('warehouse.purchases.submit', $purchase));

        $approval = ApprovalRequest::where('reference_type', 'purchase')->where('reference_id', $purchase->id)->firstOrFail();
        app(ApprovalService::class)->cancel($approval, $warehouse->id);

        $this->assertSame('cancelled', $approval->refresh()->status);
        $this->assertSame(PurchaseStatus::DRAFT, $purchase->refresh()->status);

        // Có thể gửi lại
        $this->actingAs($warehouse)->post(route('warehouse.purchases.submit', $purchase))->assertSessionHas('success');
        $this->assertSame(PurchaseStatus::PENDING_APPROVAL, $purchase->refresh()->status);
    }

    public function test_rejection_at_any_step_cancels_purchase(): void
    {
        $warehouse = $this->user('warehouse');
        $purchase = $this->draftPurchase();
        $this->actingAs($warehouse)->post(route('warehouse.purchases.submit', $purchase));
        $approval = ApprovalRequest::where('reference_type', 'purchase')->where('reference_id', $purchase->id)->firstOrFail();

        $this->actingAs($this->user('procurement'))->post(route('hr.approvals.reject', $approval), ['comment' => 'Báo giá cao'])
            ->assertSessionHas('success');

        $this->assertSame('rejected', $approval->refresh()->status);
        $this->assertSame(PurchaseStatus::CANCELLED, $purchase->refresh()->status);
    }
}
