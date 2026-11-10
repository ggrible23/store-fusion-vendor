<?php

namespace App\Services\Procurement;

use App\Models\Procurement\InventoryReceipt;
use App\Models\Procurement\InventoryReceiptItem;
use App\Models\Procurement\PurchaseOrder;
use Illuminate\Support\Facades\DB;

/**
 * Receives stock against a purchase order:
 *   - records the receipt + lines,
 *   - increments received_quantity on the PO lines,
 *   - advances the PO status (partially_received / completed),
 *   - writes stock back to Firestore vendor_products (StockService).
 */
class ReceivingService
{
    public function __construct(protected StockService $stock)
    {
    }

    /**
     * $payload = [
     *   'purchase_order_id' => int,
     *   'items'             => [ ['purchase_order_item_id' => int, 'quantity' => int], ... ],
     *   'received_at'       => ?string (Y-m-d H:i),
     *   'notes'             => ?string,
     * ]
     *
     * @return array{receipt: InventoryReceipt, warnings: array<int, string>}
     */
    public function receive(PurchaseOrder $order, array $payload, ?int $userId, ?string $userName): array
    {
        $warnings = [];

        // Business rule lives here (not only in the controller) so no caller
        // can receive against a pending/approved/completed/cancelled order.
        if (! $order->isReceivable()) {
            throw new \RuntimeException(
                'Stock can only be received against ordered or partially received purchase orders (this one is '
                . str_replace('_', ' ', $order->status) . ').'
            );
        }

        $result = DB::transaction(function () use ($order, $payload, $userId, $userName, &$warnings) {
            $receipt = InventoryReceipt::create([
                'vendor_id'         => $order->vendor_id,
                'receipt_number'    => $this->receiptNumber($order->vendor_id),
                'purchase_order_id' => $order->id,
                'supplier_name'     => $order->supplier_name,
                'received_by'       => $userId,
                'received_by_name'  => $userName,
                'received_at'       => $payload['received_at'] ?? now(),
                'notes'             => $payload['notes'] ?? null,
                'stock_synced'      => false,
            ]);

            $total = 0.0;
            $syncItems = [];

            foreach ($payload['items'] as $line) {
                $item = $order->items()->whereKey($line['purchase_order_item_id'])->first();
                if (! $item) {
                    continue;
                }

                $qty = max(0, (int) $line['quantity']);
                if ($qty === 0) {
                    continue;
                }
                if ($qty > $item->remainingQuantity()) {
                    $qty = $item->remainingQuantity();
                }
                if ($qty === 0) {
                    continue;
                }

                $lineTotal = round($qty * (float) $item->unit_cost, 2);
                $total += $lineTotal;

                $receiptItem = InventoryReceiptItem::create([
                    'inventory_receipt_id'   => $receipt->id,
                    'purchase_order_item_id' => $item->id,
                    'product_id'             => $item->product_id,
                    'variant_id'             => $item->variant_id,
                    'product_name'           => $item->product_name,
                    'quantity_received'      => $qty,
                    'unit_cost'              => $item->unit_cost,
                    'stock_synced'           => false,
                ]);

                $item->received_quantity += $qty;
                $item->save();

                $syncItems[] = [
                    'receipt_item_id' => $receiptItem->id,
                    'product_id'      => $item->product_id,
                    'variant_id'      => $item->variant_id,
                    'quantity'        => $qty,
                ];
            }

            if ($syncItems === []) {
                throw new \RuntimeException('No quantities were received.');
            }

            $receipt->total_amount = round($total, 2);
            $receipt->save();

            // Advance the purchase order (load fresh: line quantities changed above).
            if ($order->load('items')->fullyReceived()) {
                $order->status = PurchaseOrder::STATUS_COMPLETED;
                $order->completed_at = $order->completed_at ?? now();
            } else {
                $order->status = PurchaseOrder::STATUS_PARTIALLY_RECEIVED;
            }
            $order->save();

            return [$receipt, $syncItems];
        });

        [$receipt, $syncItems] = $result;

        // Stock writes happen after commit so a Firestore failure never rolls
        // back the recorded receipt; failures are surfaced as retryable warnings.
        $syncResults = $this->stock->sync($syncItems);
        $allSynced = true;

        foreach ($syncResults as $receiptItemId => $synced) {
            InventoryReceiptItem::whereKey($receiptItemId)->update(['stock_synced' => $synced]);
            if (! $synced) {
                $allSynced = false;
                $warnings[] = (int) $receiptItemId;
            }
        }

        $receipt->stock_synced = $allSynced;
        $receipt->save();

        return [
            'receipt'  => $receipt->fresh(['items']),
            'warnings' => $warnings,
        ];
    }

    /** Retry the Firestore stock write for a receipt that partially failed. */
    public function resync(InventoryReceipt $receipt): array
    {
        $syncItems = $receipt->items()
            ->where('stock_synced', false)
            ->get()
            ->map(fn (InventoryReceiptItem $item) => [
                'receipt_item_id' => $item->id,
                'product_id'      => $item->product_id,
                'variant_id'      => $item->variant_id,
                'quantity'        => $item->quantity_received,
            ])
            ->all();

        $results = $this->stock->sync($syncItems);
        $allSynced = true;

        foreach ($results as $receiptItemId => $synced) {
            InventoryReceiptItem::whereKey($receiptItemId)->update(['stock_synced' => $synced]);
            if (! $synced) {
                $allSynced = false;
            }
        }

        $receipt->stock_synced = $allSynced;
        $receipt->save();

        return $results;
    }

    /** PO-YYMMDD-XXXX style number, unique per vendor. */
    protected function receiptNumber(string $vendorId): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = 'GR-' . date('ymd') . '-' . strtoupper(substr(md5((string) mt_rand() . microtime(true)), 0, 4));

            $exists = InventoryReceipt::where('vendor_id', $vendorId)
                ->where('receipt_number', $candidate)
                ->exists();

            if (! $exists) {
                return $candidate;
            }
        }

        return 'GR-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -6));
    }
}
