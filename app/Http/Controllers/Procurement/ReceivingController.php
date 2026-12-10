<?php

namespace App\Http\Controllers\Procurement;

use App\Models\Procurement\InventoryReceipt;
use App\Models\Procurement\ProcurementTransaction;
use App\Models\Procurement\PurchaseOrder;
use App\Services\Procurement\ReceivingService;
use Illuminate\Http\Request;

/**
 * Inventory receiving — receive stock against purchase orders and push the
 * quantities into the existing Firestore vendor_products inventory.
 */
class ReceivingController extends ProcurementController
{
    public function __construct(protected ReceivingService $receiving)
    {
        parent::__construct();
    }

    /** Receiving history (goods-received notes). */
    public function index(Request $request)
    {
        $query = InventoryReceipt::where('vendor_id', $this->vendorId())
            // Only `purchaseOrder` is read by receipts/index.blade.php; loading
            // `items` cost one extra query plus every item row per receipt.
            ->with('purchaseOrder')
            ->latest();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('supplier_name', 'like', "%{$search}%");
            });
        }

        $receipts = $query->paginate(15)->withQueryString();
        $pendingSync = InventoryReceipt::where('vendor_id', $this->vendorId())
            ->where('stock_synced', false)
            ->count();

        return view('procurement.receipts.index', compact('receipts', 'pendingSync'));
    }

    /** Receive quantities against a purchase order. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'purchase_order_id' => 'required|integer',
            'received_at'       => 'nullable|date',
            'notes'             => 'nullable|string|max:2000',
            'items'             => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|integer',
            'items.*.quantity'               => 'required|integer|min:1',
        ]);

        $order = PurchaseOrder::where('vendor_id', $this->vendorId())->find($data['purchase_order_id']);
        if (! $order) {
            return $this->jsonError('Purchase order was not found.', 422);
        }

        if (! $order->isReceivable()) {
            return $this->jsonError(
                'Stock can only be received against ordered or partially received purchase orders (this one is '
                . str_replace('_', ' ', $order->status) . ').',
                422
            );
        }

        // Every line must belong to this order (vendor-scoped already).
        $validItemIds = $order->items()->pluck('id')->all();
        foreach ($data['items'] as $line) {
            if (! in_array((int) $line['purchase_order_item_id'], array_map('intval', $validItemIds), true)) {
                return $this->jsonError('One or more line items do not belong to this purchase order.', 422);
            }
        }

        $user = $this->actingUser();

        try {
            $result = $this->receiving->receive($order, $data, $user['id'], $user['name']);
        } catch (\RuntimeException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            logger()->error('Receiving failed', ['error' => $e->getMessage()]);

            return $this->jsonError('Receiving failed: ' . $e->getMessage(), 500);
        }

        $receipt = $result['receipt'];

        ProcurementTransaction::record(
            $this->vendorId(),
            ProcurementTransaction::TYPE_PO_RECEIVED,
            'inventory_receipt',
            $receipt->id,
            $receipt->receipt_number,
            (float) $receipt->total_amount,
            'Stock received against ' . $order->po_number,
            $user['id'],
            $user['name']
        );

        $warnings = [];
        if (! $receipt->stock_synced) {
            $warnings[] = 'Stock was recorded, but some inventory updates could not be written to the product catalog. Use "Retry stock sync" on this receipt.';
        }

        return $this->jsonOk([
            'redirect' => route('procurement.orders.show', $order->id),
            'receipt'  => [
                'id'            => $receipt->id,
                'number'        => $receipt->receipt_number,
                'stock_synced'  => $receipt->stock_synced,
            ],
            'order_status' => $order->fresh()->status,
            'warnings'     => $warnings,
        ], 'Stock received successfully.');
    }

    /** Retry the Firestore stock write for a partially-synced receipt. */
    public function syncStock($id)
    {
        $receipt = InventoryReceipt::where('vendor_id', $this->vendorId())->findOrFail($id);

        if ($receipt->stock_synced) {
            return $this->jsonOk(['stock_synced' => true], 'Stock is already in sync.');
        }

        $this->receiving->resync($receipt);
        $fresh = $receipt->fresh();
        $allSynced = (bool) $fresh?->stock_synced;

        return $this->jsonOk(
            ['stock_synced' => $allSynced],
            $allSynced
                ? 'Stock sync completed.'
                : 'Some items still could not be synced. Verify the products exist, then try again.'
        );
    }

    public function show($id)
    {
        $receipt = InventoryReceipt::where('vendor_id', $this->vendorId())
            ->with(['purchaseOrder', 'items'])
            ->findOrFail($id);

        return view('procurement.receipts.show', compact('receipt'));
    }
}
