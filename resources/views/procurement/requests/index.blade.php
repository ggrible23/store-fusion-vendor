@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page">
    <div class="container-fluid">
        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.procurement_requests') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.requests_desc') }}</p>
            </div>
            <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{{ route('procurement.dashboard') }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.procurement_overview') }}
                </a>
                <a href="{{ route('procurement.requests.create') }}" class="btn ec-head-btn">
                    <i class="mdi mdi-plus"></i> {{ trans('lang.new_request') }}
                </a>
            </div>
        </div>

        <div class="card ec-card ec-filter-card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
                <div class="d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-filter-variant"></i></span>
                    <h5 class="mb-0 ml-2">{{ trans('lang.filters_search') }}</h5>
                </div>
                <div class="ec-filter-actions">
                    <button type="button" class="btn ec-btn-ghost" id="f_reset" data-reset-url="{{ route('procurement.requests.index') }}">
                        <i class="mdi mdi-refresh"></i> {{ trans('lang.reset') }}
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="row ec-filter-row">
                    <div class="col-lg-4 col-md-6 mb-2">
                        <label class="ec-filter-label" for="f_search">{{ trans('lang.search') }}...</label>
                        {{-- readonly until focus: stops Chrome's password manager autofilling a saved login into the list search box. --}}
                        <input type="search" id="f_search" name="ec_list_search" class="form-control" readonly
                               onfocus="this.removeAttribute('readonly')" autocomplete="off" autocorrect="off"
                               autocapitalize="off" spellcheck="false" data-form-type="other" data-lpignore="true"
                               placeholder="{{ trans('lang.search_here') }}">
                    </div>
                    <div class="col-lg-4 col-md-6 mb-2">
                        <label class="ec-filter-label" for="f_status">{{ trans('lang.status') }}</label>
                        <select id="f_status" class="form-control">
                            <option value="">{{ trans('lang.all') }}</option>
                            @foreach (array_keys($statusCounts) as $statusOption)
                                <option value="{{ $statusOption }}" @selected(request('status') === $statusOption)>
                                    {{ trans('lang.procurement_status_' . $statusOption) }} ({{ (int) ($statusCounts[$statusOption] ?? 0) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card ec-card ec-list-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0">{{ trans('lang.procurement_requests') }} {{ trans('lang.list') }}</h5>
                <span id="ec-export-mount"></span>
            </div>
            <div class="card-body">
                <div class="ec-status-chips">
                    <a class="ec-chip {{ request('status') ? '' : 'is-active' }}" href="{{ route('procurement.requests.index') }}">
                        <i class="mdi mdi-format-list-bulleted"></i> {{ trans('lang.all') }}
                        <span class="ec-chip-count">{{ number_format((int) array_sum($statusCounts)) }}</span>
                    </a>
                    @foreach ($statusCounts as $statusOption => $statusCount)
                        @if ($statusCount > 0 || request('status') === $statusOption)
                            <a class="ec-chip {{ request('status') === $statusOption ? 'is-active' : '' }}"
                               href="{{ route('procurement.requests.index', ['status' => $statusOption]) }}">
                                {{ trans('lang.procurement_status_' . $statusOption) }}
                                <span class="ec-chip-count">{{ (int) $statusCount }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>

                <div class="table-responsive">
                    <table id="example24"
                           class="display nowrap table table-hover ec-list-table"
                           cellspacing="0" width="100%">
                        <thead>
                            <tr>
                                <th>{{ trans('lang.request_title') }}</th>
                                <th>{{ trans('lang.product_name') }}</th>
                                <th class="text-right">{{ trans('lang.quantity') }}</th>
                                <th>{{ trans('lang.priority') }}</th>
                                <th>{{ trans('lang.status') }}</th>
                                <th>{{ trans('lang.needed_by') }}</th>
                                <th>{{ trans('lang.requested_by') }}</th>
                                <th>{{ trans('lang.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="append_list1">
                            @forelse ($requests as $request)
                                <tr>
                                    <td>
                                        <strong>{{ $request->title }}</strong>
                                        @if ($request->description)
                                            <small class="text-muted d-block">{{ \Illuminate\Support\Str::limit($request->description, 70) }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $request->product_name ?: '—' }}</td>
                                    <td class="text-right">{{ (int) $request->quantity }}</td>
                                    <td>
                                        <span class="ec-pill {{ in_array($request->priority, ['high', 'urgent'], true) ? 'pill-amber' : 'pill-green' }}">
                                            {{ trans('lang.priority_' . $request->priority) }}
                                        </span>
                                    </td>
                                    <td>@include('procurement.partials.status-badge', ['status' => $request->status])</td>
                                    <td class="text-nowrap">{{ $request->needed_by?->format('d M Y') ?: '—' }}</td>
                                    <td>{{ $request->requested_by_name }}</td>
                                    <td>
                                        <span class="action-btn ec-actions">
                                            @if ($request->status === 'pending')
                                                <button type="button"
                                                        class="ec-act req-status"
                                                        data-url="{{ route('procurement.requests.status', $request->id) }}"
                                                        data-status="approved"
                                                        data-confirm="Approve this request?"
                                                        title="{{ trans('lang.approve_request') }}">
                                                    <i class="mdi mdi-check"></i>
                                                </button>
                                                <button type="button"
                                                        class="ec-act req-status"
                                                        data-url="{{ route('procurement.requests.status', $request->id) }}"
                                                        data-status="rejected"
                                                        data-confirm="Reject this request?"
                                                        title="{{ trans('lang.reject_request') }}">
                                                    <i class="mdi mdi-close"></i>
                                                </button>
                                            @endif

                                            @if ($request->status === 'approved')
                                                <a href="{{ route('procurement.orders.create', ['request_id' => $request->id]) }}"
                                                   class="ec-act" title="{{ trans('lang.create_purchase_order_from') }}">
                                                    <i class="mdi mdi-cart-plus"></i>
                                                </a>
                                            @endif

                                            @if ($request->status !== 'converted')
                                                <button type="button"
                                                        class="ec-act ec-act-danger req-delete"
                                                        data-url="{{ route('procurement.requests.destroy', $request->id) }}"
                                                        title="{{ trans('lang.delete') }}">
                                                    <i class="mdi mdi-delete-outline"></i>
                                                </button>
                                            @endif
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <p class="mb-3 text-muted">{{ trans('lang.no_requests_yet') }}</p>
                                        <a href="{{ route('procurement.requests.create') }}" class="btn ec-btn-brand">
                                            <i class="mdi mdi-plus"></i> {{ trans('lang.new_request') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="ec-pagination">
                    {{ $requests->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/procurement.js') . '?v=' . @filemtime(public_path('js/procurement.js')) }}"></script>
<script type="text/javascript">
    var database = firebase.firestore();
    var vendorUserId = "{{ $vendorUserId }}";
    var authRole = "{{ $authRole }}";
    var empVendorId = "{{ $empVendorId }}";
    var ecListUrl = @json(route('procurement.requests.index'));

    document.addEventListener("DOMContentLoaded", async function () {
        if (authRole === 'employee') {
            const perm = await getEmployeePermissionForTitle(vendorUserId, "Manage Procurement");
            if (!(perm.isActive ?? false)) {
                alert('{{ trans("lang.no_permission") }}');
                window.location.href = '{{ url("/dashboard") }}';
            }
        }
    });

    $(function () {
        if ($('#example24 tbody tr').length) {
            $('#example24').DataTable({
                initComplete: function () { $('#ec-export-mount').append($('.dt-buttons').detach()); },
                dom: "<'row align-items-center ec-dt-top'<'col-sm-6'l><'col-sm-6 ec-dt-info'i>>rtp",
                pageLength: 10,
                processing: false,
                responsive: true,
                order: [],
                columnDefs: [{ orderable: false, targets: [7] }],
                "language": datatableLang
            });
        }

        // Status filter is server-side (query string on this route).
        $('#f_status').on('change', function () {
            var status = $(this).val();
            window.location.href = ecListUrl + (status ? '?status=' + encodeURIComponent(status) : '');
        });
    });

    // ── ec listing wiring (design-system port) ────────────────────────────────
    $(function () {
        var $t = $('#example24');
        var _ecSearchTimer = null;
        $('#f_search').on('keyup search input', function () {
            var term = this.value;
            clearTimeout(_ecSearchTimer);
            _ecSearchTimer = setTimeout(function () {
                if (!$.fn.DataTable.isDataTable($t)) return;
                var dt = $t.DataTable();
                if (dt.search() !== term) dt.search(term).draw();
            }, 300);
        });
        $('#f_reset').on('click', function () {
            $('#f_search').val('');
            if ($.fn.DataTable.isDataTable($t)) $t.DataTable().search('').draw();
            if ($('#f_status').val()) window.location.href = $(this).data('reset-url');
        });
    });

    // ── Approve / reject a request ───────────────────────────────────────────
    $(document).on('click', '.req-status', function () {
        var $btn = $(this);
        var url = $btn.data('url');
        var status = $btn.data('status');
        var confirmMsg = $btn.data('confirm') || '';

        ecConfirm(confirmMsg).then(function (ecOk) {
            if (!ecOk) return;

            // Icon-only action button: spinner state (no room for the label).
            ecProcurement.busy($btn, '');

            ecProcurement.ajax(url, { type: 'PATCH', data: { status: status } })
                .done(function (resp) {
                    ecProcurement.idle($btn);
                    ecProcurement.success(resp, { reload: true });
                })
                .fail(function (xhr) {
                    ecProcurement.idle($btn);

                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.message && !xhr.responseJSON.errors) {
                        Swal.fire({
                            icon: 'error',
                            title: xhr.responseJSON.message,
                            confirmButtonColor: '#FF6839',
                            customClass: { popup: 'ec-swal' }
                        });
                        return;
                    }

                    ecProcurement.handleErrors(xhr, $('.error_top'));
                });
        });
    });

    // ── Delete a request (converted requests are kept) ──────────────────────
    $(document).on('click', '.req-delete', function () {
        var $btn = $(this);
        var url = $btn.data('url');

        ecConfirm('Are you sure you want to delete this request?').then(function (ecOk) {
            if (!ecOk) return;

            // Icon-only action button: spinner state (no room for the label).
            ecProcurement.busy($btn, '');

            ecProcurement.ajax(url, { type: 'DELETE' })
                .done(function (resp) {
                    ecProcurement.idle($btn);
                    ecProcurement.success(resp, { reload: true });
                })
                .fail(function (xhr) {
                    ecProcurement.idle($btn);

                    if (xhr.status === 409 && xhr.responseJSON && xhr.responseJSON.message) {
                        Swal.fire({
                            icon: 'error',
                            title: xhr.responseJSON.message,
                            confirmButtonColor: '#FF6839',
                            customClass: { popup: 'ec-swal' }
                        });
                        return;
                    }

                    ecProcurement.handleErrors(xhr, $('.error_top'));
                });
        });
    });
</script>
@endsection
