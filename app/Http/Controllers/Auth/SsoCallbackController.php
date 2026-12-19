<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\SsoService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SsoCallbackController extends Controller
{
    /**
     * Menerima redirect dari Portal SSO (Oremus SSO), memverifikasi
     * tanda tangan (HMAC) payload, lalu login-kan user secara otomatis
     * tanpa perlu mengisi NRK/password lagi di aplikasi ini.
     *
     * Error ditampilkan langsung di sini, bukan redirect ke route('login'),
     * karena route itu selalu melempar user keluar lagi ke Portal.
     */
    public function callback(Request $request)
    {
        $data = $request->query('data');
        $signature = $request->query('sig');

        if (! is_string($data) || ! is_string($signature) || $data === '' || $signature === '') {
            return $this->fail(400, 'Permintaan SSO tidak valid (parameter tidak lengkap).');
        }

        $secret = (string) config('services.sso.secret');

        if ($secret === '') {
            Log::error('SSO_SECRET belum diset di .env aplikasi ini.');

            return $this->fail(500, 'Konfigurasi SSO aplikasi ini belum lengkap. Hubungi administrator.');
        }

        // 1. Verifikasi tanda tangan — pastikan payload benar-benar berasal
        //    dari Portal SSO dan tidak diubah di tengah jalan.
        if (! hash_equals(hash_hmac('sha256', $data, $secret), $signature)) {
            Log::warning('SSO callback: signature tidak valid.', ['ip' => $request->ip()]);

            return $this->fail(403, 'Tanda tangan SSO tidak valid.');
        }

        // 2. Decode payload
        $payload = json_decode((string) base64_decode($data), true);

        if (! is_array($payload) || ! isset($payload['nrk']) || $payload['nrk'] === '' || empty($payload['exp']) || empty($payload['jti'])) {
            return $this->fail(400, 'Payload SSO tidak lengkap.');
        }

        // 3. Cek kedaluwarsa (payload hanya berlaku ~2 menit dari Portal)
        if (now()->timestamp > $payload['exp']) {
            return $this->fail(419, 'Link SSO sudah kedaluwarsa, silakan buka aplikasi lagi dari Portal.');
        }

        // 4. Cegah replay attack — jti (nonce) hanya boleh dipakai sekali.
        //    Cache::add hanya berhasil kalau key belum ada.
        if (! Cache::add('sso_jti_' . $payload['jti'], true, now()->addMinutes(5))) {
            Log::warning('SSO callback: percobaan replay terdeteksi.', ['jti' => $payload['jti']]);

            return $this->fail(409, 'Link SSO ini sudah pernah dipakai. Silakan buka aplikasi lagi dari Portal.');
        }

        // 5. Cari user berdasarkan NRK (kolom nrk di tabel users)
        $nrk = (string) $payload['nrk'];
        $user = User::where('nrk', $nrk)->first();

        if (! $user) {
            ActivityLogService::log(
                action: 'FAILED_LOGIN',
                module: 'AUTH',
                entityType: User::class,
                entityId: 0,
                description: "Failed SSO login, NRK not registered: {$nrk}",
                newValues: [
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ],
            );

            return $this->fail(403, 'NRK Anda belum terdaftar di aplikasi ini. Hubungi administrator.');
        }

        // 6. Login-kan user, tanpa perlu password
        Auth::login($user);
        $request->session()->regenerate();

        ActivityLogService::log(
            action: 'LOGIN',
            module: 'AUTH',
            entityType: User::class,
            entityId: $user->id,
            description: "User {$user->employee_name} dengan nrk ({$user->nrk}) logged in successfully via SSO.",
            newValues: [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ],
            userId: $user->id
        );

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', "Selamat datang kembali, {$user->employee_name}!");
    }

    private function fail(int $status, string $message): Response
    {
        return response()->view('pages.auth.sso-error', [
            'message' => $message,
            'portalUrl' => SsoService::portalLoginUrl(),
        ], $status);
    }
}
