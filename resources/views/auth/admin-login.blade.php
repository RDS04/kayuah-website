<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head', ['title' => 'Masuk Admin'])</head>
<body>
<div class="auth-wrap">
    <section class="auth-hero">
        @include('partials.logo')
        <h1>Portal Admin KAYUAH.</h1>
        <p>Masuk khusus administrator untuk memantau rekap semua kayuhan,
           pengguna, rute Padang, dan ekspor CSV dari satu dashboard.</p>
        <div class="hero-stats">
            <div><b>5 mode</b><span>Sepeda · Lari · Jalan · Motor · Mobil</span></div>
            <div><b>API</b><span>Laravel Sanctum, terhubung ke HP</span></div>
            <div><b>Padang</b><span>Rute dari atas, ekspor CSV</span></div>
        </div>
        <p class="sample-note">Halaman ini khusus akun dengan role admin.</p>
    </section>

    <main class="auth-panel">
        <div class="auth-card">
            @include('partials.logo')
            <h2>Masuk Admin</h2>
            <p class="sub">Gunakan akun admin untuk membuka dashboard rekap.</p>

            @if (session('status'))<div class="alert">{{ session('status') }}</div>@endif

            <form method="POST" action="{{ route('admin.login.post') }}">
                @csrf
                <div class="field">
                    <label for="email">Email Admin</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder="admin@kayuh.id" autocomplete="email" required autofocus>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="pw-wrap">
                        <input type="password" id="password" name="password"
                               placeholder="Kata sandi admin" autocomplete="current-password" required>
                        <button type="button" data-toggle-password="password">Lihat</button>
                    </div>
                    @error('password')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="row-between">
                    <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                    <a href="{{ route('login') }}">← Login Pengguna</a>
                </div>
                <button class="btn" type="submit">Masuk Dashboard Admin</button>
            </form>

            <p style="text-align:center;margin:1.1rem 0 0">
                Belum punya akun admin? <a href="{{ route('admin.register') }}">Daftar Admin</a>
            </p>
        </div>
    </main>
</div>
<script src="{{ asset('js/auth.js') }}"></script>
</body>
</html>
