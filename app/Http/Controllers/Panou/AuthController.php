<?php

namespace App\Http\Controllers\Panou;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use App\Support\Totp;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return Auth::check() ? redirect()->route('panou.home') : view('panou.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', mb_strtolower($data['email']))->first();
        // Același mesaj pentru cont inexistent, parolă greșită sau cont dezactivat (fără enumerare de conturi).
        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            Hash::check($data['password'], '$2y$12$'.str_repeat('a', 53)); // timp de răspuns comparabil
            Audit::log('auth.esuat', null, ['email_hash' => hash('sha256', mb_strtolower($data['email']))]);

            return back()->withErrors(['email' => 'Datele de autentificare nu sunt corecte.'])->onlyInput('email');
        }
        if ($user->hasMfa()) {
            $request->session()->put('mfa.user', $user->id);
            $request->session()->put('mfa.at', time());

            return redirect()->route('panou.mfa.challenge');
        }

        return $this->enter($request, $user, false);
    }

    public function showChallenge(Request $request)
    {
        return $request->session()->has('mfa.user') ? view('panou.auth.challenge') : redirect()->route('panou.login');
    }

    public function challenge(Request $request)
    {
        $id = $request->session()->get('mfa.user');
        $user = $id && time() - (int) $request->session()->get('mfa.at') < 600 ? User::find($id) : null;
        if (! $user || ! $user->is_active) {
            return redirect()->route('panou.login');
        }
        if (! $this->checkCode($user, (string) $request->input('code'))) {
            Audit::log('auth.mfa_esuat', $user);

            return back()->withErrors(['code' => 'Codul nu este valid sau a expirat.']);
        }
        $request->session()->forget(['mfa.user', 'mfa.at']);

        return $this->enter($request, $user, true);
    }

    public function showSetup(Request $request)
    {
        $user = $request->user();
        if ($user->hasMfa()) {
            return redirect()->route('panou.home');
        }
        $secret = $request->session()->get('mfa.setup') ?? tap(Totp::generateSecret(), fn ($s) => $request->session()->put('mfa.setup', $s));
        $uri = Totp::uri($secret, $user->email, 'eDoors Panou');
        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd)))->writeString($uri);

        return view('panou.auth.setup', ['secret' => $secret, 'qr' => 'data:image/svg+xml;base64,'.base64_encode($svg)]);
    }

    public function setup(Request $request)
    {
        $user = $request->user();
        $secret = $request->session()->get('mfa.setup');
        $step = $secret ? Totp::verify($secret, preg_replace('/\D/', '', (string) $request->input('code'))) : null;
        if ($step === null) {
            return back()->withErrors(['code' => 'Codul nu se potrivește. Verifică ora telefonului și încearcă din nou.']);
        }
        $codes = array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));
        $user->forceFill(['mfa_secret' => $secret, 'mfa_enabled_at' => now(), 'mfa_last_step' => $step,
            'mfa_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $codes)])->save();
        $request->session()->forget('mfa.setup');
        $request->session()->put('panou.mfa_at', time());
        Audit::log('auth.mfa_activat', $user);

        return view('panou.auth.recovery', ['codes' => $codes]);
    }

    public function showConfirm()
    {
        return view('panou.auth.challenge', ['confirm' => true]);
    }

    public function confirm(Request $request)
    {
        if (! $this->checkCode($request->user(), (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'Codul nu este valid sau a expirat.']);
        }
        $request->session()->put('panou.mfa_at', time());

        return redirect($request->session()->pull('panou.intended', route('panou.home')));
    }

    public function logout(Request $request)
    {
        Audit::log('auth.iesire', $request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('panou.login');
    }

    private function enter(Request $request, User $user, bool $mfa)
    {
        Auth::login($user);
        $request->session()->regenerate(); // previne fixarea sesiunii
        $request->session()->put(['panou.login_at' => time(), 'panou.seen_at' => time(), 'panou.mfa_at' => $mfa ? time() : 0]);
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::log('auth.intrare', $user);

        return redirect()->intended(route('panou.home'));
    }

    /** Cod TOTP (fără reutilizare în aceeași fereastră) sau cod de recuperare de unică folosință. */
    private function checkCode(User $user, string $input): bool
    {
        $input = trim($input);
        $digits = preg_replace('/\D/', '', $input);
        if (strlen($digits) === 6 && ! str_contains($input, '-')) {
            $step = Totp::verify($user->mfa_secret, $digits);
            if ($step !== null && $step > (int) $user->mfa_last_step) {
                $user->forceFill(['mfa_last_step' => $step])->save();

                return true;
            }

            return false;
        }
        $hash = hash('sha256', Str::lower($input));
        $codes = $user->mfa_recovery_codes ?? [];
        if (($i = array_search($hash, $codes, true)) !== false) {
            unset($codes[$i]);
            $user->forceFill(['mfa_recovery_codes' => array_values($codes)])->save();
            Audit::log('auth.cod_recuperare_folosit', $user, ['ramase' => count($codes)]);

            return true;
        }

        return false;
    }
}
