<?php

namespace App\Http\Controllers\V1\User;

use App\Http\Controllers\Controller;
use App\Models\MailboxMessage;
use App\Services\MailboxConversation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MailboxController extends Controller
{
    private function inbox(Request $request): Builder
    {
        return MailboxMessage::query()->where('user_id', $request->user('sanctum')->id);
    }

    public function unread(Request $request): JsonResponse
    {
        return $this->success(['unread' => $this->inbox($request)->where('from_user', false)->whereNull('read_at')->count()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request): JsonResponse
    {
        return $this->success(MailboxConversation::page($request, $this->inbox($request), false))
            ->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, int $id): JsonResponse
    {
        $thread = $this->inbox($request)->whereNull('thread_id')->find($id);
        if (!$thread) {
            return $this->fail([404, '未找到这段私信会话。']);
        }

        return $this->success(MailboxConversation::read($request, $thread, false))
            ->header('Cache-Control', 'private, no-store');
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $thread = $this->inbox($request)->whereNull('thread_id')->find($id);
        if (!$thread) {
            return $this->fail([404, '未找到这段私信会话。']);
        }

        $message = MailboxConversation::reply($request, $thread, true);
        return $message ? $this->success($message->only(['id', 'body', 'from_user', 'created_at'])) : $this->fail([409, '该请求已用于发送其他内容，请重新填写。']);
    }
}
