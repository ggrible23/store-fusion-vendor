<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer ↔ vendor chat thread.
 *
 * The table lives in the shared `website` connection (mpw_webdb, owned by the
 * Website Panel app) — the customer-facing app writes the same rows, so this
 * model must never be moved onto the panel's own connection.
 */
class ChatConversation extends Model
{
    protected $connection = 'website';

    protected $table = 'chat_conversations';

    protected $fillable = [
        'customer_uuid',
        'vendor_id',
        'vendor_user_uuid',
        'customer_name',
        'customer_photo',
        'vendor_name',
        'vendor_photo',
        'last_message',
        'last_message_type',
        'last_message_sender',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    /** Scope every read to the current panel user's vendor store. */
    public function scopeForVendor($query, string $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }
}
