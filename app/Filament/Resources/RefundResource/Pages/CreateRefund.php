<?php

namespace App\Filament\Resources\RefundResource\Pages;

use App\Enums\RefundStatus;
use App\Filament\Resources\RefundResource;
use App\Models\Order;
use Filament\Resources\Pages\CreateRecord;

class CreateRefund extends CreateRecord
{
    protected static string $resource = RefundResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $order = Order::query()->findOrFail($data['order_id']);
        $data['customer_id'] = $order->customer_id;
        $data['currency'] = $order->currency;
        $data['status'] = RefundStatus::Requested->value;
        $data['requested_by_type'] = 'staff';
        $data['is_demo'] = $order->is_demo;

        return $data;
    }
}
