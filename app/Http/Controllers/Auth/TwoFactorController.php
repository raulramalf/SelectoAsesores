<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use App\Models\User;

class TwoFactorController extends Controller
{
    public function enable(Request $request)
    {
        $google2fa = new Google2FA();
        $secret = $google2fa->generateSecretKey();
        
        $request->session()->put('2fa_setup_secret', $secret);

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $request->user()->email,
            $secret
        );

        $renderer = new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd());
        $writer = new Writer($renderer);
        
        return response()->json([
            'qrCode' => $writer->writeString($qrCodeUrl)
        ]);
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        $secret = $request->session()->get('2fa_setup_secret');

        if (!$secret) return back()->withErrors(['code' => 'La sesión caducó. Recarga la página.']);

        $google2fa = new Google2FA();
        if ($google2fa->verifyKey($secret, $request->code)) {
            $user = $request->user();
            $user->two_factor_secret = encrypt($secret);
            $user->two_factor_confirmed_at = now();
            $user->save();
            
            $request->session()->forget('2fa_setup_secret');
            return back()->with('flash', ['status' => '2fa-enabled']);
        }

        return back()->withErrors(['code' => 'El código proporcionado es incorrecto.']);
    }

    public function disable(Request $request)
    {
        $user = $request->user();
        $user->two_factor_secret = null;
        $user->two_factor_confirmed_at = null;
        $user->save();

        return back()->with('flash', ['status' => '2fa-disabled']);
    }

    public function challenge()
    {
        if (!session()->has('2fa:user:id')) return redirect()->route('login');
        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);
        $userId = $request->session()->get('2fa:user:id');

        if (! $userId) {
            return redirect()->route('login');
        }

        // Límite por usuario (no por sesión): quien conoce la contraseña no puede reiniciar el
        // login para obtener cinco intentos nuevos del código de seis cifras.
        $clave = "2fa:usuario:{$userId}";
        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $request->session()->forget(['2fa:user:id', '2fa:auth:remember']);

            return redirect()->route('login')->withErrors([
                'email' => 'Demasiados intentos con el código. Espera unos minutos y vuelve a iniciar sesión.',
            ]);
        }

        $user = User::find($userId);
        $codigo = preg_replace('/\s+/', '', (string) $request->code);
        $secreto = null;

        try {
            $secreto = $user?->two_factor_secret ? decrypt($user->two_factor_secret) : null;
        } catch (DecryptException) {
            // clave de la aplicación cambiada o dato dañado: se trata como fallo
        }

        if (! $user || ! $secreto) {
            $request->session()->forget(['2fa:user:id', '2fa:auth:remember']);

            return redirect()->route('login');
        }

        // Un mismo código solo vale una vez (evita reutilizar un código visto por encima del hombro)
        $valido = (new Google2FA())->verifyKey($secreto, $codigo)
            && Cache::add("2fa:usado:{$user->id}:{$codigo}", true, 120);

        if ($valido) {
            RateLimiter::clear($clave);
            Auth::loginUsingId($user->id, $request->session()->get('2fa:auth:remember', false));
            $request->session()->forget(['2fa:user:id', '2fa:auth:remember']);
            $request->session()->regenerate();

            return redirect()->route($user->panelRoute());
        }

        RateLimiter::hit($clave, 900);

        return back()->withErrors(['code' => 'El código de autenticación es inválido.']);
    }
}
