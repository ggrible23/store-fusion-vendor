@extends('layouts.app')

@section('style')
    <link href="{{ asset('css/vendor-chat.css') }}?v={{ @filemtime(public_path('css/vendor-chat.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page">
    <div class="container-fluid">
        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.chat_inbox') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.chat_inbox_sub') }}</p>
            </div>
            <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                @if(($unreadTotal ?? 0) > 0)
                    <span class="badge badge-danger py-2 px-3">{{ $unreadTotal }} {{ trans('lang.chat_unread') }}</span>
                @endif
            </div>
        </div>

        {{--
            Two panes: conversation list (server-rendered, refreshed in place by
            js/vendor-chat.js) and the active thread (messages fetched over AJAX).
            No employee permission gate here on purpose — any store staff member
            may answer customers.
        --}}
        <div class="card ec-card">
            <div class="card-body">
                <div class="ec-chat {{ ($activeConversation ?? null) ? 'ec-chat--active' : '' }}" id="vendorChat"
                     data-conversation="{{ ($activeConversation ?? null)?->id }}"
                     data-url-conversations="{{ route('messages.conversations') }}"
                     data-url-messages-template="{{ url('messages') }}/__ID__/messages"
                     data-url-send-template="{{ url('messages') }}/__ID__/messages"
                     data-url-read-template="{{ url('messages') }}/__ID__/read"
                     data-my-type="vendor"
                     data-csrf="{{ csrf_token() }}"
                     data-msg-empty="{{ trans('lang.chat_no_messages') }}"
                     data-msg-loading="{{ trans('lang.chat_loading') }}"
                     data-msg-error="{{ trans('lang.chat_error_send') }}"
                     data-empty-list="{{ trans('lang.chat_no_conversations') }}"
                     data-empty-list-sub="{{ trans('lang.chat_no_conversations_sub') }}"
                     data-label-unread="{{ trans('lang.chat_unread') }}"
                     data-label-customer="{{ trans('lang.chat_customer_label') }}">

                    {{-- ── Conversation list ─────────────────────────────────── --}}
                    <div class="ec-chat__side">
                        <div class="ec-chat__search">
                            <i class="mdi mdi-magnify" aria-hidden="true"></i>
                            <input type="search" class="form-control" id="ec-conv-search" autocomplete="off"
                                   aria-label="{{ trans('lang.chat_search_conversations') }}"
                                   placeholder="{{ trans('lang.chat_search_conversations') }}">
                        </div>

                        <div class="ec-chat__list" id="ec-conv-list">
                            @forelse($conversations as $c)
                                @php
                                    $convUnread = (int) ($unreadMap[$c->id] ?? 0);
                                    $convAt = $c->last_message_at ?? $c->created_at;
                                    $convTime = '';
                                    if ($convAt) {
                                        $convTime = $convAt->isToday()
                                            ? $convAt->format('H:i')
                                            : ($convAt->isSameYear(now()) ? $convAt->format('d M') : $convAt->format('d M Y'));
                                    }
                                    $convName = $c->customer_name ?: 'Customer';
                                @endphp
                                <a class="ec-conv {{ ($activeConversation ?? null) && $activeConversation->id === $c->id ? 'is-active' : '' }}"
                                   href="{{ route('messages.show', $c->id) }}"
                                   data-id="{{ $c->id }}" data-name="{{ $c->customer_name }}">
                                    <span class="ec-conv__avatar">
                                        @if($c->customer_photo)
                                            <img src="{{ $c->customer_photo }}" alt="">
                                        @else
                                            <span class="ec-conv__initial">{{ strtoupper(substr($convName, 0, 1)) }}</span>
                                        @endif
                                    </span>
                                    <span class="ec-conv__main">
                                        <span class="ec-conv__row">
                                            <span class="ec-conv__name">{{ $convName }}</span>
                                            <span class="ec-conv__time">{{ $convTime }}</span>
                                        </span>
                                        <span class="ec-conv__row">
                                            <span class="ec-conv__preview">{{ $c->last_message ? \Illuminate\Support\Str::limit($c->last_message, 46, '…') : '' }}</span>
                                            @if($convUnread > 0)
                                                <span class="ec-conv__badge">{{ $convUnread }}</span>
                                            @endif
                                        </span>
                                    </span>
                                </a>
                            @empty
                                <div class="ec-chat__empty ec-chat__empty--side">
                                    <i class="mdi mdi-message-text-outline" aria-hidden="true"></i>
                                    <p class="mb-1">{{ trans('lang.chat_no_conversations') }}</p>
                                    <span>{{ trans('lang.chat_no_conversations_sub') }}</span>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- ── Thread ─────────────────────────────────────────────── --}}
                    <div class="ec-chat__thread">
                        @if($activeConversation)
                            @php
                                $peerName = $activeConversation->customer_name ?: 'Customer';
                            @endphp
                            <div class="ec-chat__head">
                                <button type="button" class="ec-chat__back" aria-label="Back">
                                    <i class="mdi mdi-arrow-left" aria-hidden="true"></i>
                                </button>
                                <span class="ec-chat__peer-avatar">
                                    @if($activeConversation->customer_photo)
                                        <img src="{{ $activeConversation->customer_photo }}" alt="">
                                    @else
                                        <span class="ec-conv__initial">{{ strtoupper(substr($peerName, 0, 1)) }}</span>
                                    @endif
                                </span>
                                <span class="ec-chat__peer">
                                    <strong class="ec-chat__peer-name">{{ $peerName }}</strong>
                                    <small>{{ trans('lang.chat_customer_label') }}</small>
                                </span>
                            </div>

                            <div class="ec-chat__body" id="ec-chat-body" aria-live="polite">
                                <div class="ec-chat__loading">
                                    <span class="ec-chat__spinner" role="status" aria-label="{{ trans('lang.chat_loading') }}"></span>
                                    <span class="ec-chat__loading-label">{{ trans('lang.chat_loading') }}</span>
                                </div>
                                <div class="ec-chat__empty ec-chat__empty--thread d-none">
                                    <i class="mdi mdi-message-text-outline" aria-hidden="true"></i>
                                    <p class="mb-0 ec-chat__empty-text">{{ trans('lang.chat_no_messages') }}</p>
                                </div>
                            </div>

                            <div class="ec-chat__composer">
                                <div class="ec-chat__error d-none" role="alert"></div>
                                <textarea class="ec-chat__input" rows="1" maxlength="2000"
                                          placeholder="{{ trans('lang.chat_type_message') }}"
                                          aria-label="{{ trans('lang.chat_type_message') }}"></textarea>
                                <button type="button" class="ec-chat__send"
                                        aria-label="{{ trans('lang.chat_send') }}"
                                        title="{{ trans('lang.chat_send') }}">
                                    <i class="mdi mdi-send" aria-hidden="true"></i>
                                </button>
                            </div>
                        @else
                            <div class="ec-chat__select">
                                <i class="mdi mdi-message-text-outline" aria-hidden="true"></i>
                                <p class="mb-0">{{ trans('lang.chat_select_conversation') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    <script src="{{ asset('js/vendor-chat.js') }}?v={{ @filemtime(public_path('js/vendor-chat.js')) }}"></script>
@endsection
