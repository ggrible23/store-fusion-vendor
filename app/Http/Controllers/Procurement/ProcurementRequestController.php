<?php

namespace App\Http\Controllers\Procurement;

use App\Models\Procurement\ProcurementRequest;
use App\Models\Procurement\ProcurementTransaction;
use App\Models\Procurement\Supplier;
use Illuminate\Http\Request;

/**
 * Procurement requests — internal requests to purchase items, which can be
 * approved and later converted into a purchase order.
 */
class ProcurementRequestController extends ProcurementController
{
    public function index(Request $request)
    {
        $query = ProcurementRequest::where('vendor_id', $this->vendorId())->latest();

        if ($request->filled('status') && in_array($request->status, ProcurementRequest::STATUSES, true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%")
                    ->orWhere('requested_by_name', 'like', "%{$search}%");
            });
        }

        $requests = $query->paginate(15)->withQueryString();
        $statusCounts = $this->statusCounts();

        return view('procurement.requests.index', compact('requests', 'statusCounts'));
    }

    public function create()
    {
        $suppliers = Supplier::where('vendor_id', $this->vendorId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('procurement.requests.create', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'        => 'required|string|max:190',
            'description'  => 'nullable|string|max:4000',
            'product_id'   => 'nullable|string|max:64',
            'product_name' => 'nullable|string|max:190',
            'quantity'     => 'required|integer|min:1|max:1000000',
            'needed_by'    => 'nullable|date',
            'supplier_id'  => 'nullable|integer|exists:suppliers,id',
            'priority'     => 'required|in:low,normal,high,urgent',
            'notes'        => 'nullable|string|max:2000',
        ]);

        $user = $this->actingUser();
        $data['vendor_id'] = $this->vendorId();
        $data['requested_by'] = $user['id'];
        $data['requested_by_name'] = $user['name'];
        $data['status'] = ProcurementRequest::STATUS_PENDING;

        if (! empty($data['supplier_id'])) {
            $supplier = Supplier::where('vendor_id', $this->vendorId())->find($data['supplier_id']);
            if (! $supplier) {
                return $this->jsonError('Selected supplier was not found.', 422);
            }
            $data['supplier_name'] = $supplier->name;
        }

        ProcurementRequest::create($data);

        return $this->jsonOk(['redirect' => route('procurement.requests.index')], 'Procurement request submitted.');
    }

    public function status(Request $request, $id)
    {
        $procurementRequest = $this->findRequest($id);

        $data = $request->validate([
            'status' => 'required|in:' . implode(',', ProcurementRequest::STATUSES),
            'note'   => 'nullable|string|max:500',
        ]);

        $status = $data['status'];

        if ($status === ProcurementRequest::STATUS_CONVERTED) {
            return $this->jsonError('Requests are marked as converted when a purchase order is created from them.', 422);
        }

        if (! $procurementRequest->canTransitionTo($status)) {
            return $this->jsonError(
                sprintf('A %s request cannot be moved to %s.', $procurementRequest->status, $status),
                422
            );
        }

        $user = $this->actingUser();

        $procurementRequest->status = $status;
        $procurementRequest->review_note = $data['note'] ?? $procurementRequest->review_note;
        $procurementRequest->reviewed_at = now();
        $procurementRequest->save();

        if ($status === ProcurementRequest::STATUS_APPROVED) {
            ProcurementTransaction::record(
                $this->vendorId(),
                ProcurementTransaction::TYPE_REQUEST_APPROVED,
                'procurement_request',
                $procurementRequest->id,
                $procurementRequest->title,
                0,
                'Procurement request approved: ' . $procurementRequest->title,
                $user['id'],
                $user['name']
            );
        } elseif ($status === ProcurementRequest::STATUS_REJECTED) {
            ProcurementTransaction::record(
                $this->vendorId(),
                ProcurementTransaction::TYPE_REQUEST_REJECTED,
                'procurement_request',
                $procurementRequest->id,
                $procurementRequest->title,
                0,
                'Procurement request rejected: ' . $procurementRequest->title,
                $user['id'],
                $user['name']
            );
        }

        return $this->jsonOk([], 'Request status updated.');
    }

    public function destroy($id)
    {
        $procurementRequest = $this->findRequest($id);

        if ($procurementRequest->status === ProcurementRequest::STATUS_CONVERTED) {
            return $this->jsonError('This request already has a purchase order and cannot be deleted.', 409);
        }

        $procurementRequest->delete();

        return $this->jsonOk([], 'Request deleted successfully.');
    }

    /** @return array<string, int> */
    protected function statusCounts(): array
    {
        $rows = ProcurementRequest::where('vendor_id', $this->vendorId())
            ->select('status', \Illuminate\Support\Facades\DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $counts = array_fill_keys(ProcurementRequest::STATUSES, 0);

        return array_merge($counts, $rows);
    }

    protected function findRequest($id): ProcurementRequest
    {
        return ProcurementRequest::where('vendor_id', $this->vendorId())->findOrFail($id);
    }
}
