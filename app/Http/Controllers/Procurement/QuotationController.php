<?php

namespace App\Http\Controllers\Procurement;

use App\Models\Procurement\ProcurementRequest;
use App\Models\Procurement\ProcurementTransaction;
use App\Models\Procurement\QuotationItem;
use App\Models\Procurement\Supplier;
use App\Models\Procurement\SupplierQuotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Supplier quotations — record quotes received from suppliers, track their
 * lifecycle (pending/accepted/rejected/expired) and convert accepted quotes
 * into purchase orders while preserving supplier pricing history.
 */
class QuotationController extends ProcurementController
{
    public function index(Request $request)
    {
        $query = SupplierQuotation::where('vendor_id', $this->vendorId())
            ->with('supplier')
            ->latest();

        if ($request->filled('status') && in_array($request->input('status'), SupplierQuotation::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('quote_number', 'like', "%{$search}%")
                    ->orWhere('supplier_name', 'like', "%{$search}%");
            });
        }

        $quotations = $query->paginate(15)->withQueryString();
        $statusCounts = $this->statusCounts();

        return view('procurement.quotations.index', compact('quotations', 'statusCounts'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('vendor_id', $this->vendorId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $procurementRequest = null;
        if ($request->filled('request_id')) {
            $procurementRequest = ProcurementRequest::where('vendor_id', $this->vendorId())
                ->find($request->input('request_id'));
        }

        return view('procurement.quotations.create', compact('suppliers', 'procurementRequest'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id'  => 'required|integer|exists:suppliers,id',
            'request_id'   => 'nullable|integer',
            'quote_date'   => 'required|date',
            'valid_until'  => 'nullable|date|after_or_equal:quote_date',
            'notes'        => 'nullable|string|max:4000',
            'items'        => 'required|array|min:1',
            'items.*.product_id'   => 'nullable|string|max:64',
            'items.*.product_name' => 'required|string|max:190',
            'items.*.quantity'     => 'required|integer|min:1|max:1000000',
            'items.*.unit_cost'    => 'required|numeric|min:0',
        ]);

        $supplier = Supplier::where('vendor_id', $this->vendorId())->find($data['supplier_id']);
        if (! $supplier) {
            return $this->jsonError('Selected supplier was not found.', 422);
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

        $quotation = DB::transaction(function () use ($data, $supplier, $procurementRequest, $user, $vendorId) {
            $quotation = SupplierQuotation::create([
                'vendor_id'       => $vendorId,
                'quote_number'    => $this->uniqueNumber('supplier_quotations', $vendorId, 'QT'),
                'supplier_id'     => $supplier->id,
                'supplier_name'   => $supplier->name,
                'request_id'      => $procurementRequest?->id,
                'status'          => SupplierQuotation::STATUS_PENDING,
                'quote_date'      => $data['quote_date'],
                'valid_until'     => $data['valid_until'] ?? null,
                'notes'           => $data['notes'] ?? null,
                'created_by'      => $user['id'],
                'created_by_name' => $user['name'],
            ]);

            $total = 0.0;
            foreach ($data['items'] as $line) {
                $lineTotal = round((int) $line['quantity'] * (float) $line['unit_cost'], 2);
                $total += $lineTotal;

                QuotationItem::create([
                    'supplier_quotation_id' => $quotation->id,
                    'product_id'            => $line['product_id'] ?? null,
                    'product_name'          => $line['product_name'],
                    'quantity'              => (int) $line['quantity'],
                    'unit_cost'             => round((float) $line['unit_cost'], 2),
                    'line_total'            => $lineTotal,
                ]);
            }

            $quotation->total_amount = round($total, 2);
            $quotation->save();

            return $quotation;
        });

        return $this->jsonOk(
            ['redirect' => route('procurement.quotations.index')],
            'Quotation ' . $quotation->quote_number . ' recorded.'
        );
    }

    public function show($id)
    {
        $quotation = $this->findQuotation($id);
        $quotation->load(['supplier', 'items', 'request']);

        return view('procurement.quotations.show', compact('quotation'));
    }

    public function status(Request $request, $id)
    {
        $quotation = $this->findQuotation($id);

        $data = $request->validate([
            'status' => 'required|in:' . implode(',', SupplierQuotation::STATUSES),
        ]);

        $status = $data['status'];
        $previous = $quotation->status;

        if ($status !== $previous && ! $quotation->canTransitionTo($status)) {
            return $this->jsonError(
                sprintf('A %s quotation cannot be moved to %s.', $previous, $status),
                422
            );
        }

        $user = $this->actingUser();

        $quotation->status = $status;
        if ($status === SupplierQuotation::STATUS_ACCEPTED) {
            $quotation->accepted_at = $quotation->accepted_at ?? now();
        }
        $quotation->save();

        if ($status === SupplierQuotation::STATUS_ACCEPTED && $previous !== SupplierQuotation::STATUS_ACCEPTED) {
            ProcurementTransaction::record(
                $this->vendorId(),
                ProcurementTransaction::TYPE_QUOTATION_ACCEPTED,
                'supplier_quotation',
                $quotation->id,
                $quotation->quote_number,
                (float) $quotation->total_amount,
                'Quotation accepted from ' . ($quotation->supplier_name ?: 'supplier'),
                $user['id'],
                $user['name']
            );
        }

        return $this->jsonOk(['status' => $quotation->status], 'Quotation status updated.');
    }

    /** Send the user to the purchase order form pre-filled with this quote. */
    public function convert($id)
    {
        $quotation = $this->findQuotation($id);

        if ($quotation->status !== SupplierQuotation::STATUS_ACCEPTED) {
            return redirect()
                ->route('procurement.quotations.index')
                ->with('procurement_flash', trans('lang.quotation_accept_first'));
        }

        if ($quotation->converted_po_id) {
            return redirect()->route('procurement.orders.show', $quotation->converted_po_id);
        }

        return redirect()->route('procurement.orders.create', ['quotation_id' => $quotation->id]);
    }

    public function destroy($id)
    {
        $quotation = $this->findQuotation($id);

        if ($quotation->status !== SupplierQuotation::STATUS_PENDING || $quotation->converted_po_id) {
            return $this->jsonError('Only pending quotations that were not converted can be deleted.', 409);
        }

        $quotation->delete();

        return $this->jsonOk([], 'Quotation deleted.');
    }

    /** @return array<string, int> */
    protected function statusCounts(): array
    {
        $rows = SupplierQuotation::where('vendor_id', $this->vendorId())
            ->select('status', \Illuminate\Support\Facades\DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return array_merge(array_fill_keys(SupplierQuotation::STATUSES, 0), $rows);
    }

    protected function findQuotation($id): SupplierQuotation
    {
        return SupplierQuotation::where('vendor_id', $this->vendorId())->findOrFail($id);
    }
}
