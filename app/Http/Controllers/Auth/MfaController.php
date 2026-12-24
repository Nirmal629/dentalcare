<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SecurityAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class MfaController extends Controller
{
    public function show(Request $request, Google2FA $otp)
    {
        $user = $request->user();
        $user->activeOrganizations()->firstOrFail();
        if (! $user->mfa_secret && ! $request->session()->has('mfa_pending')) {
            $request->session()->put('mfa_pending', encrypt($otp->generateSecretKey(32)));
        }

        return $this->screen($request);
    }

    private function screen(Request $request, array $codes = [])
    {
        $setup = ! $request->user()->mfa_secret;
        return response()->view('auth.mfa', [
            'secret' => $setup ? decrypt($request->session()->get('mfa_pending')) : null,
            'verified' => $request->session()->get('mfa_user') === $request->user()->id,
            'codes' => $codes,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function verify(Request $request, Google2FA $otp)
    {
        $organization = $request->user()->activeOrganizations()->firstOrFail();
        $code = $request->input('code');
        $codes = [];
        $accepted = DB::transaction(function () use ($request, $organization, $otp, $code, &$codes) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $setup = ! $user->mfa_secret;
            $pending = $request->session()->get('mfa_pending');
            $secret = $user->mfa_secret ?? ($pending ? decrypt($pending) : null);
            $accepted = false;
            $action = 'mfa.failed';
            if ($secret && is_string($code) && preg_match('/^\d{6}$/D', $code)) {
                $step = $otp->verifyKeyNewer($secret, $code, $user->mfa_step ?? 0, 1);
                if (is_int($step) && $step > 0) {
                    $user->mfa_step = $step;
                    $accepted = true;
                    $action = $setup ? 'mfa.enrolled' : 'mfa.verified';
                    if ($setup) {
                        $user->mfa_secret = $secret;
                        $codes = array_map(fn () => Str::random(20), range(1, 8));
                        $user->mfa_recovery = array_map(fn ($value) => hash('sha256', $value), $codes);
                    }
                }
            } elseif (! $setup && is_string($code) && strlen($code) === 20) {
                $remaining = $user->mfa_recovery ?? [];
                $index = array_search(hash('sha256', $code), $remaining, true);
                if ($index !== false) {
                    unset($remaining[$index]);
                    $user->mfa_recovery = array_values($remaining);
                    $accepted = true;
                    $action = 'mfa.recovered';
                }
            }
            if ($accepted) $user->save();
            SecurityAuditLog::create([
                'organization_id' => $organization->id, 'actor_user_id' => $user->id,
                'action' => $action, 'subject_type' => 'User', 'subject_id' => (string) $user->id,
                'metadata' => [], 'ip_address' => $request->ip(),
            ]);

            return $accepted;
        });
        if (! $accepted) return redirect()->route('mfa.show')->withErrors(['code' => 'Invalid or previously used code. Try a fresh code.']);
        $request->session()->forget('mfa_pending');
        $request->session()->regenerate(true);
        $request->session()->put('mfa_user', $request->user()->id);
        $request->user()->refresh();

        return $codes ? $this->screen($request, $codes) : AuthenticatedSessionController::dashboard($request);
    }
}