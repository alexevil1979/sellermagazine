<?php

namespace App\Services\Refunds;

use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\DigitalInventory;
use App\Models\Refund;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Notifications\NotificationService;
use App\Services\Orders\OrderService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RefundService
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly AuditLogService $auditLogService,
        private readonly NotificationService $notifications,
    ) {
    }

    public function approve(Refund $refund, User $actor, ?string $notes = null): Refund
    {
        if (! in_array($refund->status, [RefundStatus::Requested, RefundStatus::UnderReview], true)) {
            throw new InvalidArgumentException("Refund #{$refund->id} cannot be approved from [{$refund->status->value}].");
        }

        return $this->updateDecision(
            refund: $refund,
            toStatus: RefundStatus::Approved,
            actor: $actor,
            notes: $notes ?: 'Refund approved for payout',
            auditAction: 'refund.approved',
        );
    }

    public function reject(Refund $refund, User $actor, string $notes): Refund
    {
        if (! in_array($refund->status, [RefundStatus::Requested, RefundStatus::UnderReview, RefundStatus::Approved], true)) {
            throw new InvalidArgumentException("Refund #{$refund->id} cannot be rejected from [{$refund->status->value}].");
        }

        $updated = DB::transaction(function () use ($refund, $actor, $notes): Refund {
            $updated = $this->updateDecision(
                refund: $refund,
                toStatus: RefundStatus::Rejected,
                actor: $actor,
                notes: $notes,
                auditAction: 'refund.rejected',
            );

            $order = $updated->order()->first();
            if ($order && $order->status === OrderStatus::RefundPending) {
                $this->orderService->transitionStatus(
                    order: $order,
                    toStatus: OrderStatus::ManualReview,
                    comment: "Refund #{$updated->id} rejected: {$notes}",
                    actor: $actor,
                );
            }

            return $updated;
        });

        $this->notifications->notifyRefundUpdated($updated);

        return $updated;
    }

    public function complete(
        Refund $refund,
        User $actor,
        ?string $providerRefundId = null,
        ?string $notes = null,
        bool $revokeCodes = false,
    ): Refund {
        if (! in_array($refund->status, [RefundStatus::Requested, RefundStatus::UnderReview, RefundStatus::Approved], true)) {
            throw new InvalidArgumentException("Refund #{$refund->id} cannot be completed from [{$refund->status->value}].");
        }

        $completed = DB::transaction(function () use ($refund, $actor, $providerRefundId, $notes, $revokeCodes): Refund {
            /** @var Refund $locked */
            $locked = Refund::query()->with(['order.items', 'payment'])->lockForUpdate()->findOrFail($refund->id);
            $history = $locked->history ?? [];
            $history[] = [
                'status' => RefundStatus::Completed->value,
                'actor' => $actor->email,
                'at' => now()->toIso8601String(),
                'note' => $notes ?: 'Refund completed',
                'provider_refund_id' => $providerRefundId,
            ];

            $oldStatus = $locked->status->value;
            $locked->update([
                'status' => RefundStatus::Completed,
                'decision_notes' => $notes ?: $locked->decision_notes,
                'provider_refund_id' => $providerRefundId ?: $locked->provider_refund_id,
                'processed_by' => $actor->id,
                'processed_at' => now(),
                'history' => $history,
            ]);

            if ($locked->payment) {
                $locked->payment->update(['status' => PaymentStatus::Refunded]);
            }

            $order = $locked->order;
            if ($order) {
                if ($order->status !== OrderStatus::RefundPending && $order->status->isPaidState()) {
                    $order = $this->orderService->transitionStatus(
                        order: $order,
                        toStatus: OrderStatus::RefundPending,
                        comment: "Preparing refund #{$locked->id}",
                        actor: $actor,
                    );
                }

                if ($order->status === OrderStatus::RefundPending) {
                    $this->orderService->transitionStatus(
                        order: $order,
                        toStatus: OrderStatus::Refunded,
                        comment: $notes ?: "Refund #{$locked->id} completed",
                        actor: $actor,
                    );
                }

                if ($revokeCodes) {
                    $itemIds = $order->items->pluck('id')->all();
                    if ($itemIds !== []) {
                        DigitalInventory::query()
                            ->whereIn('order_item_id', $itemIds)
                            ->update([
                                'status' => InventoryStatus::Revoked->value,
                                'notes' => "Revoked on refund #{$locked->id}",
                            ]);
                    }
                }
            }

            $this->auditLogService->log(
                action: 'refund.completed',
                auditable: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => RefundStatus::Completed->value,
                    'provider_refund_id' => $providerRefundId,
                    'revoke_codes' => $revokeCodes,
                ],
                actor: $actor,
            );

            return $locked->fresh(['order', 'customer', 'payment']);
        });

        $this->notifications->notifyRefundUpdated($completed);

        return $completed;
    }

    private function updateDecision(
        Refund $refund,
        RefundStatus $toStatus,
        User $actor,
        string $notes,
        string $auditAction,
    ): Refund {
        $history = $refund->history ?? [];
        $history[] = [
            'status' => $toStatus->value,
            'actor' => $actor->email,
            'at' => now()->toIso8601String(),
            'note' => $notes,
        ];

        $oldStatus = $refund->status->value;
        $refund->update([
            'status' => $toStatus,
            'decision_notes' => $notes,
            'processed_by' => $actor->id,
            'processed_at' => now(),
            'history' => $history,
        ]);

        $this->auditLogService->log(
            action: $auditAction,
            auditable: $refund,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $toStatus->value, 'notes' => $notes],
            actor: $actor,
        );

        return $refund->fresh(['order', 'customer', 'payment']);
    }
}
