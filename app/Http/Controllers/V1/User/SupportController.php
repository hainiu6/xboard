<?php

namespace App\Http\Controllers\V1\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SupportController extends Controller
{
    public function token(Request $request)
    {
        $user = $request->user();
        return $this->issue((string) $user->id, mb_substr($user->email, 0, 128));
    }

    public function guest(Request $request)
    {
        // A random per-client capability keeps refreshes in one isolated guest thread.
        $input = $request->validate(['visitor' => 'required|string|regex:/^[a-f0-9]{64}$/D']);
        $hash = hash_hmac('sha256', $input['visitor'], config('app.key'));
        return $this->issue('guest-' . $hash, '访客 ' . substr($hash, 0, 10));
    }

    private function issue(string $id, string $account)
    {
        $path = storage_path('app/kivo-client.json');
        $config = is_readable($path) ? json_decode((string) file_get_contents($path), true) : null;
        $site = $config['siteId'] ?? '';
        $secret = $config['secret'] ?? '';

        if (!is_string($site) || !is_string($secret) ||
            !preg_match('/^[a-f0-9-]{36}$/i', $site) ||
            !preg_match('/^[a-f0-9]{64}$/i', $secret)) {
            return $this->fail([503, '在线客服暂未配置。']);
        }

        try {
            $issued = Http::withToken($secret)
                ->acceptJson()
                ->withOptions(['allow_redirects' => false])
                ->connectTimeout(3)
                ->timeout(6)
                ->post('https://kivo.2222255.xyz/api/client/v1/tokens', [
                    'siteId' => $site,
                    'user' => [
                        'userId' => $id,
                        'account' => $account,
                    ],
                ]);
            $token = $issued->json('token');
            if ($issued->status() === 201 && is_string($token) && $token !== '') {
                return $this->success(['siteId' => $site, 'token' => $token])
                    ->header('Cache-Control', 'no-store');
            }
        } catch (\Exception) {
            // The credential is sent only to Kivo. Do not return upstream request details.
        }

        return $this->fail([503, '客服暂时无法建立会话，请稍后重试。']);
    }
}
