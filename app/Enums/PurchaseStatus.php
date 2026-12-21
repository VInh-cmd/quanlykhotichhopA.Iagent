<?php

namespace App\Enums;

enum PurchaseStatus: string
{
    case DRAFT = 'draft';
    case PENDING_APPROVAL = 'pending_approval';
    case ORDERED = 'ordered';
    case RECEIVED = 'received';
    case PAID = 'paid';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::DRAFT => 'Draft',
            self::PENDING_APPROVAL => 'Chờ phê duyệt',
            self::ORDERED => 'Ordered',
            self::RECEIVED => 'Received',
            self::PAID => 'Paid',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::DRAFT => 'text-gray-600 bg-gray-50 border-gray-200',
            self::PENDING_APPROVAL => 'text-amber-700 bg-amber-50 border-amber-200',
            self::ORDERED => 'text-sky-700 bg-sky-50 border-sky-200',
            self::RECEIVED => 'text-green-700 bg-green-50 border-green-200',
            self::PAID => 'text-emerald-700 bg-emerald-50 border-emerald-200',
            self::CANCELLED => 'text-red-700 bg-red-50 border-red-200',
        };
    }
}
