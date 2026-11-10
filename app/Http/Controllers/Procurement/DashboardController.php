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

        $from = $request->input('from') ?: now()->subDays(30)->format('Y-m-d');
        $to = $request->input('to') ?: now()->format('Y-m-d');
        $supplierId = $request->input('supplier_id');

        $orders = PurchaseOrder::where('vendor_id', $vendorId)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId));

        $summary = [
            'orders'        => (clone $orders)->count(),
            'ordered_value' => round((float) (clone $orders)->whereNotIn('status', [PurchaseOrder::STATUS_CANCELLED])->sum('total_amount'), 2),
            'completed'     => (clone $orders)->where('status', PurchaseOrder::STATUS_COMPLETED)->count(),
            'cancelled'     => (clone $orders)->where('status', PurchaseOrder::STATUS_CANCELLED)->count(),
        ];

        $statusBreakdown = (clone $orders)
            ->select('status', DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(total_amount), 0) as amount'))
            ->groupBy('status')
            ->get();

        $supplierSpend = (clone $orders)
            ->select('supplier_name', DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(total_amount), 0) as amount'))
            ->whereNotIn('status', [PurchaseOrder::STATUS_CANCELLED])
            ->groupBy('supplier_name')
            ->orderByDesc('amount')
            ->limit(10)
            ->get();

        $receivedValue = InventoryReceipt::where('vendor_id', $vendorId)
            ->whereDate('received_at', '>=', $from)
            ->whereDate('received_at', '<=', $to)
            ->when($supplierId, function ($q) use ($supplierId) {
                $q->whereHas('purchaseOrder', fn ($o) => $o->where('supplier_id', $supplierId));
            });
        $summary['received_value'] = round((float) (clone $receivedValue)->sum('total_amount'), 2);

        $transactions = ProcurementTransaction::where('vendor_id', $vendorId)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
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
}
