<!DOCTYPE html>
<html lang="id">
<head>
@include('partials.head', ['title' => 'Beranda'])
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<div class="shell" id="app-shell">
    <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>
    <aside class="sidebar" id="sidebar-drawer" aria-label="Navigasi pengguna">
        <div class="sidebar-head">
            <div class="sidebar-brand">
                @include('partials.logo')
                <span class="sidebar-role-pill">USER</span>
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

        <div class="sidebar-group" aria-hidden="true">Menu Saya</div>
        <nav class="sidebar-nav" aria-label="Menu pengguna">
            <button class="nav-item active" data-section="ringkasan" title="Ringkasan">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                    <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                </svg>
                <span class="nav-label">Ringkasan</span>
            </button>
            <button class="nav-item" data-section="aktivitas" title="Aktivitas Saya">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                </svg>
                <span class="nav-label">Aktivitas Saya</span>
                <span class="nav-pill hidden" id="u-badge-acts">0</span>
            </button>
            <button class="nav-item" data-section="peta" title="Peta & Rute">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/>
                    <line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/>
                </svg>
                <span class="nav-label">Peta &amp; Rute</span>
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
                    <div class="who">Aktivitasmu tersinkron dari aplikasi HP KAYUAH</div>
                </div>
            </div>
            <div class="who topbar-user">{{ auth()->user()->name }} · {{ auth()->user()->email }} · <span class="badge">user</span></div>
        </div>

        <div class="filters" id="filters">
            <label>Mode
                <select id="u-mode">
                    <option value="">Semua mode</option>
                    <option value="sepeda">Sepeda</option>
                    <option value="lari">Lari</option>
                    <option value="jalan">Jalan</option>
                    <option value="motor">Motor</option>
                    <option value="mobil">Mobil</option>
                </select>
            </label>
        </div>

        {{-- RINGKASAN --}}
        <section class="section active" id="section-ringkasan">
            <div class="cards" style="grid-template-columns:repeat(4,1fr)">
                <div class="stat"><div class="label">Total aktivitas</div><div class="value" id="u-acts">–</div></div>
                <div class="stat"><div class="label">Total jarak</div><div class="value" id="u-dist">–</div></div>
                <div class="stat"><div class="label">Total waktu</div><div class="value" id="u-dur">–</div></div>
                <div class="stat"><div class="label">Total kalori</div><div class="value" id="u-cal">–</div></div>
            </div>
            <div class="panel">
                <h3>Aktivitas terakhirmu</h3>
                <div style="overflow:auto">
                    <table>
                        <thead><tr>
                            <th>Judul</th><th>Mode</th><th>Tanggal</th><th>Jarak</th><th>Waktu</th>
                        </tr></thead>
                        <tbody id="u-recent"><tr><td colspan="5" class="loading">Memuat dari API…</td></tr></tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- AKTIVITAS --}}
        <section class="section" id="section-aktivitas">
            <div class="panel">
                <h3>Semua aktivitasmu</h3>
                <div style="overflow:auto">
                    <table>
                        <thead><tr>
                            <th>Judul</th><th>Mode</th><th>Tanggal</th><th>Jarak</th>
                            <th>Waktu</th><th>Kecepatan</th><th>Kalori</th><th>Elevasi</th>
                        </tr></thead>
                        <tbody id="u-body"><tr><td colspan="8" class="loading">Memuat dari API…</td></tr></tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- PETA & RUTE --}}
        <section class="section" id="section-peta">
            <div class="panel">
                <div class="head" style="flex-wrap:wrap;gap:.8rem">
                    <h3>Peta &amp; Rute yang Pernah Kamu Rekam</h3>
                    <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap">
                        <div class="map-style-toggle" id="user-map-style-toggle" role="group" aria-label="Tampilan peta" style="display:flex;gap:.4rem">
                            <button type="button" class="btn small" data-map-style="mapbox" style="display:inline-flex;align-items:center;gap:.35rem">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                                Mapbox
                            </button>
                            <button type="button" class="btn small secondary" data-map-style="satellite" style="display:inline-flex;align-items:center;gap:.35rem">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                                Satelit
                            </button>
                        </div>
                        <label style="font-size:.88rem;color:var(--muted);display:flex;align-items:center;gap:.45rem">
                            Pilih Rute
                            <select id="u-map-activity" style="padding:.45rem .65rem;border:1px solid var(--border);border-radius:9px;background:#fff;max-width:280px">
                                <option value="latest">Rute terbaru</option>
                                <option value="all">Semua rute</option>
                            </select>
                        </label>
                    </div>
                </div>
                <div id="user-map"></div>
                <p class="sample-note" style="margin-top:.7rem">
                    Garis oranye = <code>route_points</code> aktivitasmu · Titik hijau = mulai, titik hitam = selesai.
                    Peta © Mapbox © OpenStreetMap contributors.
                </p>
            </div>
        </section>
    </main>
</div>

<aside class="drawer" id="drawer" aria-hidden="true">
    <button class="close" id="drawer-close" type="button" aria-label="Tutup">×</button>
    <div id="drawer-content"><div class="loading">Memuat detail…</div></div>
</aside>

<script>
    window.KAYUAH_USER = {
        apiBase: @json(url('/api')),
        apiToken: @json($apiToken),
        mapboxToken: @json(config('services.mapbox.token')),
    };
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/user-dashboard.js') }}?v={{ @filemtime(public_path('js/user-dashboard.js')) ?: 2 }}"></script>
</body>
</html>
