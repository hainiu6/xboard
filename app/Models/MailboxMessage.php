<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailboxMessage extends Model
{
    protected $table = 'v2_mailbox_message';

    protected $fillable = ['user_id', 'sender_id', 'request_id', 'subject', 'body'];

    protected $casts = ['read_at' => 'datetime'];
}
