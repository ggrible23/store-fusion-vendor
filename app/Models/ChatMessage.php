<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One message inside a chat conversation (shared `website` connection).
 */
class ChatMessage extends Model
{
    protected $connection = 'website';

    protected $table = 'chat_messages';

    protected $fillable = [
        'conversation_id',
        'sender_type',
        'sender_uuid',
        'body',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    /** Scope a message query to one vendor's conversation. */
    public function scopeForVendor($query, string $vendorId)
    {
        return $query->whereHas('conversation', function ($q) use ($vendorId) {
            $q->where('vendor_id', $vendorId);
        });
    }
}
