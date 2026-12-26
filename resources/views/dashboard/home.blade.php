<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head', ['title' => 'Beranda'])</head>
<body>
<main style="max-width:760px;margin:0 auto;padding:3rem 1.5rem">
    @include('partials.logo')
    <h1 style="margin:1.4rem 0 .4rem">Halo, {{ auth()->user()->name }} 👋</h1>
    <p style="color:var(--muted);line-height:1.65">
        Kamu masuk sebagai pengguna biasa. Aktivitasmu direkam dari aplikasi HP KAYUAH
        lalu dikirim ke API yang sama dengan website ini
        (<code>POST /api/activities</code> memakai token Sanctum).
        Rekap semua pengguna hanya bisa dibuka akun admin.
    </p>
    <div class="panel" style="margin:1.4rem 0">
        <h3>Aktivitas terakhirmu</h3>
        <div id="my-activities"><div class="loading">Memuat dari API…</div></div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn small" type="submit">Keluar</button>
    </form>
</main>
<script>
    fetch(@json(url('/api/activities?per_page=5')), {
        headers: { 'Authorization': 'Bearer ' + @json($apiToken), 'Accept': 'application/json' }
    }).then(r => r.json()).then(data => {
        const el = document.getElementById('my-activities');
        if (!data.data || !data.data.length) {
            el.innerHTML = '<p style="color:var(--muted)">Belum ada aktivitas. Rekam dari aplikasi HP dulu ya.</p>';
            return;
        }
        el.innerHTML = data.data.map(a =>
            '<div class="rank"><div class="who"><b>' + a.title + '</b><span>' +
            new Date(a.started_at).toLocaleString('id-ID') + '</span></div>' +
            '<b>' + Number(a.distance_km).toLocaleString('id-ID') + ' km</b></div>'
        ).join('');
    }).catch(() => {
        document.getElementById('my-activities').textContent = 'Gagal memuat dari API.';
    });
</script>
</body>
</html>
