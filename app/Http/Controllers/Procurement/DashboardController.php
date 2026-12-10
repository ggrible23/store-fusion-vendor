<?php

namespace App\Http\Controllers\Procurement;

use App\Models\Procurement\InventoryReceipt;
use App\Models\Procurement\ProcurementRequest;
use App\Models\Procurement\ProcurementTransaction;
use App\Models\Procurement\PurchaseOrder;
use App\Models\Procurement\Supplier;
use App\Models\Procurement\SupplierQuotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Procurement overview dashboard and reporting (status breakdown, supplier
 * spend, date-ranged summaries and the procurement transaction ledger).
 */
class DashboardController extends ProcurementController
{
    public function index()
    {
        $vendorId = $this->vendorId();

        $statusRows = PurchaseOrder::where('vendor_id', $vendorId)
            ->select('status', DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(total_amount), 0) as amount'))
            ->groupBy('status')
            ->get();

        $statusCounts = array_fill_keys(PurchaseOrder::STATUSES, 0);
        $statusAmounts = array_fill_keys(PurchaseOrder::STATUSES, 0.0);
        $totalOrders = 0;
        $openValue = 0.0;

        foreach ($statusRows as $row) {
            $statusCounts[$row->status] = (int) $row->total;
            $statusAmounts[$row->status] = (float) $row->amount;
            $totalOrders += (int) $row->total;
            if (! in_array($row->status, [PurchaseOrder::STATUS_CANCELLED, PurchaseOrder::STATUS_COMPLETED], true)) {
                $openValue += (float) $row->amount;
            }
        }

        $stats = [
            'total_orders'       => $totalOrders,
            'open_value'         => round($openValue, 2),
            'month_spend'        => round((float) PurchaseOrder::where('vendor_id', $vendorId)
                ->whereNotIn('status', [PurchaseOrder::STATUS_CANCELLED])
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('total_amount'), 2),
            'active_suppliers'   => Supplier::where('vendor_id', $vendorId)->where('is_active', true)->count(),
            'pending_requests'   => ProcurementRequest::where('vendor_id', $vendorId)->where('status', ProcurementRequest::STATUS_PENDING)->count(),
            'pending_quotations' => SupplierQuotation::where('vendor_id', $vendorId)->where('status', SupplierQuotation::STATUS_PENDING)->count(),
            'awaiting_approval'  => $statusCounts[PurchaseOrder::STATUS_PENDING],
            'to_receive'         => $statusCounts[PurchaseOrder::STATUS_ORDERED] + $statusCounts[PurchaseOrder::STATUS_PARTIALLY_RECEIVED],
        ];

        $recentOrders = PurchaseOrder::where('vendor_id', $vendorId)
            ->latest()
            ->limit(8)
            ->get();

        $recentTransactions = ProcurementTransaction::where('vendor_id', $vendorId)
            ->latest()
            ->limit(8)
            ->get();

        return view('procurement.dashboard', compact('stats', 'statusCounts', 'statusAmounts', 'recentOrders', 'recentTransactions'));
    }

    public function reports(Request $request)
    {
        $vendorId = $this->vendorId();

        /*
         * Date filters have to stay sargable. whereDate() compiles to
         * DATE(created_at) >= ?, which hides created_at from the optimizer and
         * forces a full range scan of the vendor's rows on every report load —
         * it also defeated procurement_transactions_vendor_created_index.
         *
         * For validated Y-m-d input these bounds are exactly equivalent to
         * whereDate()'s semantics: >= start of $from, and < start of the day
         * after $to (i.e. DATE(x) <= $to). Input is validated first so a
         * malformed query string can never reach strtotime().
         */
        $from = $this->dayInput($request->input('from'), now()->subDays(30)->format('Y-m-d'));
        $to = $this->dayInput($request->input('to'), now()->format('Y-m-d'));
        $fromBound = $from . ' 00:00:00';
        $toBound = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';

        $supplierId = $request->input('supplier_id');

        $orders = PurchaseOrder::where('vendor_id', $vendorId)
            ->where('created_at', '>=', $fromBound)
            ->where('created_at', '<', $toBound)
            ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId));

        /*
         * One GROUP BY supplies every order KPI. These used to be four extra
         * count()/sum() passes over the same rows (total count, ordered value,
         * completed, cancelled) before the breakdown was even computed.
         */
        $statusBreakdown = (clone $orders)
            ->select('status', DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(total_amount), 0) as amount'))
            ->groupBy('status')
            ->get();

        $summary = [
            'orders'        => (int) $statusBreakdown->sum('total'),
            'ordered_value' => round((float) $statusBreakdown
                ->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)
                ->sum('amount'), 2),
            'completed'     => (int) ($statusBreakdown->firstWhere('status', PurchaseOrder::STATUS_COMPLETED)->total ?? 0),
            'cancelled'     => (int) ($statusBreakdown->firstWhere('status', PurchaseOrder::STATUS_CANCELLED)->total ?? 0),
        ];

        $supplierSpend = (clone $orders)
            ->select('supplier_name', DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(total_amount), 0) as amount'))
            ->whereNotIn('status', [PurchaseOrder::STATUS_CANCELLED])
            ->groupBy('supplier_name')
            ->orderByDesc('amount')
            ->limit(10)
            ->get();

        $receivedValue = InventoryReceipt::where('vendor_id', $vendorId)
            ->where('received_at', '>=', $fromBound)
            ->where('received_at', '<', $toBound)
            ->when($supplierId, function ($q) use ($supplierId) {
                $q->whereHas('purchaseOrder', fn ($o) => $o->where('supplier_id', $supplierId));
            });
        $summary['received_value'] = round((float) (clone $receivedValue)->sum('total_amount'), 2);

        $transactions = ProcurementTransaction::where('vendor_id', $vendorId)
            ->where('created_at', '>=', $fromBound)
            ->where('created_at', '<', $toBound)
            ->when($supplierId, function ($q) use ($supplierId) {
                $q->where(function ($qq) use ($supplierId) {
                    $qq->where('reference_type', 'purchase_order')
                        ->whereIn('reference_id', PurchaseOrder::where('supplier_id', $supplierId)->select('id'));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $suppliers = Supplier::where('vendor_id', $vendorId)->orderBy('name')->get(['id', 'name']);

        $statusLabels = array_combine(PurchaseOrder::STATUSES, PurchaseOrder::STATUSES);

        return view('procurement.reports', compact(
            'summary',
            'statusBreakdown',
            'supplierSpend',
            'transactions',
            'suppliers',
            'from',
            'to',
            'supplierId',
            'statusLabels'
        ));
    }

    /**
     * Accept a strict Y-m-d query value, otherwise fall back to the default.
     *
     * The range bounds are built with strtotime(), so the value is validated
     * with DateTime::createFromFormat() first — anything else (a missing
     * parameter, a hand-edited URL) silently becomes the default instead of
     * producing an impossible bound.
     */
    protected function dayInput(mixed $value, string $default): string
    {
        $value = (string) $value;
        $parsed = \DateTime::createFromFormat('Y-m-d', $value);

        return ($parsed !== false && $parsed->format('Y-m-d') === $value) ? $value : $default;
    }
}
