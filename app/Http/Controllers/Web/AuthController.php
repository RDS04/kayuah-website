<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): Response|RedirectResponse
    {
        if (Auth::check()) {
            if (! $request->session()->has('api_token')) {
                $this->issueApiToken($request);
            }

            return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'home');
        }

        return response()
            ->view('auth.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function showAdminLogin(Request $request): Response|RedirectResponse
    {
        if (Auth::check()) {
            if (! $request->session()->has('api_token')) {
                $this->issueApiToken($request);
            }

            return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'home');
        }

        return response()
            ->view('auth.admin-login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function adminLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email admin wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = 'admin-login:'.strtolower((string) $credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."])
                ->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['email' => 'Email atau kata sandi admin salah.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);

        if (! Auth::user()->isAdmin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Akun ini bukan admin. Silakan masuk lewat halaman login pengguna.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $this->issueApiToken($request);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function showAdminRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'home');
        }

        return view('auth.admin-register');
    }

    public function adminRegister(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Ulangan kata sandi tidak sama.',
            'terms.accepted' => 'Kamu harus menyetujui syarat dan ketentuan.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'admin',
        ]);

        return redirect()->route('login')
            ->with('status', 'Pendaftaran admin berhasil. Silakan masuk menggunakan form login.');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = 'web-login:'.strtolower((string) $credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."])
                ->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();
        $this->issueApiToken($request);

        return redirect()->intended(
            Auth::user()->isAdmin() ? route('admin.dashboard') : route('home')
        );
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'home');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Ulangan kata sandi tidak sama.',
            'terms.accepted' => 'Kamu harus menyetujui syarat dan ketentuan.',
        ]);

        $user = User::create([...$data, 'role' => 'user']);
        Auth::login($user);
        $request->session()->regenerate();
        $this->issueApiToken($request);

        return redirect()->route('home')->with('status', 'Pendaftaran berhasil. Selamat datang di KAYUAH!');
    }

    public function logout(Request $request): RedirectResponse
    {
        // Cabut token API yang dipakai dashboard web sesi ini.
        Auth::user()?->tokens()->where('name', 'kayuh-web')->delete();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function googleLogin(Request $request): RedirectResponse
    {
        $request->validate([
            'credential' => ['required', 'string'],
        ]);

        $clientId = config('services.google.client_id');
        if (! $clientId) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Google Client ID belum dikonfigurasi.']);
        }

        $response = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $request->string('credential')->toString(),
        ]);

        if (! $response->successful()) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Token Google tidak valid atau kedaluwarsa.']);
        }

        $payload = $response->json();
        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $validIssuer = in_array($payload['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true);

        if (($payload['aud'] ?? null) !== $clientId || ! $validIssuer || ! $emailVerified || empty($payload['sub']) || empty($payload['email'])) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Verifikasi akun Google gagal.']);
        }

        $user = User::where('google_id', $payload['sub'])
            ->orWhere('email', $payload['email'])
            ->first();

        if ($user) {
            $updates = [];
            if (! $user->google_id) {
                $updates['google_id'] = $payload['sub'];
            }
            if (! $user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if ($updates !== []) {
                $user->update($updates);
            }
        } else {
            $user = User::create([
                'name' => $payload['name'] ?? explode('@', $payload['email'])[0],
                'email' => $payload['email'],
                'google_id' => $payload['sub'],
                'email_verified_at' => now(),
                'role' => 'user',
                'password' => null,
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $this->issueApiToken($request);

        return redirect()->intended(
            $user->isAdmin() ? route('admin.dashboard') : route('home')
        );
    }

    /**
     * Login otomatis dari aplikasi APK KAYUAH memakai token sekali pakai.
     */
    public function ssoLogin(Request $request): RedirectResponse
    {
        $token = trim((string) $request->query('token', ''));
        if ($token === '') {
            return redirect()->route('login')
                ->withErrors(['email' => 'Token login otomatis tidak ditemukan.']);
        }

        $row = DB::table('web_sso_tokens')
            ->where('token', $token)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $row) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Link login otomatis sudah kedaluwarsa atau sudah digunakan. Silakan buka ulang dari aplikasi KAYUAH.']);
        }

        DB::table('web_sso_tokens')
            ->where('id', $row->id)
            ->update(['used_at' => now()]);

        $user = User::find($row->user_id);
        if (! $user) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun pengguna tidak ditemukan.']);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $this->issueApiToken($request);

        return redirect()->intended(
            $user->isAdmin() ? route('admin.dashboard') : route('home')
        );
    }

    /**
     * Dashboard web mengambil data lewat endpoint /api/... yang sama dengan
     * aplikasi HP, memakai token Sanctum ini (disimpan di session server,
     * diteruskan ke JavaScript hanya untuk sesi login ini).
     */
    private function issueApiToken(Request $request): void
    {
        $user = Auth::user();
        $user->tokens()->where('name', 'kayuh-web')->delete();
        $request->session()->put('api_token', $user->createToken('kayuh-web')->plainTextToken);
    }
}
