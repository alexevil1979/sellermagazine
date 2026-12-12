<?php

namespace App\Services\Inventory;

use App\Enums\InventoryStatus;
use App\Exceptions\DuplicateDigitalCodeException;
use App\Models\DigitalInventory;
use App\Models\Product;
use App\Models\SupplierPurchase;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DigitalInventoryService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function computeHash(string $plainCode): string
    {
        $normalized = strtoupper(trim($plainCode));

        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }

    public function maskCode(string $plainCode): string
    {
        $trimmed = trim($plainCode);
        $length = mb_strlen($trimmed);

        if ($length < 10) {
            return '****';
        }

        $prefix = mb_substr($trimmed, 0, 4);
        $suffix = mb_substr($trimmed, -4);

        return "{$prefix}-****-{$suffix}";
    }

    public function addCode(
        Product $product,
        string $plainCode,
        ?SupplierPurchase $purchase = null,
        bool $isDemo = false,
        ?User $actor = null,
    ): DigitalInventory {
        $normalized = trim($plainCode);

        if ($normalized === '') {
            throw new InvalidArgumentException('Digital code cannot be empty.');
        }

        $hash = $this->computeHash($normalized);

        if (DigitalInventory::query()->where('code_hash', $hash)->exists()) {
            throw new DuplicateDigitalCodeException('A digital code with the same hash already exists in inventory.');
        }

        return DB::transaction(function () use ($product, $normalized, $hash, $purchase, $isDemo, $actor) {
            $item = DigitalInventory::create([
                'product_id' => $product->id,
                'supplier_purchase_id' => $purchase?->id,
                'code_encrypted' => Crypt::encryptString($normalized),
                'code_hash' => $hash,
                'code_mask' => $this->maskCode($normalized),
                'status' => InventoryStatus::Available,
                'is_demo' => $isDemo,
            ]);

            $this->auditLogService->log(
                action: 'digital_inventory.added',
                auditable: $item,
                newValues: [
                    'product_id' => $product->id,
                    'code_mask' => $item->code_mask,
                    'status' => InventoryStatus::Available->value,
                    'is_demo' => $isDemo,
                ],
                actor: $actor,
            );

            return $item;
        });
    }

    /**
     * @param  array<int, string>  $codes
     * @return array{imported: int, duplicates: int}
     */
    public function importCodes(
        Product $product,
        array $codes,
        ?SupplierPurchase $purchase = null,
        bool $isDemo = false,
        ?User $actor = null,
    ): array {
        $imported = 0;
        $duplicates = 0;

        foreach ($codes as $rawCode) {
            $trimmed = trim((string) $rawCode);
            if ($trimmed === '') {
                continue;
            }

            try {
                $this->addCode($product, $trimmed, $purchase, $isDemo, $actor);
                $imported++;
            } catch (DuplicateDigitalCodeException) {
                $duplicates++;
            }
        }

        return [
            'imported' => $imported,
            'duplicates' => $duplicates,
        ];
    }

    public function revealCode(
        DigitalInventory $item,
        ?User $actor = null,
        string $reason = 'admin_view',
    ): string {
        $plain = Crypt::decryptString($item->code_encrypted);

        $this->auditLogService->log(
            action: 'digital_inventory.revealed',
            auditable: $item,
            newValues: [
                'product_id' => $item->product_id,
                'code_mask' => $item->code_mask,
                'reason' => $reason,
            ],
            actor: $actor,
            actorType: $actor ? 'user' : 'system',
        );

        return $plain;
    }

    public function getAvailableCount(Product $product): int
    {
        return $product->availableStockCount();
    }
}
