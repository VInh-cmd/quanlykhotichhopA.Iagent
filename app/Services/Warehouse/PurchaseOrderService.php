<?php

namespace App\Services\Warehouse;

use App\Enums\PurchaseStatus;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseQuotation;
use App\Services\ApprovalService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PurchaseOrderService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected ApprovalService $approvalService
    ) {}

    public function createProposal(array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $purchase = Purchase::create([
                'invoice_number' => 'PO-'.now()->format('Ymd-His'),
                'supplier_id' => $data['supplier_id'],
                'purchase_date' => $data['purchase_date'] ?? now()->toDateString(),
                'status' => PurchaseStatus::DRAFT,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
                'total' => 0,
            ]);

            $total = 0;
            foreach ($data['items'] as $item) {
                $qty = (int) $item['quantity'];
                $price = (int) $item['unit_price'];
                $subtotal = $qty * $price;
                $total += $subtotal;

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'subtotal' => $subtotal,
                    'selling_price' => $price,
                ]);
            }

            $purchase->update(['total' => $total]);

            if (! empty($data['quotations'])) {
                foreach ($data['quotations'] as $index => $quote) {
                    if (empty($quote['vendor_name']) || empty($quote['total_price'])) {
                        continue;
                    }
                    PurchaseQuotation::create([
                        'purchase_id' => $purchase->id,
                        'vendor_name' => $quote['vendor_name'],
                        'total_price' => (int) $quote['total_price'],
                        'is_selected' => $index === 0,
                        'notes' => $quote['notes'] ?? null,
                    ]);
                }
            }

            return $purchase->refresh();
        });
    }

    public function submitForApproval(Purchase $purchase, int $userId): void
    {
        if ($purchase->status !== PurchaseStatus::DRAFT) {
            throw new InvalidArgumentException('Chỉ đơn ở trạng thái Nháp mới có thể gửi phê duyệt.');
        }

        // Đơn chỉ chuyển sang Ordered khi luồng duyệt được phê duyệt xong (xem ApprovalService::onFinalized).
        DB::transaction(function () use ($purchase, $userId) {
            $this->approvalService->submit('purchase', $purchase->id, $userId);
            $purchase->update(['status' => PurchaseStatus::PENDING_APPROVAL]);
        });
    }

    public function markAsReceived(Purchase $purchase, int $userId): void
    {
        if ($purchase->status !== PurchaseStatus::ORDERED) {
            throw new InvalidArgumentException('Đơn mua hàng phải ở trạng thái Đã đặt/Chờ nhận mới có thể nhập kho.');
        }

        DB::transaction(function () use ($purchase, $userId) {
            foreach ($purchase->items as $item) {
                $this->inventoryService->recordTransaction(
                    productId: $item->product_id,
                    type: 'in',
                    quantity: $item->quantity,
                    userId: $userId,
                    referenceType: 'purchase',
                    referenceId: $purchase->id,
                    notes: "Nhập kho từ đơn mua {$purchase->invoice_number}"
                );
            }

            $purchase->update(['status' => PurchaseStatus::RECEIVED]);
        });
    }
}
