<?php

namespace App\Http\Controllers\V2\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailboxMessage;
use App\Models\User;
use App\Services\MailboxConversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MailboxController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return $this->success(MailboxConversation::page($request, MailboxMessage::query(), true))
            ->header('Cache-Control', 'private, no-store');
    }

    public function unread(): JsonResponse
    {
        return $this->success(['unread' => MailboxMessage::query()->where('from_user', true)->whereNull('read_at')->count()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, int $id): JsonResponse
    {
        $thread = MailboxMessage::query()->whereNull('thread_id')->find($id);
        if (!$thread) {
            return $this->fail([404, '未找到这段私信会话。']);
        }

        return $this->success(MailboxConversation::read($request, $thread, true))
            ->header('Cache-Control', 'private, no-store');
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $thread = MailboxMessage::query()->whereNull('thread_id')->find($id);
        if (!$thread) {
            return $this->fail([404, '未找到这段私信会话。']);
        }

        $message = MailboxConversation::reply($request, $thread, false);
        return $message ? $this->success($message->only(['id', 'body', 'from_user', 'created_at'])) : $this->fail([409, '该请求已用于发送其他内容，请重新填写。']);
    }

    public function send(Request $request): JsonResponse
    {
        $fields = $request->validate([
            'recipient' => ['required', 'email', 'max:64'],
            'subject' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:6000'],
            'request_id' => ['required', 'uuid'],
        ]);

        $recipient = User::query()->where('email', $fields['recipient'])->first(['id', 'email']);
        if (!$recipient) {
            return $this->fail([404, '找不到这个邮箱对应的用户。']);
        }

        $message = MailboxMessage::query()->firstOrCreate([
            'sender_id' => $request->user('sanctum')->id,
            'request_id' => $fields['request_id'],
        ], [
            'user_id' => $recipient->id,
            'subject' => $fields['subject'],
            'body' => $fields['body'],
        ]);

        if ($message->thread_id !== null || (int) $message->user_id !== (int) $recipient->id
            || $message->subject !== $fields['subject'] || $message->body !== $fields['body']) {
            return $this->fail([409, '该请求已发送过其他内容，请重新打开写信窗口。']);
        }

        return $this->success(['id' => $message->id, 'recipient' => $recipient->email]);
    }
}
