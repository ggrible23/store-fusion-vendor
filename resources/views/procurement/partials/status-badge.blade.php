{{--
    Shared procurement status pill.

    @include('procurement.partials.status-badge', ['status' => $order->status])
    @include('procurement.partials.status-badge', ['status' => $s, 'count' => 3])

    Unknown / untranslated statuses fall back to a readable humanised label
    so a new backend status can never print a raw snake_case string.
--}}
@php
    $ecStatus = (string) ($status ?? '');
    $ecStatusClass = [
        'pending'            => 'warning',
        'approved'           => 'info',
        'ordered'            => 'primary',
        'partially_received' => 'secondary',
        'completed'          => 'success',
        'cancelled'          => 'danger',
        'accepted'           => 'success',
        'rejected'           => 'danger',
        'expired'            => 'secondary',
        'converted'          => 'primary',
    ][$ecStatus] ?? 'secondary';

    $ecStatusKey = 'lang.procurement_status_' . $ecStatus;
    $ecStatusLabel = \Illuminate\Support\Facades\Lang::has($ecStatusKey)
        ? trans($ecStatusKey)
        : ucwords(str_replace('_', ' ', $ecStatus));
@endphp
<span class="badge badge-{{ $ecStatusClass }} py-2 px-3">{{ $ecStatusLabel }}@if(isset($count)) ({{ (int) $count }})@endif</span>
