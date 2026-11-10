<?php

namespace App\Services\Procurement;

use App\Helpers\FirestoreHelper;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Log;

/**
 * Writes received stock back into the existing product/inventory system —
 * the Firestore vendor_products collection (documented fields):
 *
 *   quantity                  int, -1 = unlimited
 *   item_attribute.variants[] variant_sku (identifier), variant_quantity
 *                             (string, "-1" = unlimited)
 *
 * Mirrors the POS manageInventory() semantics: unlimited (-1) stock is left
 * untouched, and only tracked quantities are increased.
 */
class StockService
{
    /**
     * Increase stock for the given receipt lines.
     *
     * $items: [ ['receipt_item_id' => int, 'product_id' => ?string,
     *            'variant_id' => ?string, 'quantity' => int], ... ]
     *
     * Returns [receipt_item_id => bool] — true when the line needs no further
     * sync (updated, unlimited, untracked or target product gone), false when
     * the Firestore write failed and should be retried.
     */
    public function sync(array $items): array
    {
        $results = [];
        $firebase = null;

        foreach ($items as $item) {
            $key = (int) ($item['receipt_item_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);
            $productId = (string) ($item['product_id'] ?? '');
            $variantId = (string) ($item['variant_id'] ?? '');

            // Lines that are not linked to a catalog product have no stock to
            // update — nothing to sync rather than a failure.
            if ($key <= 0 || $quantity <= 0 || $productId === '') {
                $results[$key] = true;
                continue;
            }

            try {
                $product = FirestoreHelper::getDocument('vendor_products/' . $productId);

                // Product was deleted from the catalog — nothing to update.
                if (empty($product)) {
                    Log::warning('Stock sync skipped: product not found', ['product_id' => $productId]);
                    $results[$key] = true;
                    continue;
                }

                if ($variantId !== '') {
                    $patch = $this->buildVariantPatch($product, $variantId, $quantity);
                } else {
                    $patch = $this->buildQuantityPatch($product, $quantity);
                }

                if ($patch === []) {
                    // Unlimited (-1) or untracked stock: nothing to write.
                    $results[$key] = true;
                    continue;
                }

                $firebase = $firebase ?: app(FirebaseService::class);
                $firebase->patchDoc('vendor_products/' . $productId, $patch);
                $results[$key] = true;
            } catch (\Throwable $e) {
                Log::error('Stock sync failed', [
                    'product_id' => $productId,
                    'error' => $e->getMessage(),
                ]);
                $results[$key] = false;
            }
        }

        return $results;
    }

    /** Simple product: quantity += received (skip when unlimited/-1 or untracked). */
    protected function buildQuantityPatch(array $product, int $quantity): array
    {
        if (! array_key_exists('quantity', $product) || $product['quantity'] === -1 || $product['quantity'] === '-1') {
            return [];
        }

        $current = (int) $product['quantity'];

        return ['quantity' => $current + $quantity];
    }

    /** Variant product: item_attribute.variants[].variant_quantity += received. */
    protected function buildVariantPatch(array $product, string $variantSku, int $quantity): array
    {
        $attribute = $product['item_attribute'] ?? [];
        $variants = $attribute['variants'] ?? [];
        $changed = false;

        foreach ($variants as $index => $variant) {
            if (($variant['variant_sku'] ?? null) !== $variantSku) {
                continue;
            }

            $currentRaw = $variant['variant_quantity'] ?? null;
            if ($currentRaw === null || $currentRaw === '-1') {
                // Untracked or unlimited — leave as-is.
                return [];
            }

            $variants[$index]['variant_quantity'] = (string) ((int) $currentRaw + $quantity);
            $changed = true;
            break;
        }

        if (! $changed) {
            return [];
        }

        $attribute['variants'] = $variants;

        return ['item_attribute' => $attribute];
    }
}
