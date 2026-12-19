<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\SsoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    /**
     * Halaman login lokal dinonaktifkan — aplikasi ini full SSO lewat
     * Portal Oremus Group. Siapapun yang mampir ke /login (termasuk yang
     * masih submit form lama) langsung dilempar ke halaman login Portal.
     */
    public function redirectToPortal()
    {
        $portalLoginUrl = SsoService::portalLoginUrl();

        if (! $portalLoginUrl) {
            Log::error('SSO_PORTAL_URL / SSO_APP_CODE belum diset di .env aplikasi ini.');

            return response()->view('pages.auth.sso-error', [
                'message' => 'Konfigurasi SSO aplikasi ini belum lengkap. Hubungi administrator.',
                'portalUrl' => null,
            ], 500);
        }

        return redirect()->away($portalLoginUrl);
    }

    /**
     * Handle logout request.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            ActivityLogService::log(
                action: 'LOGOUT',
                module: 'AUTH',
                entityType: User::class,
                entityId: $user->id,
                description: "User {$user->employee_name} dengan nrk ({$user->nrk}) logged out.",
                oldValues: null,
                newValues: null,
                userId: $user->id
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Logout berhasil.',
            ]);
        }

        return $this->redirectToPortal();
    }

    /**
     * Get current authenticated user details and permissions.
     */
    public function me(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'user' => $user->load('accesses'),
            ]
        ]);
    }
}