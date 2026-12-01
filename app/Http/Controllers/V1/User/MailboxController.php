<?php

namespace App\Http\Controllers\V1\User;

use App\Http\Controllers\Controller;
use App\Models\MailboxMessage;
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
        return $this->success(['unread' => $this->inbox($request)->whereNull('read_at')->count()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request): JsonResponse
    {
        $fields = $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:1000000']]);
        $messages = $this->inbox($request)->orderByDesc('id')
            ->simplePaginate(20, ['id', 'subject', 'created_at', 'read_at'], 'page', (int) ($fields['page'] ?? 1));
        return $this->success([
            'messages' => $messages->items(),
            'has_more' => $messages->hasMorePages(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, int $id): JsonResponse
    {
        $owned = $this->inbox($request)->whereKey($id);
        (clone $owned)->whereNull('read_at')->update(['read_at' => now()]);
        $message = $owned->first(['id', 'subject', 'body', 'created_at', 'read_at']);
        if (!$message) {
            return $this->fail([404, '未找到这封私信。']);
        }

        return $this->success($message)->header('Cache-Control', 'private, no-store');
    }
}
