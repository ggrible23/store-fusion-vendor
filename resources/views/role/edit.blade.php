@extends('layouts.app')

@section('content')

<div class="page-wrapper listings-page form-page">
    <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.edit_role') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.role_edit_desc') }}</p>
                </div>
                <a href="{{ route('role.index') }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.role_plural') }}
                </a>
            </div>
            <div class="error_top"></div>

            <div class="card ec-card ec-form-card mb-3">
                <div class="card-header d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-form-select"></i></span>
                    <h5 class="mb-0 ml-2">{{ trans('lang.role_details') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="ec-form-label">{{ trans('lang.name') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="col-md-6 mb-3 d-flex align-items-end justify-content-end" style="gap:28px">
                            <div class="switch-box switch-box-tight">
                                <label class="control-label" for="isEnable">{{ trans('lang.active') }}</label>
                                <label class="switch">
                                    <input type="checkbox" id="isEnable" name="isEnable">
                                    <span class="slider round"></span>
                                </label>
                            </div>
                            <div class="switch-box switch-box-tight">
                                <label class="control-label" for="all_permission">{{ trans('lang.all_permissions') }}</label>
                                <label class="switch">
                                    <input type="checkbox" id="all_permission" name="all_permission">
                                    <span class="slider round"></span>
                                </label>
                            </div>
                        </div>
                                                                <div class="col-12 mb-3">
                            <label class="ec-form-label mb-2">{{ trans('lang.assign_permissions') }} <span class="text-danger">*</span></label>
                            <div class="role-table">
                                <table class="table table-striped">
                                                                                <thead>
                                                                                    <tr>
                                                                                        <th>{{ trans('lang.menu') }}</th>
                                                                                        <th>{{ trans('lang.permission') }}</th>
                                                                                    </tr>
                                                                                </thead>
                                                                                <tbody>
                        
                                                                                    <!-- 1. Add Story -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.add_story') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="addstory_manage" data-title="Add Story" data-action="isActive">
                                                                                            <label class="control-label2" for="addstory_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 2. Advertisement -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.advertisement_plural') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="advert_manage" data-title="Advertisement" data-action="isActive">
                                                                                            <label class="control-label2" for="advert_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 3. Restaurant Information -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.restaurant_information') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="restinfo_manage" data-title="Restaurant Information's" data-action="isActive">
                                                                                            <label class="control-label2" for="restinfo_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 4. Manage Products -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.manage_products') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="products_manage" data-title="Manage Products" data-action="isActive">
                                                                                            <label class="control-label2" for="products_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 5. Working Hours -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.woking_hours') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="hours_manage" data-title="Working Hours" data-action="isActive">
                                                                                            <label class="control-label2" for="hours_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 6. Withdraw Method -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.withdraw_method') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="withdraw_manage" data-title="Withdraw Method" data-action="isActive">
                                                                                            <label class="control-label2" for="withdraw_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 7. Manage Delivery Man -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.manage_delivery_man') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="delivery_manage" data-title="Manage Delivery Man" data-action="isActive">
                                                                                            <label class="control-label2" for="delivery_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 8. Employee Role -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.employee_role') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="emprole_manage" data-title="Employee Role" data-action="isActive">
                                                                                            <label class="control-label2" for="emprole_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 9. All Employee -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.all_employee') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="allemp_manage" data-title="All Employee" data-action="isActive">
                                                                                            <label class="control-label2" for="allemp_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 10. Offers -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.offers') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="offers_manage" data-title="Offers" data-action="isActive">
                                                                                            <label class="control-label2" for="offers_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 13. Special Discounts -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.special_discounts') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="discounts_manage" data-title="Special Discounts" data-action="isActive">
                                                                                            <label class="control-label2" for="discounts_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                    <!-- 14. Manage Order -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.manage_order') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="order_manage" data-title="Manage Order" data-action="isActive">
                                                                                            <label class="control-label2" for="order_manage">{{ trans('lang.allow_to_manage') }}</label>
                                                                                        </td>
                                                                                    </tr>

                                                                                    <!-- 15. Manage Procurement (ERP Supply Chain) -->
                                                                                    <tr>
                                                                                        <td><strong>{{ trans('lang.manage_procurement') }}</strong></td>
                                                                                        <td>
                                                                                            <input type="checkbox" class="permission" id="procurement_manage" data-title="Manage Procurement" data-action="isActive">
                                                                                            <label class="control-label2" for="procurement_manage">{{trans('lang.allow_to_manage')}}</label>
                                                                                        </td>
                                                                                    </tr>
                        
                                                                                </tbody>
                                                                            </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="ec-form-actions">
                <button type="button" class="btn ec-btn-brand" id="updateEmployeeRole">{{ trans('lang.update_role') }}</button>
                <a href="{{ route('role.index') }}" class="btn ec-btn-ghost">
                {{ trans('lang.cancel') }}
                </a>
            </div>
            </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const roleId = "{{ $id ?? '' }}";

    document.addEventListener('DOMContentLoaded', async function () {

        if (!roleId) {
            alert("{{ trans('lang.role_id_is_missing') }}");
            return;
        }

        try {
            const docRef = database.collection('vendor_employee_roles').doc(roleId);
            const doc = await docRef.get();

            if (!doc.exists) {
                alert("{{ trans('lang.role_not_found') }}");
                return;
            }

            const data = doc.data();

            document.getElementById('name').value = data.title || '';
            document.getElementById('isEnable').checked = data.isEnable === true;

            // Load single isActive per permission group
            if (data.permissions && Array.isArray(data.permissions)) {
                data.permissions.forEach(perm => {
                    const title = perm.title;
                    const el = document.querySelector(`.permission[data-title="${title}"][data-action="isActive"]`);
                    if (el) {
                        el.checked = !!perm.isActive;
                    }
                });
            }

            // Update "select all" checkbox state
            const total = document.querySelectorAll('.permission').length;
            const checked = document.querySelectorAll('.permission:checked').length;
            document.getElementById('all_permission').checked = (total > 0 && checked === total);

        } catch (e) {
            console.error("Error loading role:", e);
            alert("{{ trans('lang.error_loading_role') }}");
        }
    });

    function collectPermissions() {
        const permissions = [];

        document.querySelectorAll('tbody tr').forEach(row => {
            const checkbox = row.querySelector('.permission[data-action="isActive"]');
            if (!checkbox) return;

            const title = checkbox.dataset.title;
            permissions.push({
                title: title,
                isActive: checkbox.checked
            });
        });

        return permissions;
    }

    async function updateVendorEmployeeRole() {
        if (!roleId) {
            alert("{{ trans('lang.role_id_is_missing') }}");
            return;
        }

        const name = document.getElementById('name').value.trim();
        if (!name) {
            alert("{{ trans('lang.please_enter_role_name') }}");
            return;
        }
        const checkedCount = $('.permission:checked').length;
        if (checkedCount === 0) {
            $(".error_top").show().html("<p>{{ trans('lang.at_least_one_permission_required') }}</p>");  
            window.scrollTo(0, 0);
            return;
        }

        const isEnable = document.getElementById('isEnable').checked;

        try {
            await database.collection('vendor_employee_roles')
                .doc(roleId)
                .set({
                    title: name,
                    isEnable: isEnable,
                    permissions: collectPermissions()
                }, { merge: true });

            window.location.href = "{{ route('role.index') }}";

        } catch (e) {
            console.error("Update failed:", e);
            alert("{{ trans('lang.error_updating_role') }}");
        }
    }

    document.getElementById('updateEmployeeRole').addEventListener('click', async () => {
        await updateVendorEmployeeRole();
    });

    // Select / deselect all
    document.getElementById('all_permission').addEventListener('change', function () {
        document.querySelectorAll('.permission').forEach(cb => {
            cb.checked = this.checked;
        });
    });

    // Uncheck "all" when any single permission is unchecked
    document.querySelectorAll('.permission').forEach(cb => {
        cb.addEventListener('change', function () {
            const total = document.querySelectorAll('.permission').length;
            const checked = document.querySelectorAll('.permission:checked').length;
            document.getElementById('all_permission').checked = (checked === total);
        });
    });
</script>
@endsection