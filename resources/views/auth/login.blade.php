<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head', ['title' => 'Masuk'])</head>
<body>
@include('partials.splash')

<div class="auth-wrap">
    <section class="auth-hero">
        @include('partials.logo')
        <h1>Rekap semua kayuhan, satu dashboard.</h1>
        <p>Website admin desktop KAYUAH terhubung lewat API yang sama dengan aplikasi HP:
           aktivitas yang direkam pengguna dari HP langsung muncul di rekap admin.</p>
        <div class="hero-stats">
            <div><b>5 mode</b><span>Sepeda · Lari · Jalan · Motor · Mobil</span></div>
            <div><b>API</b><span>Laravel Sanctum, siap untuk Flutter</span></div>
            <div><b>Padang</b><span>Rute dari atas, ekspor CSV</span></div>
        </div>
        <p class="sample-note">Data contoh pratinjau dari seeder — bukan data pengguna asli.</p>
    </section>

    <main class="auth-panel">
        <div class="auth-card">
            @include('partials.logo')
            <h2>Masuk</h2>
            <p class="sub">Masuk sebagai admin atau pengguna KAYUAH.</p>

            @if (session('status'))<div class="alert">{{ session('status') }}</div>@endif

            <form method="POST" action="{{ url('/login') }}">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder="admin@kayuh.id" autocomplete="email" required autofocus>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="pw-wrap">
                        <input type="password" id="password" name="password"
                               placeholder="Kata sandi kamu" autocomplete="current-password" required>
                        <button type="button" data-toggle-password="password">Lihat</button>
                    </div>
                    @error('password')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="row-between">
                    <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                    <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
                </div>
                <button class="btn" type="submit">Masuk</button>
            </form>

            <div class="divider">atau</div>
            @include('partials.google-signin', [
                'context' => 'signin',
                'text' => 'signin_with',
                'fallback' => 'Masuk dengan Google (belum aktif)',
            ])
            <p style="text-align:center;margin:1.1rem 0 0">
                Belum punya akun? <a href="{{ route('register') }}">Daftar</a>
            </p>
            <p style="text-align:center;margin:.55rem 0 0;font-size:.88rem">
                <a href="{{ route('admin.login') }}">Masuk sebagai Admin →</a>
            </p>
            <div class="replay">
                <button type="button" id="replay-splash">↻ Putar ulang animasi loading</button>
            </div>
        </div>
    </main>
</div>
<script src="{{ asset('js/auth.js') }}"></script>
</body>
</html>
