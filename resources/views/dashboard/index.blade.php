<!DOCTYPE html>
<html lang="id">
<head>
@include('partials.head', ['title' => 'Dashboard Admin'])
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<div class="shell" id="app-shell">
    <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>
    <aside class="sidebar" id="sidebar-drawer" aria-label="Navigasi utama">
        <div class="sidebar-head">
            <div class="sidebar-brand">
                @include('partials.logo')
                <span class="sidebar-role-pill">ADMIN</span>
            </div>
            <button class="icon-btn sidebar-collapse" id="sidebar-collapse" type="button"
                    aria-label="Perkecil atau perluas sidebar" aria-pressed="false" title="Perkecil sidebar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 18l-6-6 6-6"/>
                </svg>
            </button>
            <button class="icon-btn sidebar-close" id="sidebar-close" type="button" aria-label="Tutup menu">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="sidebar-profile" title="{{ auth()->user()->name }} ({{ auth()->user()->email }})">
            <div class="sidebar-avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="sidebar-profile-meta">
                <b>{{ auth()->user()->name }}</b>
                <span>{{ auth()->user()->email }}</span>
            </div>
        </div>

        <div class="sidebar-group" aria-hidden="true">Menu Utama</div>
        <nav class="sidebar-nav" aria-label="Menu dashboard">
            <button class="nav-item active" data-section="ringkasan" title="Ringkasan">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                    <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                </svg>
                <span class="nav-label">Ringkasan</span>
            </button>
            <button class="nav-item" data-section="aktivitas" title="Aktivitas">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                </svg>
                <span class="nav-label">Aktivitas</span>
                <span class="nav-pill hidden" id="nav-badge-activities">0</span>
            </button>
            <button class="nav-item" data-section="pengguna" title="Pengguna">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                <span class="nav-label">Pengguna</span>
                <span class="nav-pill hidden" id="nav-badge-users">0</span>
            </button>
            <button class="nav-item" data-section="peta" title="Peta / Rute">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/>
                    <line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/>
                </svg>
                <span class="nav-label">Peta / Rute</span>
            </button>
            <button class="nav-item" data-section="notifikasi" title="Notifikasi & Pesan">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <span class="nav-label">Notifikasi</span>
                <span class="nav-pill hidden" id="nav-badge-messages">0</span>
            </button>
            <button class="nav-item" data-section="galeri" title="Galeri Landing">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/>
                    <polyline points="21 15 16 10 5 21"/>
                </svg>
                <span class="nav-label">Galeri Landing</span>
            </button>
            <button class="nav-item" data-section="ulasan" title="Rating &amp; Ulasan APK">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                </svg>
                <span class="nav-label">Rating &amp; Ulasan</span>
                <span class="nav-pill hidden" id="nav-badge-feedbacks">0</span>
            </button>
            <div class="sidebar-group" aria-hidden="true" style="margin-top:.55rem">Sistem</div>
            <button class="nav-item" data-section="api" title="API">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
                </svg>
                <span class="nav-label">API</span>
            </button>
            <button class="nav-item" data-section="pengaturan" title="Pengaturan">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="3"/>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.86 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                </svg>
                <span class="nav-label">Pengaturan</span>
            </button>
        </nav>

        <div class="spacer"></div>

        <div class="api-status" id="api-status" title="{{ url('/api') }}">
            <span class="dot"></span>
            <span class="api-meta"><b id="api-status-text">Memeriksa API…</b><br><code>{{ url('/api') }}</code></span>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="nav-item nav-logout" type="submit" title="Keluar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                <span class="nav-label">Keluar</span>
            </button>
        </form>
    </aside>

    <main class="main" id="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <button class="icon-btn menu-toggle" id="sidebar-open" type="button"
                        aria-label="Buka menu" aria-expanded="false" aria-controls="sidebar-drawer">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <div>
                    <h1 id="page-title">Ringkasan</h1>
                    <div class="who">Rekap semua aktivitas pengguna KAYUAH · data contoh pratinjau dari seeder</div>
                </div>
            </div>
            <div class="who topbar-user">{{ auth()->user()->name }} · {{ auth()->user()->email }} · <span class="badge">admin</span></div>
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
                <div class="stat"><div class="label">Kunjungan website</div><div class="value" id="s-visits">–</div></div>
                <div class="stat"><div class="label">Unduhan APK</div><div class="value" id="s-apk-downloads">–</div></div>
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
            <div class="panel" style="margin-bottom:1rem">
                <div class="head" style="flex-wrap:wrap;gap:.8rem">
                    <h3>Rute aktivitas di Padang (dilihat dari atas)</h3>
                    <div class="map-style-toggle" id="admin-map-style-toggle" role="group" aria-label="Tampilan peta" style="display:flex;gap:.4rem">
                        <button type="button" class="btn small" data-map-style="mapbox" style="display:inline-flex;align-items:center;gap:.35rem">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                            Mapbox
                        </button>
                        <button type="button" class="btn small secondary" data-map-style="satellite" style="display:inline-flex;align-items:center;gap:.35rem">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                            Satelit
                        </button>
                    </div>
                </div>
                <div id="map"></div>
                <p class="sample-note" style="margin-top:.7rem">
                    Garis oranye = <code>route_points</code> aktivitas terbaru sesuai filter.
                    Peta © Mapbox © OpenStreetMap contributors, ditampilkan dengan Leaflet.
                </p>
            </div>
            <div class="panel">
                <h3>Area Peta Offline yang Diunduh Pengguna</h3>
                <div style="overflow:auto;max-height:68vh">
                    <table>
                        <thead><tr>
                            <th>Pengguna</th><th>Area Peta</th><th>Detail</th><th>Ukuran</th><th>Diunduh</th>
                        </tr></thead>
                        <tbody id="offline-maps-body"><tr><td colspan="5" class="loading">Memuat dari API…</td></tr></tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- NOTIFIKASI & PESAN APLIKASI --}}
        <section class="section" id="section-notifikasi">
            <div class="panel">
                <div class="head" style="flex-wrap:wrap;gap:.8rem">
                    <h3>Notifikasi &amp; Aktivitas Pesan Aplikasi</h3>
                </div>
                <div class="filters" style="margin-bottom:1rem;box-shadow:none">
                    <input type="search" id="f-msg-search" placeholder="Cari judul atau isi pesan…">
                    <input type="search" id="f-msg-user" placeholder="Cari nama / email pengguna…">
                    <label>Status
                        <select id="f-msg-status">
                            <option value="">Semua status</option>
                            <option value="unread">Belum dibaca</option>
                            <option value="read">Dibaca</option>
                        </select>
                    </label>
                    <label>Jenis
                        <select id="f-msg-type">
                            <option value="">Semua jenis</option>
                            <option value="device_connected">Perangkat terhubung</option>
                            <option value="follow">Pengikut baru</option>
                            <option value="activity">Pencapaian aktivitas</option>
                        </select>
                    </label>
                    <button class="btn small secondary" id="f-msg-reset" type="button">Reset</button>
                </div>
                <div style="overflow:auto;max-height:68vh">
                    <table>
                        <thead><tr>
                            <th>Pengguna</th><th>Jenis</th><th>Judul</th><th>Pesan</th><th>Status</th><th>Waktu</th>
                        </tr></thead>
                        <tbody id="messages-body"><tr><td colspan="6" class="loading">Memuat dari API…</td></tr></tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- GALERI LANDING --}}
        <section class="section" id="section-galeri">
            <div class="grid-2" style="grid-template-columns:1fr 1.3fr">
                <div class="panel">
                    <h3>Tambah Foto &amp; Tulisan Landing Page</h3>
                    <p style="color:var(--muted);font-size:.9rem;margin:0 0 1rem">
                        Foto dan tulisan yang diunggah di sini langsung tampil pada bagian Peta Offline di landing page (bisa digeser &amp; berganti otomatis seperti tumpukan kartu).
                    </p>
                    <form id="galeri-form">
                        <div class="field">
                            <label for="g-title">Judul Foto</label>
                            <input type="text" id="g-title" name="title" placeholder="Contoh: Pantai Padang — rute favorit pesepeda kota" required>
                        </div>
                        <div class="field">
                            <label for="g-subtitle">Keterangan</label>
                            <input type="text" id="g-subtitle" name="subtitle" placeholder="Contoh: Jalur ini tetap terekam mulus walau sinyal hilang.">
                        </div>
                        <div class="field">
                            <label for="g-image">Pilih Gambar (JPG / PNG / WEBP, maks 5 MB)</label>
                            <input type="file" id="g-image" name="image" accept="image/*" required style="width:100%;padding:.55rem;border:1px solid var(--border);border-radius:10px;background:#fff">
                        </div>
                        <div id="galeri-msg" style="font-size:.88rem;margin-bottom:.8rem"></div>
                        <button class="btn" type="submit" id="galeri-submit">Simpan ke Landing Page</button>
                    </form>
                </div>
                <div class="panel">
                    <h3>Daftar Foto Landing Page</h3>
                    <div id="galeri-list"><div class="loading">Memuat galeri…</div></div>
                </div>
            </div>
        </section>

        {{-- RATING & ULASAN APK --}}
        <section class="section" id="section-ulasan">
            <div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(200px,260px));margin-bottom:1rem">
                <div class="stat"><div class="label">Rata-rata Rating</div><div class="value" id="fb-avg-rating">–</div></div>
                <div class="stat"><div class="label">Total Ulasan</div><div class="value" id="fb-total-count">–</div></div>
            </div>
            <div class="panel">
                <div class="head" style="flex-wrap:wrap;gap:.8rem">
                    <h3>Rating &amp; Masukan APK dari Landing Page</h3>
                </div>
                <div class="filters" style="margin-bottom:1rem;box-shadow:none">
                    <input type="search" id="f-fb-search" placeholder="Cari nama, kota, atau isi ulasan…">
                    <label>Rating
                        <select id="f-fb-rating">
                            <option value="">Semua rating</option>
                            <option value="5">5 Bintang (★★★★★)</option>
                            <option value="4">4 Bintang (★★★★)</option>
                            <option value="3">3 Bintang (★★★)</option>
                            <option value="2">2 Bintang (★★)</option>
                            <option value="1">1 Bintang (★)</option>
                        </select>
                    </label>
                </div>
                <div style="overflow:auto;max-height:64vh">
                    <table>
                        <thead><tr>
                            <th>Pengirim</th><th>Kota / Komunitas</th><th>Rating</th><th>Pesan / Masukan</th><th>Waktu</th><th>Aksi</th>
                        </tr></thead>
                        <tbody id="feedbacks-body"><tr><td colspan="6" class="loading">Memuat ulasan…</td></tr></tbody>
                    </table>
                </div>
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
        mapboxToken: @json(config('services.mapbox.token')),
    };
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/dashboard.js') }}?v={{ @filemtime(public_path('js/dashboard.js')) ?: 2 }}"></script>
</body>
</html>
