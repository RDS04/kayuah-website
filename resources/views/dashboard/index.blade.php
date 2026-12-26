<!DOCTYPE html>
<html lang="id">
<head>
@include('partials.head', ['title' => 'Dashboard Admin'])
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        @include('partials.logo')
        <button class="nav-item active" data-section="ringkasan">▦ Ringkasan</button>
        <button class="nav-item" data-section="aktivitas">≣ Aktivitas</button>
        <button class="nav-item" data-section="pengguna">◎ Pengguna</button>
        <button class="nav-item" data-section="peta">⌖ Peta / Rute</button>
        <button class="nav-item" data-section="api">&lt;/&gt; API</button>
        <button class="nav-item" data-section="pengaturan">⚙ Pengaturan</button>
        <div class="spacer"></div>
        <div class="api-status" id="api-status">
            <span class="dot"></span>
            <span><b id="api-status-text">Memeriksa API…</b><br><code>{{ url('/api') }}</code></span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="nav-item" type="submit">⎋ Keluar</button>
        </form>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <h1 id="page-title">Ringkasan</h1>
                <div class="who">Rekap semua aktivitas pengguna KAYUAH · data contoh pratinjau dari seeder</div>
            </div>
            <div class="who">{{ auth()->user()->name }} · {{ auth()->user()->email }} · <span class="badge">admin</span></div>
        </div>

        <div class="filters" id="filters">
            <label>Rentang
                <select id="f-range">
                    <option value="all">Semua waktu</option>
                    <option value="year">Tahun ini</option>
                    <option value="month">Bulan ini</option>
                    <option value="week">Minggu ini</option>
                </select>
            </label>
            <label>Mode
                <select id="f-mode">
                    <option value="">Semua mode</option>
                    <option value="sepeda">Sepeda</option>
                    <option value="lari">Lari</option>
                    <option value="jalan">Jalan</option>
                    <option value="motor">Motor</option>
                    <option value="mobil">Mobil</option>
                </select>
            </label>
            <input type="search" id="f-search" placeholder="Cari nama pengguna / judul aktivitas…">
            <span class="grow"></span>
            <button class="btn small secondary" id="btn-csv" type="button">⬇ Ekspor CSV</button>
        </div>

        {{-- RINGKASAN --}}
        <section class="section active" id="section-ringkasan">
            <div class="cards">
                <div class="stat"><div class="label">Total pengguna</div><div class="value" id="s-users">–</div></div>
                <div class="stat"><div class="label">Total aktivitas</div><div class="value" id="s-activities">–</div></div>
                <div class="stat"><div class="label">Total jarak</div><div class="value" id="s-distance">–</div></div>
                <div class="stat"><div class="label">Total waktu</div><div class="value" id="s-duration">–</div></div>
                <div class="stat"><div class="label">Total kalori</div><div class="value" id="s-calories">–</div></div>
            </div>
            <div class="grid-2">
                <div class="panel">
                    <div class="head">
                        <h3>Aktivitas 12 bulan terakhir</h3>
                        <span class="toggle" id="chart-toggle">
                            <button type="button" data-metric="activities" class="active">Aktivitas</button>
                            <button type="button" data-metric="distance_km">Jarak (km)</button>
                        </span>
                    </div>
                    <div class="bars" id="chart-bars"><div class="loading">Memuat dari API…</div></div>
                </div>
                <div class="panel">
                    <h3>Sebaran per mode</h3>
                    <div id="by-mode"><div class="loading">Memuat…</div></div>
                </div>
            </div>
            <div class="grid-2">
                <div class="panel">
                    <h3>Aktivitas terbaru</h3>
                    <div id="recent"><div class="loading">Memuat…</div></div>
                </div>
                <div class="panel">
                    <h3>Pengguna teraktif</h3>
                    <div id="top-users"><div class="loading">Memuat…</div></div>
                </div>
            </div>
        </section>

        {{-- AKTIVITAS --}}
        <section class="section" id="section-aktivitas">
            <div class="panel">
                <div class="head">
                    <h3>Semua aktivitas pengguna</h3>
                    <label>Urutkan
                        <select id="f-sort">
                            <option value="latest">Terbaru</option>
                            <option value="oldest">Terlama</option>
                            <option value="distance">Jarak terjauh</option>
                            <option value="calories">Kalori terbanyak</option>
                            <option value="duration">Durasi terlama</option>
                        </select>
                    </label>
                </div>
                <div style="overflow:auto">
                <table>
                    <thead><tr>
                        <th>Pengguna</th><th>Judul</th><th>Mode</th><th>Tanggal</th>
                        <th>Jarak</th><th>Waktu</th><th>Kecepatan</th><th>Kalori</th><th>Elevasi</th>
                    </tr></thead>
                    <tbody id="activities-body"><tr><td colspan="9" class="loading">Memuat dari API…</td></tr></tbody>
                </table>
                </div>
                <div class="pager">
                    <span id="pager-info"></span>
                    <button type="button" id="page-prev">‹ Sebelumnya</button>
                    <button type="button" id="page-next">Berikutnya ›</button>
                </div>
            </div>
        </section>

        {{-- PENGGUNA --}}
        <section class="section" id="section-pengguna">
            <div class="user-grid" id="users-grid"><div class="loading">Memuat dari API…</div></div>
        </section>

        {{-- PETA --}}
        <section class="section" id="section-peta">
            <div class="panel">
                <h3>Rute aktivitas di Padang (dilihat dari atas)</h3>
                <div id="map"></div>
                <p class="sample-note" style="margin-top:.7rem">
                    Garis oranye = <code>route_points</code> aktivitas terbaru sesuai filter.
                    Peta © OpenStreetMap contributors, ditampilkan dengan Leaflet.
                </p>
            </div>
        </section>

        {{-- API --}}
        <section class="section" id="section-api">
            <div class="panel" style="margin-bottom:1rem">
                <h3>Terhubung menggunakan API</h3>
                <p style="color:var(--muted);line-height:1.65;margin:0">
                    Aplikasi HP Flutter dan website admin desktop ini mengonsumsi API yang sama
                    dari backend Laravel ini. Dashboard ini sendiri mengambil data lewat
                    <code>fetch()</code> ke endpoint <code>/api/admin/…</code> memakai token
                    Laravel Sanctum sesi loginmu — bukan query langsung dari Blade.
                    Base URL: <code>{{ url('/api') }}</code>
                </p>
            </div>
            <div id="endpoint-list"></div>
            <div class="panel">
                <h3>Contoh respons <code>GET /api/admin/summary</code></h3>
                <pre id="api-example">Memuat…</pre>
            </div>
        </section>

        {{-- PENGATURAN --}}
        <section class="section" id="section-pengaturan">
            <div class="panel" style="max-width:640px">
                <h3>Pengaturan</h3>
                <p style="color:var(--muted);line-height:1.65">
                    Masuk sebagai <b>{{ auth()->user()->name }}</b> ({{ auth()->user()->email }}, role admin).
                </p>
                <p style="color:var(--muted);line-height:1.65">
                    ⚠️ Akun admin contoh memakai kata sandi <b>password</b>. Ganti segera lewat
                    <code>php artisan tinker</code> atau buat admin baru, lalu hapus data contoh
                    sebelum dipakai sungguhan. Lihat README.md proyek ini.
                </p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn small" type="submit">Keluar</button>
                </form>
            </div>
        </section>
    </main>
</div>

<aside class="drawer" id="drawer" aria-hidden="true">
    <button class="close" id="drawer-close" type="button" aria-label="Tutup">×</button>
    <div id="drawer-content"><div class="loading">Memuat detail…</div></div>
</aside>

<script>
    window.KAYUAH = {
        apiBase: @json(url('/api')),
        apiToken: @json($apiToken),
    };
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/dashboard.js') }}"></script>
</body>
</html>
