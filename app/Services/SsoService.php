<?php

namespace App\Services;

class SsoService
{
    /**
     * URL login Portal SSO dengan membawa kode aplikasi ini, supaya Portal
     * tahu harus redirect balik ke mana setelah user berhasil login.
     * Mengembalikan null jika konfigurasi SSO di .env belum lengkap.
     */
    public static function portalLoginUrl(): ?string
    {
        $portalUrl = rtrim((string) config('services.sso.portal_url'), '/');
        $appCode = (string) config('services.sso.app_code');

        if ($portalUrl === '' || $appCode === '') {
            return null;
        }

        return $portalUrl . '/login?app=' . urlencode($appCode);
    }
}
