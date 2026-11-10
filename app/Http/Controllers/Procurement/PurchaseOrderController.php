<?php

namespace App\Http\Controllers\Procurement;

use App\Models\Procurement\InventoryReceipt;
use App\Models\Procurement\ProcurementRequest;
use App\Models\Procurement\ProcurementTransaction;
use App\Models\Procurement\PurchaseOrder;
use App\Models\Procurement\PurchaseOrderItem;
use App\Models\Procurement\Supplier;
use App\Models\Procurement\SupplierQuotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Purchase orders — creation, editing, status tracking and management.
 *
 * Status flow: pending -> approved -> ordered -> partially_received ->
 * completed (cancelled from any pre-completion state). Receiving stock is
 * handled by ReceivingController and advances ordered/partially_received.
 */
class PurchaseOrderController extends ProcurementController
{
    public function index(Request $request)
    {
        $query = PurchaseOrder::where('vendor_id', $this->vendorId())
            ->with('supplier')
            ->latest();

        if ($request->filled('status') && in_array($request->input('status'), PurchaseOrder::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->input('supplier_id'));
        }

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', "%{$search}%")
                    ->orWhere('supplier_name', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        $suppliers = Supplier::where('vendor_id', $this->vendorId())
            ->orderBy('name')
            ->get(['id', 'name']);

        $statusCounts = $this->statusCounts();

        return view('procurement.orders.index', compact('orders', 'suppliers', 'statusCounts'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('vendor_id', $this->vendorId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $prefill = null;

        if ($request->filled('quotation_id')) {
            $prefill = $this->prefillFromQuotation((int) $request->input('quotation_id'));
        } elseif ($request->filled('request_id')) {
            $prefill = $this->prefillFromRequest((int) $request->input('request_id'));
        }

        return view('procurement.orders.create', compact('suppliers', 'prefill'));
    }

    public function store(Request $request)
    {
        $data = $this->validateOrder($request);

        $supplier = Supplier::where('vendor_id', $this->vendorId())->find($data['supplier_id']);
        if (! $supplier) {
            return $this->jsonError('Selected supplier was not found.', 422);
        }

        $quotation = null;
        if (! empty($data['quotation_id'])) {
            $quotation = SupplierQuotation::where('vendor_id', $this->vendorId())->find($data['quotation_id']);
            if (! $quotation) {
                return $this->jsonError('Quotation was not found.', 422);
            }
        }

        $procurementRequest = null;
        if (! empty($data['request_id'])) {
            $procurementRequest = ProcurementRequest::where('vendor_id', $this->vendorId())->find($data['request_id']);
            if (! $procurementRequest) {
                return $this->jsonError('Procurement request was not found.', 422);
            }
        }

        $user = $this->actingUser();
        $vendorId = $this->vendorId();

        $order = DB::transaction(function () use ($data, $supplier, $quotation, $procurementRequest, $user, $vendorId) {
            $order = PurchaseOrder::create([
                'vendor_id'        => $vendorId,
                'po_number'        => $this->uniqueNumber('purchase_orders', $vendorId, 'PO'),
                'supplier_id'      => $supplier->id,
                'supplier_name'    => $supplier->name,
                'status'           => PurchaseOrder::STATUS_PENDING,
                'expected_date'    => $data['expected_date'] ?? null,
                'notes'            => $data['notes'] ?? null,
                'discount_amount'  => $data['discount_amount'] ?? 0,
                'quotation_id'     => $quotation?->id,
                'request_id'       => $procurementRequest?->id,
                'created_by'       => $user['id'],
                'created_by_name'  => $user['name'],
            ]);

            $this->saveItems($order, $data['items']);
            $order->load('items');
            $order->recalculateTotals();

            if ($quotation) {
                $quotation->update(['converted_po_id' => $order->id]);
            }

            if ($procurementRequest && $procurementRequest->status !== ProcurementRequest::STATUS_CONVERTED) {
                $procurementRequest->update([
                    'status'            => ProcurementRequest::STATUS_CONVERTED,
                    'purchase_order_id' => $order->id,
                    'reviewed_at'       => now(),
                ]);
            }

            return $order;
        });

        ProcurementTransaction::record(
            $vendorId,
            ProcurementTransaction::TYPE_PO_CREATED,
            'purchase_order',
            $order->id,
            $order->po_number,
            (float) $order->total_amount,
            'Purchase order created for ' . $supplier->name,
            $user['id'],
            $user['name']
        );

        return $this->jsonOk(
            ['redirect' => route('procurement.orders.show', $order->id)],
            'Purchase order ' . $order->po_number . ' created.'
        );
    }

    public function show($id)
    {
        $order = PurchaseOrder::where('vendor_id', $this->vendorId())
            ->with([
                'supplier',
                'items',
                'receipts' => fn ($q) => $q->latest()->with('items'),
            ])
            ->findOrFail($id);

        return view('procurement.orders.show', compact('order'));
    }

    public function edit($id)
    {
        $order = $this->findOrder($id);

        if (! $order->isEditable()) {
            // Orders that have been sent to the supplier are tracked through
            // receiving, not by editing their lines.
            return redirect()->route('procurement.orders.show', $order->id);
        }

        $order->load('items');

        $suppliers = Supplier::where('vendor_id', $this->vendorId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('procurement.orders.edit', compact('order', 'suppliers'));
    }

    public function update(Request $request, $id)
    {
        $order = $this->findOrder($id);

        if (! $order->isEditable()) {
            return $this->jsonError(
                'This purchase order can no longer be edited because it is ' . str_replace('_', ' ', $order->status) . '.',
                409
            );
        }

        $data = $this->validateOrder($request);

        $supplier = Supplier::where('vendor_id', $this->vendorId())->find($data['supplier_id']);
        if (! $supplier) {
            return $this->jsonError('Selected supplier was not found.', 422);
        }

        DB::transaction(function () use ($order, $data, $supplier) {
            $order->update([
                'supplier_id'     => $supplier->id,
                'supplier_name'   => $supplier->name,
                'expected_date'   => $data['expected_date'] ?? null,
                'notes'           => $data['notes'] ?? null,
                'discount_amount' => $data['discount_amount'] ?? 0,
            ]);

            $order->items()->delete();
            $this->saveItems($order, $data['items']);
            $order->load('items');
            $order->recalculateTotals();
        });

        return $this->jsonOk(
            ['redirect' => route('procurement.orders.show', $order->id)],
            'Purchase order updated.'
        );
    }

    public function status(Request $request, $id)
    {
        $order = $this->findOrder($id);

        $data = $request->validate([
            'status' => 'required|in:' . implode(',', PurchaseOrder::STATUSES),
        ]);

        $status = $data['status'];
        $previousStatus = $order->status;

        if ($status !== $previousStatus && ! $order->canTransitionTo($status)) {
            return $this->jsonError(
                sprintf('A %s purchase order cannot be moved to %s.', str_replace('_', ' ', $previousStatus), str_replace('_', ' ', $status)),
                422
            );
        }

        $user = $this->actingUser();

        $order->status = $status;

        $timestampField = [
            PurchaseOrder::STATUS_APPROVED => 'approved_at',
            PurchaseOrder::STATUS_ORDERED  => 'ordered_at',
            PurchaseOrder::STATUS_COMPLETED => 'completed_at',
            PurchaseOrder::STATUS_CANCELLED => 'cancelled_at',
        ][$status] ?? null;

        if ($timestampField && ! $order->{$timestampField}) {
            $order->{$timestampField} = now();
        }

        $order->save();

        if ($status !== $previousStatus) {
            $this->logStatusChange($order, $status, $user);
        }

        return $this->jsonOk(['status' => $order->status], 'Purchase order status updated.');
    }

    public function destroy($id)
    {
        $order = $this->findOrder($id);

        if (! in_array($order->status, [PurchaseOrder::STATUS_PENDING, PurchaseOrder::STATUS_CANCELLED], true)) {
            return $this->jsonError(
                'Only pending or cancelled purchase orders can be deleted. Cancel it first.',
                409
            );
        }

        if ($order->receipts()->exists()) {
            return $this->jsonError('This purchase order has stock receipts and cannot be deleted.', 409);
        }

        $order->delete();

        return $this->jsonOk([], 'Purchase order deleted.');
    }

    /** @return array<string, int> */
    protected function statusCounts(): array
    {
        $rows = PurchaseOrder::where('vendor_id', $this->vendorId())
            ->select('status', \Illuminate\Support\Facades\DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return array_merge(array_fill_keys(PurchaseOrder::STATUSES, 0), $rows);
    }

    protected function findOrder($id): PurchaseOrder
    {
        return PurchaseOrder::where('vendor_id', $this->vendorId())->findOrFail($id);
    }

    /** @return array<string, mixed> */
    protected function validateOrder(Request $request): array
    {
        return $request->validate([
            'supplier_id'     => 'required|integer|exists:suppliers,id',
            'expected_date'   => 'nullable|date',
            'notes'           => 'nullable|string|max:4000',
            'discount_amount' => 'nullable|numeric|min:0',
            'quotation_id'    => 'nullable|integer',
            'request_id'      => 'nullable|integer',
            'items'           => 'required|array|min:1',
            'items.*.product_id'   => 'nullable|string|max:64',
            'items.*.variant_id'   => 'nullable|string|max:64',
            'items.*.product_name' => 'required|string|max:190',
            'items.*.quantity'     => 'required|integer|min:1|max:1000000',
            'items.*.unit_cost'    => 'required|numeric|min:0',
            'items.*.tax_rate'     => 'nullable|numeric|min:0|max:100',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function saveItems(PurchaseOrder $order, array $items): void
    {
        foreach ($items as $line) {
            $quantity = (int) $line['quantity'];
            $unitCost = (float) $line['unit_cost'];
            $taxRate = (float) ($line['tax_rate'] ?? 0);
            $lineTotal = round($quantity * $unitCost, 2);

            PurchaseOrderItem::create([
                'purchase_order_id' => $order->id,
                'product_id'        => $line['product_id'] ?? null,
                'variant_id'        => $line['variant_id'] ?? null,
                'product_name'      => $line['product_name'],
                'quantity'          => $quantity,
                'unit_cost'         => round($unitCost, 2),
                'tax_rate'          => round($taxRate, 2),
                'line_total'        => $lineTotal,
            ]);
        }
    }

    protected function logStatusChange(PurchaseOrder $order, string $status, array $user): void
    {
        $map = [
            PurchaseOrder::STATUS_APPROVED => [ProcurementTransaction::TYPE_PO_APPROVED, 'Purchase order approved'],
            PurchaseOrder::STATUS_ORDERED  => [ProcurementTransaction::TYPE_PO_ORDERED, 'Purchase order marked as ordered'],
            PurchaseOrder::STATUS_CANCELLED => [ProcurementTransaction::TYPE_PO_CANCELLED, 'Purchase order cancelled'],
        ];

        if (! isset($map[$status])) {
            return;
        }

        [$type, $description] = $map[$status];

        ProcurementTransaction::record(
            $this->vendorId(),
            $type,
            'purchase_order',
            $order->id,
            $order->po_number,
            (float) $order->total_amount,
            $description . ': ' . $order->po_number,
            $user['id'],
            $user['name']
        );
    }

    /** @return array<string, mixed>|null */
    protected function prefillFromQuotation(int $quotationId): ?array
    {
        $quotation = SupplierQuotation::where('vendor_id', $this->vendorId())
            ->with('items')
            ->find($quotationId);

        if (! $quotation) {
            return null;
        }

        return [
            'source_type'   => 'quotation',
            'source_id'     => $quotation->id,
            'supplier_id'   => $quotation->supplier_id,
            'expected_date' => null,
            'notes'         => $quotation->notes,
            'items'         => $quotation->items->map(fn ($item) => [
                'product_id'   => $item->product_id,
                'variant_id'   => null,
                'product_name' => $item->product_name,
                'quantity'     => $item->quantity,
                'unit_cost'    => (float) $item->unit_cost,
                'tax_rate'     => 0,
            ])->all(),
        ];
    }

    /** @return array<string, mixed>|null */
    protected function prefillFromRequest(int $requestId): ?array
    {
        $procurementRequest = ProcurementRequest::where('vendor_id', $this->vendorId())->find($requestId);

        if (! $procurementRequest) {
            return null;
        }

        return [
            'source_type'   => 'request',
            'source_id'     => $procurementRequest->id,
            'supplier_id'   => $procurementRequest->supplier_id,
            'expected_date' => $procurementRequest->needed_by?->format('Y-m-d'),
            'notes'         => $procurementRequest->description,
            'items'         => [
                [
                    'product_id'   => $procurementRequest->product_id,
                    'variant_id'   => null,
                    'product_name' => $procurementRequest->product_name ?: $procurementRequest->title,
                    'quantity'     => $procurementRequest->quantity,
                    'unit_cost'    => 0,
                    'tax_rate'     => 0,
                ],
            ],
        ];
    }
}
