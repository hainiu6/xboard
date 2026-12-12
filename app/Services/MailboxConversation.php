<?php

namespace App\Services;

use App\Models\MailboxMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MailboxConversation
{
    public static function page(Request $request, Builder $messages, bool $fromUser): array
    {
        $fields = $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:1000000']]);
        $messages->whereNull('thread_id')
            ->select(['id', 'user_id', 'subject', 'from_user', 'created_at', 'updated_at', 'read_at'])
            ->withExists(['replies as has_unread_reply' => fn ($query) => $query
                ->where('from_user', $fromUser)->whereNull('read_at')])
            ->orderByRaw('COALESCE(last_reply_id, id) DESC');
        if ($fromUser) {
            $messages->with('recipient:id,email');
        }

        $threads = $messages->simplePaginate(20, page: (int) ($fields['page'] ?? 1));
        // A sender's own first message must not count as unread in the web inbox.
        foreach ($threads->items() as $thread) {
            if ($thread->from_user === $fromUser && !$thread->read_at) {
                $thread->has_unread_reply = true;
            }
            if ($thread->from_user !== $fromUser && !$thread->read_at) {
                $thread->read_at = $thread->created_at;
            }
        }
        return ['messages' => $threads->items(), 'has_more' => $threads->hasMorePages()];
    }

    public static function read(Request $request, MailboxMessage $thread, bool $fromUser): array
    {
        $fields = $request->validate(['before' => ['sometimes', 'integer', 'min:1']]);
        $messages = MailboxMessage::query()->where('user_id', $thread->user_id)
            ->where(fn ($query) => $query->whereKey($thread->id)->orWhere('thread_id', $thread->id));
        $batch = (clone $messages)->when(isset($fields['before']), fn ($query) => $query->where('id', '<', $fields['before']))
            ->orderByDesc('id')->limit(31)->get(['id', 'body', 'from_user', 'created_at']);
        if ($batch->isNotEmpty()) {
            $messages->where('id', '<=', $batch->first()->id)->where('from_user', $fromUser)
                ->whereNull('read_at')->toBase()->update(['read_at' => now()]);
        }

        $thread->refresh();
        $data = $thread->only(['id', 'subject', 'body', 'created_at', 'read_at']);
        if (!$fromUser && $thread->from_user && !$thread->read_at) {
            $data['read_at'] = $thread->created_at;
        }
        if ($fromUser) {
            $data['recipient'] = $thread->recipient()->value('email');
        }
        $data['messages'] = $batch->take(30)->reverse()->values();
        $data['has_more'] = $batch->count() > 30;
        return $data;
    }

    public static function reply(Request $request, MailboxMessage $thread, bool $fromUser): ?MailboxMessage
    {
        $fields = $request->validate([
            'body' => ['required', 'string', 'max:6000'],
            'request_id' => ['required', 'uuid'],
        ]);
        return DB::transaction(function () use ($request, $thread, $fromUser, $fields) {
            $thread = MailboxMessage::query()->whereKey($thread->id)->lockForUpdate()->firstOrFail();
            $message = MailboxMessage::query()->firstOrCreate([
                'sender_id' => $request->user('sanctum')->id,
                'request_id' => $fields['request_id'],
            ], [
                'thread_id' => $thread->id,
                'user_id' => $thread->user_id,
                'from_user' => $fromUser,
                'subject' => $thread->subject,
                'body' => $fields['body'],
            ]);
            if ((int) $message->thread_id !== (int) $thread->id
                || $message->from_user !== $fromUser || $message->body !== $fields['body']) {
                return null;
            }
            if ($message->wasRecentlyCreated) {
                $thread->last_reply_id = $message->id;
                $thread->save();
            }
            return $message;
        }, 3);
    }
}
