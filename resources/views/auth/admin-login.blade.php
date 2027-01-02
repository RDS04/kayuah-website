<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head', ['title' => 'Masuk Admin'])</head>
<body>
<div class="auth-wrap">
    @include('partials.auth-hero', [
        'badge' => 'PORTAL ADMINISTRATOR',
        'headline' => 'Kelola aktivitas & pengguna KAYUAH.',
        'subtitle' => 'Masuk sebagai administrator untuk memantau aktivitas, rute peta, pengguna, notifikasi, dan ekspor laporan.',
    ])

    <main class="auth-panel">
        <div class="auth-card">
            <div class="auth-card-head">
                @include('partials.logo')
                <span class="auth-role-badge admin">ADMIN</span>
            </div>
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
