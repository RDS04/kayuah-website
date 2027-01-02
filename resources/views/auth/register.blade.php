<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head', ['title' => 'Daftar'])</head>
<body>
@include('partials.splash')
<div class="auth-wrap">
    @include('partials.auth-hero', [
        'badge' => 'GABUNG KOMUNITAS KAYUAH',
        'headline' => 'Mulai perjalananmu, simpan semua rute.',
        'subtitle' => 'Satu akun KAYUAH untuk merekam aktivitas olahraga, melihat statistik mingguan, dan terhubung dengan teman.',
    ])

    <main class="auth-panel">
        <div class="auth-card">
            <div class="auth-card-head">
                @include('partials.logo')
                <span class="auth-role-badge">DAFTAR PENGGUNA</span>
            </div>
            <h2>Daftar</h2>
            <p class="sub">Buat akun KAYUAH baru.</p>

            <form method="POST" action="{{ url('/register') }}">
                @csrf
                <div class="field">
                    <label for="name">Nama lengkap</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}"
                           placeholder="Nama kamu" autocomplete="name" required autofocus>
                    @error('name')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder="nama@email.com" autocomplete="email" required>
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
                    <span>Saya menyetujui syarat dan ketentuan KAYUAH.</span>
                </label>
                @error('terms')<div class="error" style="margin-bottom:1rem">{{ $message }}</div>@enderror
                <button class="btn" type="submit">Daftar</button>
            </form>

            <div class="divider">atau</div>
            @include('partials.google-signin', [
                'context' => 'signup',
                'text' => 'signup_with',
                'fallback' => 'Daftar dengan Google (belum aktif)',
            ])
            <p style="text-align:center;margin:1.1rem 0 0">
                Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
            </p>
        </div>
    </main>
</div>
<script src="{{ asset('js/auth.js') }}"></script>
</body>
</html>
