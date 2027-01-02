<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head', ['title' => 'Masuk'])</head>
<body>
@include('partials.splash')

<div class="auth-wrap">
    @include('partials.auth-hero', [
        'badge' => 'REKAM RUTE • OFFLINE-FIRST',
        'headline' => 'Rekam setiap kayuhan, lari, dan perjalananmu.',
        'subtitle' => 'Pantau jarak, kenaikan elevasi, kecepatan, dan peta rute secara menyeluruh di aplikasi HP maupun web KAYUAH.',
    ])

    <main class="auth-panel">
        <div class="auth-card">
            <div class="auth-card-head">
                @include('partials.logo')
                <span class="auth-role-badge">AKUN KAYUAH</span>
            </div>
            <h2>Masuk</h2>
            <p class="sub">Gunakan akun yang terdaftar di APK KAYUAH.</p>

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
        </div>
    </main>
</div>
<script src="{{ asset('js/auth.js') }}"></script>
</body>
</html>
