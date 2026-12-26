<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head', ['title' => 'Lupa kata sandi'])</head>
<body>
<div class="auth-wrap">
    <section class="auth-hero">
        @include('partials.logo')
        <h1>Lupa kata sandi?</h1>
        <p>Pengiriman email reset belum diaktifkan di proyek ini.
           Untuk akun contoh, kata sandinya <b>password</b> — dan wajib diganti
           sebelum dipakai sungguhan.</p>
    </section>
    <main class="auth-panel">
        <div class="auth-card">
            @include('partials.logo')
            <h2>Lupa kata sandi</h2>
            <p class="sub">Masukkan email akunmu. Fitur kirim tautan reset
               akan aktif setelah mailer dikonfigurasi di <code>.env</code>.</p>
            <form method="GET" action="{{ route('password.request') }}"
                  onsubmit="alert('Pengiriman email reset belum diaktifkan. Lihat README.'); return false;">
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="nama@email.com" required>
                </div>
                <button class="btn" type="submit">Kirim tautan reset</button>
            </form>
            <p style="text-align:center;margin:1.1rem 0 0">
                Ingat kata sandimu? <a href="{{ route('login') }}">Kembali masuk</a>
            </p>
        </div>
    </main>
</div>
</body>
</html>
