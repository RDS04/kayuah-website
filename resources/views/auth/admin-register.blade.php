<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head', ['title' => 'Daftar Admin'])</head>
<body>
<div class="auth-wrap">
    <section class="auth-hero">
        @include('partials.logo')
        <h1>Registrasi Admin KAYUAH.</h1>
        <p>Buat akun administrator baru untuk mengelola rekap aktivitas kayuhan,
           pengguna, rute Padang, dan ekspor CSV pada dashboard admin.</p>
        <div class="hero-stats">
            <div><b>5 mode</b><span>Sepeda · Lari · Jalan · Motor · Mobil</span></div>
            <div><b>API</b><span>Laravel Sanctum, terhubung ke HP</span></div>
            <div><b>Padang</b><span>Rute dari atas, ekspor CSV</span></div>
        </div>
        <p class="sample-note">Pendaftaran ini membuat akun dengan role admin.</p>
    </section>

    <main class="auth-panel">
        <div class="auth-card">
            @include('partials.logo')
            <h2>Daftar Admin</h2>
            <p class="sub">Buat akun administrator KAYUAH baru.</p>

            <form method="POST" action="{{ route('admin.register.post') }}">
                @csrf
                <div class="field">
                    <label for="name">Nama lengkap</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}"
                           placeholder="Nama admin" autocomplete="name" required autofocus>
                    @error('name')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="email">Email Admin</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder="admin@kayuh.id" autocomplete="email" required>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="pw-wrap">
                        <input type="password" id="password" name="password"
                               placeholder="Minimal 8 karakter" autocomplete="new-password" required>
                        <button type="button" data-toggle-password="password">Lihat</button>
                    </div>
                    <div class="strength"><i id="strength-bar"></i></div>
                    <div class="strength-label" id="strength-label">Minimal 8 karakter, campur huruf besar/kecil dan angka.</div>
                    @error('password')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">Ulangi kata sandi</label>
                    <div class="pw-wrap">
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               placeholder="Ketik ulang kata sandi" autocomplete="new-password" required>
                        <button type="button" data-toggle-password="password_confirmation">Lihat</button>
                    </div>
                </div>
                <label class="check" style="margin-bottom:1rem">
                    <input type="checkbox" name="terms" value="1" required>
                    <span>Saya menyetujui syarat dan ketentuan admin KAYUAH.</span>
                </label>
                @error('terms')<div class="error" style="margin-bottom:1rem">{{ $message }}</div>@enderror
                <button class="btn" type="submit">Daftar Admin</button>
            </form>

            <p style="text-align:center;margin:1.1rem 0 0">
                Sudah punya akun admin? <a href="{{ route('login') }}">Masuk</a>
            </p>
            <p style="text-align:center;margin:.55rem 0 0;font-size:.88rem">
                <a href="{{ route('register') }}">Daftar sebagai Pengguna Biasa →</a>
            </p>
        </div>
    </main>
</div>
<script src="{{ asset('js/auth.js') }}"></script>
</body>
</html>
