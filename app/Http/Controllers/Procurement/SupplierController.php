<?php

namespace App\Http\Controllers\Procurement;

use App\Models\Procurement\Supplier;
use Illuminate\Http\Request;

/**
 * Suppliers — CRUD for the vendor's supplier directory.
 * List/create/edit are views (layouts.app + ec-* components); writes are JSON.
 */
class SupplierController extends ProcurementController
{
    public function index()
    {
        // Paginated like every sibling listing: the directory grows over time
        // and the old unbounded ->get() shipped (and rendered) every row the
        // vendor had ever added.
        $suppliers = Supplier::where('vendor_id', $this->vendorId())
            ->withCount(['purchaseOrders', 'quotations'])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('procurement.suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('procurement.suppliers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:190',
            'contact_person' => 'nullable|string|max:190',
            'email'          => 'nullable|email|max:190',
            'phone'          => 'nullable|string|max:50',
            'address'        => 'nullable|string|max:190',
            'city'           => 'nullable|string|max:190',
            'payment_terms'  => 'nullable|string|max:190',
            'notes'          => 'nullable|string|max:2000',
            'is_active'      => 'nullable|boolean',
        ]);

        $data['vendor_id'] = $this->vendorId();
        $data['is_active'] = $request->boolean('is_active', true);

        Supplier::create($data);

        return $this->jsonOk(['redirect' => route('procurement.suppliers.index')], 'Supplier created successfully.');
    }

    public function edit($id)
    {
        $supplier = $this->findSupplier($id);

        return view('procurement.suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, $id)
    {
        $supplier = $this->findSupplier($id);

        $data = $request->validate([
            'name'           => 'required|string|max:190',
            'contact_person' => 'nullable|string|max:190',
            'email'          => 'nullable|email|max:190',
            'phone'          => 'nullable|string|max:50',
            'address'        => 'nullable|string|max:190',
            'city'           => 'nullable|string|max:190',
            'payment_terms'  => 'nullable|string|max:190',
            'notes'          => 'nullable|string|max:2000',
            'is_active'      => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        $supplier->update($data);

        return $this->jsonOk(['redirect' => route('procurement.suppliers.index')], 'Supplier updated successfully.');
    }

    public function destroy($id)
    {
        $supplier = $this->findSupplier($id);

        // Keep procurement history intact: a supplier referenced by purchase
        // orders or quotations must be deactivated instead of deleted.
        if ($supplier->purchaseOrders()->exists() || $supplier->quotations()->exists()) {
            return $this->jsonError(
                'This supplier has procurement history and cannot be deleted. Disable it instead.',
                409
            );
        }

        $supplier->delete();

        return $this->jsonOk([], 'Supplier deleted successfully.');
    }

    protected function findSupplier($id): Supplier
    {
        return Supplier::where('vendor_id', $this->vendorId())->findOrFail($id);
    }
}
