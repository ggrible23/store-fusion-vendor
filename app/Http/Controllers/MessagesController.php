<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\Procurement\VendorScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Customer ↔ vendor chat — the vendor side of the shared chat contract.
 *
 * The tables live in the Website Panel database (`website` connection), so the
 * customer-facing app writes the rows this panel reads. Every lookup is scoped
 * to VendorScopeService::vendorId() (owner or employee of the same store), and
 * every miss answers 404 so one vendor can never probe another's threads.
 *
 * Deliberately NOT behind `procurement.access`: any store staff member may
 * answer customers.
 */
class MessagesController extends Controller
{
    /**
     * Conversations returned by the inbox page and the 10s sidebar poll.
     *
     * The list is re-sent as JSON on every poll, so an unbounded thread count
     * turned into an ever-growing payload ten times a minute. It matches the
     * 200-row window already used for messages() in a single thread.
     */
    protected const INBOX_LIMIT = 200;

    public function __construct()
    {
        $this->middleware('auth');
    }

    /** Inbox page (server-rendered conversation list + thread shell). */
    public function index()
    {
        $vendorId = $this->vendorIdOrFail();
        [$conversations, $unreadMap, $unreadTotal] = $this->inboxData($vendorId);
        $activeConversation = null;

        return view('messages.index', compact('conversations', 'unreadMap', 'unreadTotal', 'activeConversation'));
    }

    /** One conversation open — same view, plus the active thread. */
    public function show($id)
    {
        $vendorId = $this->vendorIdOrFail();
        $activeConversation = ChatConversation::forVendor($vendorId)->findOrFail($id);
        [$conversations, $unreadMap, $unreadTotal] = $this->inboxData($vendorId);

        return view('messages.index', compact('conversations', 'unreadMap', 'unreadTotal', 'activeConversation'));
    }

    /** Sidebar list JSON (polled every 10s by the client). */
    public function conversations(Request $request): JsonResponse
    {
        $vendorId = $this->vendorIdOrFail();
        [$conversations, $unreadMap] = $this->inboxData($vendorId);
        $activeId = (int) $request->query('active_id', 0);

        $payload = $conversations->map(function (ChatConversation $c) use ($unreadMap, $activeId) {
            $at = $c->last_message_at ?? $c->created_at;

            return [
                'id'                 => (int) $c->id,
                'counterpart_name'   => $c->customer_name ?: 'Customer',
                'counterpart_photo'  => $c->customer_photo,
                'counterpart_subtitle' => trans('lang.chat_customer_label'),
                'last_message'       => $c->last_message,
                'last_message_time'  => $this->listTime($at),
                'unread_count'       => (int) ($unreadMap[$c->id] ?? 0),
                'active'             => $activeId !== 0 && (int) $c->id === $activeId,
                'route'              => '/messages/'.$c->id,
            ];
        })->values();

        return response()->json([
            'status'      => true,
            'conversations' => $payload,
            'unread_total' => (int) array_sum($unreadMap),
        ]);
    }

    /** Latest 200 messages of a thread, optionally after a known id. */
    public function messages(Request $request, $id): JsonResponse
    {
        $conversation = $this->conversationOrFail($id);
        $after = (int) $request->query('after', 0);

        // Latest 200 rows of the (after-filtered) window, delivered ascending —
        // take them newest-first so a long thread opens on its tail, then flip.
        $messages = ChatMessage::where('conversation_id', $conversation->id)
            ->when($after > 0, function ($q) use ($after) {
                $q->where('id', '>', $after);
            })
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->sortBy('id')
            ->values();

        $unread = ChatMessage::where('conversation_id', $conversation->id)
            ->where('sender_type', 'customer')
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'status'   => true,
            'messages' => $messages->map(fn (ChatMessage $m) => $this->messagePayload($m))->values(),
            'unread'   => (int) $unread,
        ]);
    }

    /** Vendor reply. */
    public function send(Request $request, $id): JsonResponse
    {
        $conversation = $this->conversationOrFail($id);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $message = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type'     => 'vendor',
            'sender_uuid'     => VendorScopeService::uuid(),
            'body'            => $data['body'],
        ]);

        $conversation->update([
            'last_message'        => Str::limit($data['body'], 255, ''),
            'last_message_type'   => 'text',
            'last_message_sender' => 'vendor',
            'last_message_at'     => now(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => $this->messagePayload($message),
        ]);
    }

    /** Mark every customer message in the thread as read by the store. */
    public function markRead($id): JsonResponse
    {
        $conversation = $this->conversationOrFail($id);

        ChatMessage::where('conversation_id', $conversation->id)
            ->where('sender_type', 'customer')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['status' => true]);
    }

    /** The current panel user's vendor store — none linked → 403. */
    protected function vendorIdOrFail(): string
    {
        $vendorId = VendorScopeService::vendorId();

        if (! $vendorId) {
            abort(403, 'No store is linked to this account.');
        }

        return $vendorId;
    }

    /** Scoped conversation lookup; any other vendor's id is a 404. */
    protected function conversationOrFail($id): ChatConversation
    {
        $conversation = ChatConversation::forVendor($this->vendorIdOrFail())
            ->where('id', $id)
            ->first();

        if (! $conversation) {
            abort(response()->json([
                'status'  => false,
                'message' => 'Conversation not found.',
            ], 404));
        }

        return $conversation;
    }

    /**
     * @return array{0: \Illuminate\Support\Collection, 1: array<int, int>, 2: int}
     */
    protected function inboxData(string $vendorId): array
    {
        $conversations = ChatConversation::forVendor($vendorId)
            ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
            ->limit(self::INBOX_LIMIT)
            ->get();

        $unreadMap = [];

        // The id list is at most INBOX_LIMIT long, so the unread roll-up stays
        // inside chat_messages_conversation_unread_index instead of growing a
        // multi-thousand-entry IN() as the inbox fills up.
        if ($conversations->isNotEmpty()) {
            $rows = ChatMessage::whereIn('conversation_id', $conversations->pluck('id'))
                ->where('sender_type', 'customer')
                ->whereNull('read_at')
                ->groupBy('conversation_id')
                ->selectRaw('conversation_id, COUNT(*) c')
                ->get();

            foreach ($rows as $row) {
                $unreadMap[(int) $row->conversation_id] = (int) $row->c;
            }
        }

        return [$conversations, $unreadMap, (int) array_sum($unreadMap)];
    }

    /** Contract shape for one message row. */
    protected function messagePayload(ChatMessage $m): array
    {
        return [
            'id'               => (int) $m->id,
            'body'             => $m->body,
            'sender_type'      => $m->sender_type,
            'mine'             => $m->sender_type === 'vendor',
            'created_at'       => $m->created_at?->toIso8601String(),
            'time'             => $m->created_at?->format('H:i'),
            'created_at_label' => $m->created_at?->format('d M Y, h:i A'),
            'read_at'          => $m->read_at?->toIso8601String(),
            'seen'             => $m->read_at !== null,
        ];
    }

    /** Sidebar timestamp: today → H:i, same year → d M, otherwise d M Y. */
    protected function listTime($at): ?string
    {
        if (! $at) {
            return null;
        }

        if ($at->isToday()) {
            return $at->format('H:i');
        }

        return $at->isSameYear(now()) ? $at->format('d M') : $at->format('d M Y');
    }
}
