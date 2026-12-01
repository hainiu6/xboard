<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MailboxMessage extends Model
{
    protected $table = 'v2_mailbox_message';

    protected $fillable = ['user_id', 'sender_id', 'request_id', 'subject', 'body', 'thread_id', 'from_user'];

    protected $casts = ['read_at' => 'datetime', 'from_user' => 'boolean'];

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'thread_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
