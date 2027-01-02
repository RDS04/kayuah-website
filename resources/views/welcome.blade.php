{{-- Landing page KAYUAH — hasil convert preview UI/UX ke Blade.
Letakkan file ini di resources/views/welcome.blade.php
Route contoh ada di README-CARA-PASANG.md pada ZIP ini. --}}
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="color-scheme" content="light dark">
  <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
  <title>KAYUAH — Rekam Rute Sepeda, Tetap Jalan Tanpa Sinyal</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Anton&family=Barlow+Semi+Condensed:wght@500;600;700&family=Barlow:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600;700&display=swap"
    rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/landing/welcome-1.css') }}">
<link rel="stylesheet" href="{{ asset('css/landing/welcome-2.css') }}">
<link rel="stylesheet" href="{{ asset('css/landing/welcome-3.css') }}">
<link rel="stylesheet" href="{{ asset('css/landing/welcome-4.css') }}">
<link rel="stylesheet" href="{{ asset('css/landing/welcome-5.css') }}">
</head>
<body>
@include('partials.splash')

  <!-- ============ NAVBAR ============ -->
  <header class="nav">
    <div class="wrap nav-in">
      <a class="logo" href="#atas" aria-label="KAYUAH — ke atas">
        <span class="logo-diamond"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.9"
            stroke-linecap="round" stroke-linejoin="round">
            <circle cx="5.5" cy="17" r="3.4" />
            <circle cx="18.5" cy="17" r="3.4" />
            <path d="M5.5 17 9 9h6l3.5 8M9 9 8 6H6.2M15 9l-1.2-3H11M12.5 17 9 9" />
          </svg></span>
        <span class="wordmark">KA<em>Y</em>UA<em>H</em></span>
      </a>
      <nav class="nav-links" aria-label="Menu utama">
        <a href="#fitur">Fitur</a>
        <a href="#cara-kerja">Cara Kerja</a>
        <a href="#peta-offline">Peta Offline</a>
        <a href="#perangkat">Perangkat</a>
        <a href="#statistik">Statistik</a>
        <a href="#faq">FAQ</a>
      </nav>
      <div class="nav-cta">
        @auth
          <a class="btn btn-ghost" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('home') }}">Dashboard</a>
          <form method="POST" action="{{ route('logout') }}" style="display:inline;margin:0">
            @csrf
            <button class="btn btn-ghost" type="submit" style="border-color:rgba(255,255,255,.35)">Keluar</button>
          </form>
        @else
          <a class="btn btn-ghost" href="{{ route('login') }}">Masuk</a>
        @endauth
        <a class="btn btn-orange" href="{{ route('apk.download') }}" download="kayuah.apk">Unduh Aplikasi</a>
      </div>
      <button class="burger" id="burger" aria-label="Buka menu" aria-expanded="false">☰</button>
    </div>
    <nav class="mobile-menu" id="mobileMenu" aria-label="Menu seluler">
      <a href="#fitur">Fitur</a>
      <a href="#cara-kerja">Cara Kerja</a>
      <a href="#peta-offline">Peta Offline</a>
      <a href="#perangkat">Perangkat</a>
      <a href="#statistik">Statistik</a>
      <a href="#faq">FAQ</a>
      @auth
        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('home') }}">Lanjut ke Dashboard</a>
        <form method="POST" action="{{ route('logout') }}" style="margin:0">
          @csrf
          <button type="submit" style="width:100%;color:#F28B82">Keluar</button>
        </form>
      @else
        <a href="{{ route('login') }}">Masuk</a>
      @endauth
      <a href="{{ route('apk.download') }}" download="kayuah.apk" style="color:#FF7A45">Unduh Aplikasi (APK)</a>
    </nav>
  </header>

  <!-- ============ HERO ============ -->
  <section class="hero" id="atas">
    <svg class="hero-route" viewBox="0 0 1440 640" preserveAspectRatio="none" aria-hidden="true">
      <path class="route-track" d="M-30 545 C 240 455, 360 585, 610 445 S 1040 175, 1470 245" />
      <path class="route-dash" d="M-30 545 C 240 455, 360 585, 610 445 S 1040 175, 1470 245" />
      <circle cx="72" cy="518" r="10" fill="#1E7A4C" stroke="#fff" stroke-width="4" />
      <rect x="1368" y="218" width="22" height="22" fill="#F2B705" stroke="#121814" stroke-width="4"
        transform="rotate(45 1379 229)" />
    </svg>
    <div class="wrap hero-grid">
      <div>
        <span class="hero-badge rise"><i></i> GPS OFFLINE &middot; PADANG <span class="coords">&middot; 0,95&deg;LS
            100,35&deg;BT</span></span>
        <h1 class="rise2" aria-label="Rekam rute. Tanpa sinyal pun tetap jalan.">
          <span class="hl hl-solid">Rekam rute.</span>
          <span class="hl hl-orange">Tanpa sinyal</span>
          <span class="hl hl-outline">Pun tetap</span>
          <span class="hl hl-yellow">Jalan.</span>
        </h1>
        <p class="hero-sub rise3">Dibuat di Padang untuk pesepeda Indonesia. KAYUAH merekam rute sepedamu dengan GPS dan
          peta offline — dari Pantai Padang sampai Tunggul Hitam. Data tersimpan aman di HP, statistik dan target kalori
          harianmu selalu terpantau.</p>
        <div class="hero-cta rise3">
          <a class="btn btn-orange" href="{{ route('apk.download') }}" download="kayuah.apk">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
              stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 3v12m0 0 4.5-4.5M12 15 7.5 10.5M4 20h16" />
            </svg>
            Unduh untuk Android{{ !empty($latestApkVersion) ? ' (' . $latestApkVersion . ')' : '' }}
          </a>
          <a class="btn btn-ghost" href="#fitur">Lihat Fitur</a>
        </div>
        <p class="hero-note">Gratis dipakai. Tanpa kartu kredit, tanpa wajib daftar untuk mulai merekam.</p>
        <div class="hero-stats" aria-label="Statistik contoh">
          <div class="hstat"><b><span class="count" data-to="128">0</span> rb</b><span>km rute terekam <span
                class="contoh">contoh</span></span></div>
          <div class="hstat"><b><span class="count" data-to="9400">0</span></b><span>pengguna aktif <span
                class="contoh">contoh</span></span></div>
          <div class="hstat"><b>4,8<span style="color:var(--yellow)">★</span></b><span>rating pengguna <span
                class="contoh">contoh</span></span></div>
        </div>
      </div>

      <div class="phone-zone rise2">
        <div class="stamp" aria-hidden="true">
          <span class="stamp-top">KAYUAH</span>
          <span class="stamp-sub">PADANG &middot; SUMBAR</span>
          <span class="stamp-route">GPS OFFLINE &#10003;</span>
        </div>
        <div class="phone" id="phone">
          <div class="screen">
            <div class="screens" id="screens">

              <!-- Layar 1: Beranda -->
              <div class="pscreen">
                <div class="p-status"><span>06:12</span><span>GPS ● &nbsp;▂▄▆</span></div>
                <div class="p-head">
                  <span class="wordmark">KA<em>Y</em>UA<em>H</em></span>
                  <span class="p-muted" style="font-weight:700">Padang, Sumbar</span>
                </div>
                <div class="p-body">
                  <div>
                    <h4 style="font-family:Anton;font-weight:400;font-size:1.15rem;margin:0">Selamat pagi, Bang</h4>
                    <p class="p-muted">Siap gowes hari ini? Peta Padang sudah terunduh.</p>
                  </div>
                  <div class="modes" id="modes">
                    <button class="mode on"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8">
                        <circle cx="5.5" cy="17" r="3.4" />
                        <circle cx="18.5" cy="17" r="3.4" />
                        <path d="M5.5 17 9 9h6l3.5 8M9 9 8 6H6.2" />
                      </svg>Sepeda</button>
                    <button class="mode"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round">
                        <circle cx="14" cy="4.5" r="2" />
                        <path d="m12 8-3 4 3 3v5M9 12l-3 2M12 15l3 2 1 4M12 8l3 2 3 1" />
                      </svg>Lari</button>
                    <button class="mode"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round">
                        <circle cx="13" cy="4.5" r="2" />
                        <path d="M13 8v5l-3 7M13 13l3 3 1 5M13 9l-3 3M13 9l3 2" />
                      </svg>Jalan</button>
                    <button class="mode"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="5" cy="17" r="3.2" />
                        <circle cx="19" cy="17" r="3.2" />
                        <path d="M5 17h5l2-6h4l3 6M8 7h3l1 4" />
                      </svg>Motor</button>
                    <button class="mode"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M4 16 5.5 9h13L20 16M4 16h16M4 16v3h2.5v-2h11v2H20v-3" />
                        <circle cx="7.5" cy="13.5" r=".6" fill="currentColor" />
                        <circle cx="16.5" cy="13.5" r=".6" fill="currentColor" />
                      </svg>Mobil</button>
                  </div>
                  <button class="big-start" id="startBtn">▶&nbsp; MULAI REKAM RUTE</button>
                  <div class="p-card">
                    <h4>Aktivitas terakhir</h4>
                    <div class="act">
                      <span class="act-ic" style="background:var(--orange)"><svg viewBox="0 0 24 24" fill="none"
                          stroke="currentColor" stroke-width="1.8">
                          <circle cx="5.5" cy="17" r="3.4" />
                          <circle cx="18.5" cy="17" r="3.4" />
                          <path d="M5.5 17 9 9h6l3.5 8" />
                        </svg></span>
                      <div><b>Gowes pagi Pantai Padang</b><span>Kemarin · 42 mnt · 512 kkal</span></div>
                      <div class="km">18,4<small>km</small></div>
                    </div>
                    <div class="act">
                      <span class="act-ic" style="background:var(--green)"><svg viewBox="0 0 24 24" fill="none"
                          stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                          <circle cx="14" cy="4.5" r="2" />
                          <path d="m12 8-3 4 3 3v5M9 12l-3 2" />
                        </svg></span>
                      <div><b>Lari sore GOR H. Agus Salim</b><span>Senin · 28 mnt · 340 kkal</span></div>
                      <div class="km">5,2<small>km</small></div>
                    </div>
                  </div>
                  <p class="p-muted" style="text-align:center">Data pada layar contoh</p>
                </div>
              </div>

              <!-- Layar 2: Rekam Rute -->
              <div class="pscreen">
                <div class="p-status"><span>06:24</span><span>GPS ● &nbsp;▂▄▆</span></div>
                <div class="map-box" aria-label="Peta contoh dengan rute oranye">
                  <svg viewBox="0 0 300 320" preserveAspectRatio="none" aria-hidden="true">
                    <rect width="300" height="320" fill="#F3EEDF" />
                    <path d="M0 210 Q70 190 96 240 T150 320 L0 320 Z" fill="#B9D9EE" />
                    <path d="M196 0h104v96q-52 8-74-30T196 0Z" fill="#CBE3C8" />
                    <g stroke="#FFFFFF" stroke-width="9" stroke-linecap="round">
                      <path d="M-10 70 H310" />
                      <path d="M60 -10 V330" />
                      <path d="M-10 160 H310" />
                      <path d="M170 -10 V330" />
                      <path d="M-10 262 H310" />
                    </g>
                    <g stroke="#E4DCC4" stroke-width="2">
                      <path d="M-10 70 H310" />
                      <path d="M60 -10 V330" />
                      <path d="M-10 160 H310" />
                      <path d="M170 -10 V330" />
                      <path d="M-10 262 H310" />
                    </g>
                    <path d="M28 288 C70 262 58 214 96 196 S150 158 146 118 S196 66 238 52" fill="none" stroke="#D94F1E"
                      stroke-width="6" stroke-linecap="round" class="route-line" />
                    <circle cx="28" cy="288" r="8" fill="#1E7A4C" stroke="#fff" stroke-width="3" />
                    <circle cx="238" cy="52" r="9" fill="#D94F1E" stroke="#fff" stroke-width="3" />
                    <g font-family="Barlow" font-size="11" font-weight="700" fill="#5A6660">
                      <text x="18" y="246">Pantai Padang</text>
                      <text x="182" y="150">Jl. Khatib Sulaiman</text>
                      <text x="196" y="40">Tunggul Hitam</text>
                    </g>
                  </svg>
                  <span class="rec-chip"><span class="rec-dot"></span> MEREKAM</span>
                  <span class="offline-chip">PETA OFFLINE</span>
                </div>
                <div class="rec-stats">
                  <div><b id="recKm">12,47</b><span>Kilometer</span></div>
                  <div><b id="recTime">38:12</b><span>Waktu</span></div>
                  <div><b id="recSpeed">19,6</b><span>km/jam</span></div>
                </div>
                <div class="rec-btns">
                  <button id="pauseBtn">❚❚ Jeda</button>
                  <button class="finish" id="finishBtn">Selesai</button>
                </div>
              </div>

              <!-- Layar 3: Statistik -->
              <div class="pscreen">
                <div class="p-status"><span>07:05</span><span>GPS ● &nbsp;▂▄▆</span></div>
                <div class="p-head">
                  <span class="wordmark" style="font-size:1rem">STATISTIK HARI INI</span>
                  <span class="p-muted" style="font-weight:700">Selasa</span>
                </div>
                <div class="p-body">
                  <div class="p-card">
                    <div class="rings-row" id="miniRings"></div>
                  </div>
                  <div class="p-card">
                    <h4>Kalori 7 hari terakhir</h4>
                    <div class="bars">
                      <div class="bar" style="height:100%"><i style="height:45%"></i></div>
                      <div class="bar" style="height:100%"><i style="height:70%"></i></div>
                      <div class="bar" style="height:100%"><i style="height:38%"></i></div>
                      <div class="bar" style="height:100%"><i style="height:82%"></i></div>
                      <div class="bar" style="height:100%"><i style="height:58%"></i></div>
                      <div class="bar" style="height:100%"><i style="height:92%"></i></div>
                      <div class="bar hot" style="height:100%"><i style="height:100%"></i></div>
                    </div>
                    <div class="bar-labels">
                      <span>Rb</span><span>Km</span><span>Jm</span><span>Sb</span><span>Mg</span><span>Sn</span><span>Sl</span>
                    </div>
                  </div>
                  <div class="p-card" style="display:flex;justify-content:space-between;text-align:center">
                    <div><b style="font-family:Anton;font-weight:400;font-size:1.15rem">86,3</b>
                      <div class="p-muted">km minggu ini</div>
                    </div>
                    <div><b style="font-family:Anton;font-weight:400;font-size:1.15rem">5</b>
                      <div class="p-muted">aktivitas</div>
                    </div>
                    <div><b style="font-family:Anton;font-weight:400;font-size:1.15rem">6j 12m</b>
                      <div class="p-muted">waktu aktif</div>
                    </div>
                  </div>
                  <p class="p-muted" style="text-align:center">Data pada layar contoh</p>
                </div>
              </div>

            </div>
          </div>
        </div>
        <div class="phone-tabs" role="tablist" aria-label="Pilih tampilan aplikasi">
          <button class="on" data-screen="0">Beranda</button>
          <button data-screen="1">Rekam Rute</button>
          <button data-screen="2">Statistik</button>
        </div>
        <p class="phone-hint">Ketuk tombol di atas atau geser layar HP untuk berganti tampilan.</p>
      </div>
    </div>

    <div class="marquee" aria-hidden="true">
      <div class="marquee-track">
        <div class="marquee-group"><span>Rekam Rute</span><i>&#9670;</i><span>Tanpa
            Sinyal</span><i>&#9670;</i><span>Tetap Jalan</span><i>&#9670;</i><span>Kayuah
            Padang</span><i>&#9670;</i><span>Rekam Rute</span><i>&#9670;</i><span>Tanpa
            Sinyal</span><i>&#9670;</i><span>Tetap Jalan</span><i>&#9670;</i><span>Kayuah Padang</span><i>&#9670;</i>
        </div>
        <div class="marquee-group"><span>Rekam Rute</span><i>&#9670;</i><span>Tanpa
            Sinyal</span><i>&#9670;</i><span>Tetap Jalan</span><i>&#9670;</i><span>Kayuah
            Padang</span><i>&#9670;</i><span>Rekam Rute</span><i>&#9670;</i><span>Tanpa
            Sinyal</span><i>&#9670;</i><span>Tetap Jalan</span><i>&#9670;</i><span>Kayuah Padang</span><i>&#9670;</i>
        </div>
      </div>
    </div>

    <!-- Strip keunggulan -->
    <div class="strip">
      <div class="wrap strip-in">
        <div class="strip-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
            <path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0" />
            <circle cx="12" cy="19.4" r="1.3" fill="currentColor" />
            <path d="m4 4 16 16" />
          </svg>
          <div><b>Offline penuh</b><span>Rekam rute tanpa kuota &amp; sinyal</span></div>
        </div>
        <div class="strip-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"
            stroke-linejoin="round">
            <rect x="3" y="8" width="15" height="9" />
            <path d="M21 11v3M6.5 11v3M10 11v3" />
          </svg>
          <div><b>GPS hemat baterai</b><span>Titik cerdas, layar mati tetap merekam</span></div>
        </div>
        <div class="strip-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round">
            <path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2ZM9 4v14M15 6v14" />
          </svg>
          <div><b>Peta Padang</b><span>Area lokal siap unduh lebih dulu</span></div>
        </div>
        <div class="strip-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round">
            <path d="M12 3 4 7v6c0 4.4 3.4 7 8 8 4.6-1 8-3.6 8-8V7l-8-4Z" />
            <path d="m9 12 2.2 2.2L15.5 10" stroke-linecap="round" />
          </svg>
          <div><b>Gratis dipakai</b><span>Fitur inti tanpa biaya tersembunyi</span></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ FITUR ============ -->
  <section class="section" id="fitur">
    <div class="wrap">
      <div class="sec-head reveal">
        <span class="tag">Fitur utama</span>
        <h2>Semua yang dibutuhkan pesepeda, tanpa ribet</h2>
        <p>Ketuk kartu fitur untuk melihat detailnya. KAYUAH dirancang tegas dan profesional — fokus ke data rutemu,
          bukan hiasan.</p>
      </div>
      <div class="feat-grid" id="featGrid"></div>
    </div>
  </section>

  <!-- ============ CARA KERJA ============ -->
  <section class="section alt" id="cara-kerja">
    <div class="wrap">
      <div class="sec-head reveal">
        <span class="tag">Cara kerja</span>
        <h2>Tiga langkah, langsung gowes</h2>
      </div>
      <div class="steps">
        <div class="step reveal">
          <div class="step-num">01</div>
          <h3>Unduh peta areamu</h3>
          <p>Sekali unduh saat ada Wi-Fi, peta Padang dan sekitarnya tersimpan di HP. Setelah itu kamu bebas dari kuota
            dan sinyal.</p>
        </div>
        <div class="step reveal">
          <div class="step-num">02</div>
          <h3>Rekam rute perjalanan</h3>
          <p>Pilih mode Sepeda, Lari, Jalan, Motor, atau Mobil, lalu tekan Mulai. GPS merekam di latar belakang,
            auto-pause bekerja saat kamu berhenti.</p>
        </div>
        <div class="step reveal">
          <div class="step-num">03</div>
          <h3>Lihat statistik &amp; bagikan</h3>
          <p>Cek jarak, kalori, dan target harianmu. Bagikan rute jadi gambar rapi ke teman-teman komunitasmu.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ PETA OFFLINE ============ -->
  <section class="section" id="peta-offline">
    <div class="wrap map-grid">
      @php
        $slides = isset($landingSlides) && $landingSlides->isNotEmpty()
          ? $landingSlides
          : collect([
              (object) [
                'image_path' => 'images/landing/offline-map.jpg',
                'title' => 'Pantai Padang — rute favorit pesepeda kota',
                'subtitle' => 'Jalur ini tetap terekam mulus walau sinyal hilang di tengah jalan.',
              ],
            ]);
      @endphp
      <div class="map-stack reveal" id="mapStack" aria-label="Galeri rute KAYUAH">
        @foreach ($slides as $idx => $slide)
          <figure class="map-photo map-slide" data-slide-idx="{{ $idx }}" style="margin:0">
            <img src="{{ asset(ltrim((string) $slide->image_path, '/')) }}" alt="{{ $slide->title }}">
            <figcaption><b>{{ $slide->title }}</b>{{ $slide->subtitle }}</figcaption>
          </figure>
        @endforeach
        @if ($slides->count() > 1)
          <span class="map-stack-badge" id="mapStackBadge">1 / {{ $slides->count() }} · Geser</span>
        @endif
      </div>
      <div class="reveal">
        <span class="tag">Peta offline</span>
        <h2 style="font-size:clamp(1.7rem,4vw,2.4rem);font-weight:400;margin:10px 0">Pilih area, unduh sekali, pakai
          selamanya</h2>
        <p style="color:var(--muted)">Peta disimpan langsung di HP, jadi rute tetap tampil dan terekam di daerah tanpa
          sinyal. Coba simulasi unduhannya di bawah ini.</p>
        <div class="area-list" id="areaList" role="radiogroup" aria-label="Pilih area peta contoh"></div>
        <button class="btn btn-green" id="dlBtn" style="width:100%">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
            stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3v12m0 0 4.5-4.5M12 15 7.5 10.5M4 20h16" />
          </svg>
          <span id="dlBtnText">Unduh Peta (Simulasi)</span>
        </button>
        <div class="progress-wrap" id="progressWrap">
          <div class="progress"><i id="progressBar"></i></div>
          <div class="progress-meta"><span id="progressText">0 MB dari 48 MB</span><span id="progressPct">0%</span>
          </div>
        </div>
        <p class="dl-status" id="dlStatus" role="status"></p>
      </div>
    </div>
  </section>

  <!-- ============ PERANGKAT KAYUAH ============ -->
  <section class="section device-sec" id="perangkat">
    <div class="wrap">
      <div class="sec-head reveal" style="max-width:760px">
        <span class="tag">Perangkat JEJAK by Kayuah</span>
        <h2>JEJAK by Kayuah di setang, <span class="dev-outline">tanpa ribet</span><span class="proto-badge">Perangkat Kayuah</span></h2>
        <p>Perangkat perekam rute <strong>JEJAK by Kayuah</strong> yang dipasang lurus di setang sepeda: casing oranye Kayuah, sisi
          bersih tanpa kabel warna-warni, layar besar menampilkan peta offline, dan data tersinkron ke
          aplikasi lewat Bluetooth. Geser perangkatnya untuk memutar, ketuk titik kuning untuk melihat isinya.</p>
      </div>

      <div class="device-grid">
        <!-- Panggung perangkat -->
        <div class="device-stage reveal" id="deviceStage"
          aria-label="Model aplikasi Android Kayuah yang bisa diputar dengan menggeser">
          <div class="stage-word" aria-hidden="true">KAYUAH</div>
          <div class="stage-stamp" aria-hidden="true"><b>APK ANDROID</b><span>GPS OFFLINE</span></div>
          <div class="handlebar" aria-hidden="true"></div>
          <div class="stem" aria-hidden="true"></div>
          <div class="bracket" aria-hidden="true">
            <div class="bracket-arm"></div>
            <div class="bracket-clamp"></div>
          </div>

          <div class="device-wrap">
            <div class="device-inner" id="deviceInner">
              <!-- Depan (JEJAK by Kayuah — persis APK) -->
              <div class="device-face device-front">
                <div class="jejak-bezel">
                  <span class="jejak-led" id="jejakLed" aria-hidden="true"></span>
                  <div class="jejak-screen" id="jejakScreen">
                    <!-- Layar status: TERPUTUS -> MENCARI... -> READY -->
                    <div class="jejak-state-view" id="jejakStateView">
                      <div class="jejak-ring" id="jejakRing">
                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" id="jejakIcon">
                          <path d="m7 7 10 10-5 5V2l5 5L7 17"/>
                          <line x1="4" y1="4" x2="20" y2="20" id="jejakSlash"/>
                        </svg>
                      </div>
                      <b id="jejakTitle">TERPUTUS</b>
                      <span id="jejakSub">BT Tidak Terhubung</span>
                    </div>

                    <!-- Layar peta saat terhubung -->
                    <div class="jejak-map-view" id="jejakMapView" aria-hidden="true">
                      <svg viewBox="0 0 300 380" preserveAspectRatio="none">
                        <rect width="300" height="380" fill="#103456" />
                        <path d="M220 0 Q180 140 230 380" fill="none" stroke="#1D5C99" stroke-width="18" />
                        <g stroke="#2E6EA6" stroke-width="3">
                          <line x1="0" y1="85" x2="300" y2="115" />
                          <line x1="0" y1="190" x2="300" y2="165" />
                          <line x1="0" y1="285" x2="300" y2="260" />
                          <line x1="85" y1="0" x2="115" y2="380" />
                          <line x1="190" y1="0" x2="210" y2="380" />
                        </g>
                        <path d="M135 370 L135 260 L170 230 L170 175 L125 145 L125 85 L160 45" fill="none" stroke="#00D2FF" stroke-width="7" stroke-linecap="round" stroke-linejoin="round" />
                        <circle cx="150" cy="185" r="16" fill="rgba(30,107,241,0.32)" />
                        <circle cx="150" cy="185" r="9" fill="#FFFFFF" />
                        <circle cx="150" cy="185" r="6" fill="#1E6BF1" />
                      </svg>
                      <span class="jejak-map-pill">GPS ● TERKUNCI</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Belakang (JEJAK by Kayuah — persis APK) -->
              <div class="device-face device-back">
                <div class="jejak-back-diamond" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="#D94F1E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="5.5" cy="17" r="3.4" />
                    <circle cx="18.5" cy="17" r="3.4" />
                    <path d="M5.5 17 9 9h6l3.5 8M9 9 8 6H6.2M15 9l-1.2-3H11M12.5 17 9 9" />
                  </svg>
                </div>
                <div class="back-name">KAYUAH</div>
                <div class="back-sub">JEJAK BY KAYUAH &middot; PADANG</div>
              </div>
            </div>
          </div>

          <!-- Titik penanda -->
          <button class="hotspot on" data-hot="layar" style="left:38%;top:40%"
            aria-label="Penjelasan layar peta offline">1</button>
          <button class="hotspot" data-hot="gps" style="left:66%;top:13%" aria-label="Penjelasan GPS NEO-M8N">2</button>
          <button class="hotspot hide" data-hot="microsd" style="left:34%;top:66%"
            aria-label="Penjelasan microSD penyimpan rute">3</button>
          <button class="hotspot hide" data-hot="bluetooth" style="left:67%;top:30%"
            aria-label="Penjelasan Bluetooth sync ke aplikasi">4</button>
          <button class="hotspot hide" data-hot="baterai" style="left:50%;top:52%"
            aria-label="Penjelasan baterai 18650">5</button>
          <button class="hotspot" data-hot="bracket" style="left:58%;top:82%"
            aria-label="Penjelasan bracket setang">6</button>

          <span class="stage-hint">&#8596; GESER UNTUK MEMUTAR</span>
          <div class="stage-controls" role="group" aria-label="Pilih sisi perangkat">
            <button id="devFrontBtn" class="on" type="button">Depan</button>
            <button id="devBackBtn" type="button">Belakang</button>
          </div>
        </div>

        <!-- Panel spesifikasi -->
        <div class="reveal">
          <div class="spec-panel">
            <span class="tag">Spesifikasi rencana</span>
            <h3>Isi perangkatnya</h3>
            <ul class="spec-list">
              <li><span>Perangkat</span><b>JEJAK by Kayuah</b></li>
              <li><span>Layar</span><b>3,5 inci portrait</b></li>
              <li><span>GPS</span><b>NEO-M8N</b></li>
              <li><span>Penyimpanan</span><b>microSD</b></li>
              <li><span>Koneksi</span><b>Bluetooth BLE</b></li>
              <li><span>Baterai</span><b>18650</b></li>
              <li><span>Dudukan</span><b>Bracket setang</b></li>
            </ul>

            <div class="hot-chips" id="hotChips" role="group" aria-label="Pilih bagian perangkat">
              <button data-hot="layar" class="on" type="button">Layar</button>
              <button data-hot="gps" type="button">GPS</button>
              <button data-hot="microsd" type="button">microSD</button>
              <button data-hot="bluetooth" type="button">Bluetooth</button>
              <button data-hot="baterai" type="button">Baterai</button>
              <button data-hot="bracket" type="button">Bracket</button>
            </div>

            <div class="hot-detail" role="status">
              <h4 id="hotTitle">Layar peta offline</h4>
              <p id="hotDesc">Layar portrait 3,5 inci menampilkan peta offline area Padang dengan rute oranye, panah
                arah, dan petunjuk belokan seperti &ldquo;Kemudian, belok ke Gg. Mangga&rdquo;. Jarak, kecepatan, dan
                waktu tampil besar di bawahnya — terbaca sekilas sambil gowes.</p>
            </div>

            <div class="connect-box">
              <div class="connect-status"><span class="connect-led" aria-hidden="true"></span><span
                  id="connectStatus">Perangkat belum terhubung (simulasi)</span></div>
              <div class="connect-info" id="connectInfo">
                <div><b>87%</b><span>Baterai · contoh</span></div>
                <div><b>14</b><span>Satelit GPS · contoh</span></div>
                <div><b>3 rute</b><span>Siap sync · contoh</span></div>
              </div>
              <button class="btn btn-orange" id="connectBtn" type="button">Hubungkan (Simulasi)</button>
            </div>
          </div>
          <p class="device-note">Desain dan spesifikasi di atas adalah rencana prototipe untuk pengembangan KAYUAH —
            belum produk jadi dan belum dijual. Angka baterai, satelit, dan rute pada simulasi adalah contoh.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ STATISTIK & TARGET ============ -->
  <section class="section alt" id="statistik">
    <div class="wrap cal-grid">
      <!-- Kartu Kesehatan, sama seperti di aplikasi Kayuah -->
      <div class="health-card reveal" role="group" aria-label="Kartu Kesehatan contoh dari aplikasi Kayuah">
        <div class="hc-head">
          <h3>Kesehatan</h3>
          <span class="hc-chip">Contoh</span>
          <button class="hc-plus" id="hcPlusBtn" type="button" aria-label="Mulai Rekam Rute">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
              <circle cx="12" cy="12" r="9.2" />
              <path d="M12 8v8M8 12h8" />
            </svg>
          </button>
        </div>
        <div class="hc-rings">
          <svg viewBox="0 0 320 282" aria-hidden="true">
            <g transform="rotate(-41 160 141)" fill="none" stroke-linecap="round">
              <!-- trek pastel bergaris -->
              <path d="M160 68 H197.5 A73 73 0 0 1 197.5 214 H122.5 A73 73 0 0 1 122.5 68 Z" stroke="#FF4D2D"
                stroke-opacity=".10" stroke-width="21" />
              <path d="M160 68 H197.5 A73 73 0 0 1 197.5 214 H122.5 A73 73 0 0 1 122.5 68 Z" stroke="#FF4D2D"
                stroke-opacity=".20" stroke-width="21" stroke-dasharray="5.5 1.8" />
              <path d="M160 96 H197.5 A45 45 0 0 1 197.5 186 H122.5 A45 45 0 0 1 122.5 96 Z" stroke="#8CE02C"
                stroke-opacity=".12" stroke-width="21" />
              <path d="M160 96 H197.5 A45 45 0 0 1 197.5 186 H122.5 A45 45 0 0 1 122.5 96 Z" stroke="#8CE02C"
                stroke-opacity=".22" stroke-width="21" stroke-dasharray="5.5 1.8" />
              <path d="M160 124 H197.5 A17 17 0 0 1 197.5 158 H122.5 A17 17 0 0 1 122.5 124 Z" stroke="#25B5F5"
                stroke-opacity=".12" stroke-width="21" />
              <path d="M160 124 H197.5 A17 17 0 0 1 197.5 158 H122.5 A17 17 0 0 1 122.5 124 Z" stroke="#25B5F5"
                stroke-opacity=".22" stroke-width="21" stroke-dasharray="5.5 1.8" />
              <!-- progres -->
              <path class="stadium-prog" id="calRing" pathLength="100" stroke-dasharray="100" stroke-dashoffset="31.3"
                d="M160 68 H197.5 A73 73 0 0 1 197.5 214 H122.5 A73 73 0 0 1 122.5 68 Z" stroke="#FF4D2D"
                stroke-width="21" />
              <path class="stadium-prog" id="stepRing" pathLength="100" stroke-dasharray="100" stroke-dashoffset="28.4"
                d="M160 96 H197.5 A45 45 0 0 1 197.5 186 H122.5 A45 45 0 0 1 122.5 96 Z" stroke="#8CE02C"
                stroke-width="21" />
              <path class="stadium-prog" id="timeRing" pathLength="100" stroke-dasharray="100" stroke-dashoffset="46.7"
                d="M160 124 H197.5 A17 17 0 0 1 197.5 158 H122.5 A17 17 0 0 1 122.5 124 Z" stroke="#25B5F5"
                stroke-width="21" />
              <!-- lencana kapsul ikon di tengah atas tiap lintasan -->
              <g>
                <rect x="145" y="57.5" width="30" height="21" rx="10.5" fill="#FF4D2D" stroke="none" />
                <g transform="translate(160 68) rotate(41) scale(.62) translate(-12 -12)" fill="#fff" stroke="none">
                  <path
                    d="M13.5.67s.74 2.65.74 4.8c0 2.06-1.35 3.73-3.41 3.73-2.07 0-3.63-1.67-3.63-3.73l.03-.36C5.21 7.51 4 10.62 4 14c0 4.42 3.58 8 8 8s8-3.58 8-8C20 8.61 17.41 3.8 13.5.67zM11.71 19c-1.78 0-3.22-1.4-3.22-3.14 0-1.62 1.05-2.76 2.81-3.12 1.77-.36 3.6-1.21 4.62-2.58.39 1.29.59 2.65.59 4.04 0 2.65-2.15 4.8-4.8 4.8z" />
                </g>
              </g>
              <g>
                <rect x="145" y="85.5" width="30" height="21" rx="10.5" fill="#8CE02C" stroke="none" />
                <g transform="translate(160 96) rotate(41)" stroke="#fff" stroke-width="2.1" stroke-linecap="round"
                  stroke-linejoin="round">
                  <circle cx="3.4" cy="-5.6" r="1.9" fill="#fff" stroke="none" />
                  <path
                    d="M1.8 -2.6 -1.4 1.2 1.6 3.4 1.8 7M-1.4 1.2 -4.6 3M1.6 3.4 4.6 4.8 5.4 7.4M1.8 -2.6 4.8 -1.2 7.2 -1.8" />
                </g>
              </g>
              <g>
                <rect x="145" y="113.5" width="30" height="21" rx="10.5" fill="#25B5F5" stroke="none" />
                <g transform="translate(160 124) rotate(41)">
                  <circle r="6.4" fill="#fff" stroke="none" />
                  <path d="M0 -3.6 V0 L2.8 1.8" stroke="#25B5F5" stroke-width="1.9" stroke-linecap="round" />
                </g>
              </g>
            </g>
          </svg>
          <div class="snack-badge" title="Camilan yang terbakar (kalori ÷ 150)">
            <svg viewBox="0 0 24 24" fill="none" stroke="#C88743" stroke-width="1.7">
              <circle cx="12" cy="12" r="8.6" />
              <circle cx="9" cy="9.4" r="1.15" fill="#C88743" stroke="none" />
              <circle cx="14.6" cy="8.2" r="1.15" fill="#C88743" stroke="none" />
              <circle cx="15.4" cy="14.2" r="1.15" fill="#C88743" stroke="none" />
              <circle cx="9.6" cy="15" r="1.15" fill="#C88743" stroke="none" />
              <circle cx="12.2" cy="12" r="1.15" fill="#C88743" stroke="none" />
            </svg>
            <b id="snackCount">x2</b>
          </div>
        </div>
        <div class="hc-panel">
          <div class="hc-cols">
            <div class="hc-col">
              <div class="hc-col-head">
                <svg viewBox="0 0 24 24" fill="#FF4D2D">
                  <path
                    d="M13.5.67s.74 2.65.74 4.8c0 2.06-1.35 3.73-3.41 3.73-2.07 0-3.63-1.67-3.63-3.73l.03-.36C5.21 7.51 4 10.62 4 14c0 4.42 3.58 8 8 8s8-3.58 8-8C20 8.61 17.41 3.8 13.5.67zM11.71 19c-1.78 0-3.22-1.4-3.22-3.14 0-1.62 1.05-2.76 2.81-3.12 1.77-.36 3.6-1.21 4.62-2.58.39 1.29.59 2.65.59 4.04 0 2.65-2.15 4.8-4.8 4.8z" />
                </svg>
                Kalori<span class="chev">›</span>
              </div>
              <div class="hc-value" id="calNum">412</div>
              <div class="hc-target">/600 kcal</div>
            </div>
            <div class="hc-col">
              <div class="hc-col-head">
                <svg viewBox="0 0 24 24" fill="none" stroke="#8CE02C" stroke-width="2.1" stroke-linecap="round"
                  stroke-linejoin="round">
                  <circle cx="15.4" cy="4.4" r="2" fill="#8CE02C" stroke="none" />
                  <path d="m13.8 7.4-3.2 3.8 3 2.2.2 3.6M10.6 11.2 7.4 13M13.6 13.4l3 1.4.8 2.6M13.8 7.4l3 1.4 2.4.6" />
                </svg>
                Langkah<span class="chev">›</span>
              </div>
              <div class="hc-value" id="stepNum">7.156</div>
              <div class="hc-target">/10.000 langkah</div>
            </div>
            <div class="hc-col">
              <div class="hc-col-head">
                <svg viewBox="0 0 24 24">
                  <circle cx="12" cy="12" r="9" fill="#25B5F5" />
                  <path d="M12 7v5.2l3.6 2.3" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" />
                </svg>
                Waktu...<span class="chev">›</span>
              </div>
              <div class="hc-value" id="timeNum">64</div>
              <div class="hc-target">/120 mnt</div>
            </div>
          </div>
          <button class="hc-jeda" id="jedaBtn" type="button">
            <svg viewBox="0 0 24 24" fill="none" stroke="#1EC7D8" stroke-width="2" stroke-linecap="round">
              <circle cx="12" cy="4.6" r="2.1" fill="#1EC7D8" stroke="none" />
              <path d="M4 9.2c2.7.8 5.3 1.2 8 1.2s5.3-.4 8-1.2M12 10.4v4.1l-2.6 6M12 14.5l2.6 6" />
            </svg>
            <span id="jedaLabel">Jeda aktif (1 jam)</span>
            <span class="chev">›</span>
          </button>
        </div>
        <div class="day-rings" id="dayRings" aria-label="Cincin tujuh hari, Senin sampai Minggu, contoh"></div>
      </div>
      <div class="reveal">
        <span class="tag">Statistik &amp; target</span>
        <h2 style="margin:10px 0">Kartu Kesehatan, sama seperti di aplikasi</h2>
        <p style="color:var(--muted)">Ini desain kartu Kesehatan dari Beranda KAYUAH: tiga cincin stadium miring —
          kalori merah-oranye, langkah hijau lime, waktu aktif biru langit — plus lencana kukis camilan yang terbakar
          dan cincin tujuh hari. Saat target kalori harian tercapai, animasi pencapaian ekstrem mengambil alih layar.
          Coba sendiri: geser slider sampai 600 kcal.</p>
        <div style="margin-top:26px">
          <label for="calSlider" style="font-weight:700">Kalori hari ini: <span id="calSliderVal"
              style="color:var(--orange)">412 kcal</span> <span id="calPct" style="color:var(--muted);font-weight:600">·
              69% target</span></label>
          <input type="range" id="calSlider" min="0" max="800" step="4" value="412" aria-describedby="calPct">
          <div class="slider-labels"><span>0 kcal</span><span>Target 600 kcal</span><span>800 kcal</span></div>
        </div>
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:18px">
          <button class="btn btn-orange" id="reachBtn">Capai target hari ini</button>
          <button class="btn btn-outline" id="resetCalBtn">Atur ulang</button>
        </div>
        <div class="target-banner" id="targetBanner" role="status">
          <span class="diamond"><svg viewBox="0 0 24 24" fill="none" stroke="#17201C" stroke-width="3"
              stroke-linecap="round" stroke-linejoin="round">
              <path d="m4.5 12.5 5 5 10-11" />
            </svg></span>
          <span>TARGET TERCAPAI! 600 kcal tembus hari ini. Besok gas lagi, Bang — cincinnya menunggu ditutup.</span>
        </div>
        <p style="color:var(--muted);font-size:.9rem;margin-top:14px">Angka pada kartu ini contoh untuk mencoba
          interaksinya; langkah dan waktu aktif ikut bergerak mengikuti slider.</p>
      </div>
    </div>
  </section>

  <!-- ============ TESTIMONI ============ -->
  <section class="section" id="testimoni">
    <div class="wrap">
      <div class="sec-head reveal">
        <span class="tag">Kata pesepeda</span>
        <h2>Ulasan pengguna KAYUAH</h2>
        <p>Penilaian dan masukan langsung dari pengguna aplikasi KAYUAH.</p>
      </div>
      <div class="testi-grid" id="testiGrid">
        @if (isset($appFeedbacks) && $appFeedbacks->isNotEmpty())
          @php
            $avatarColors = ['var(--orange)', 'var(--green)', 'var(--blue)'];
          @endphp
          @foreach ($appFeedbacks as $i => $fb)
            @php
              $parts = preg_split('/\s+/', trim((string) $fb->name));
              $initials = strtoupper(mb_substr($parts[0] ?? 'K', 0, 1).(isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
              $stars = str_repeat('★', (int) $fb->rating).str_repeat('☆', max(0, 5 - (int) $fb->rating));
            @endphp
            <article class="testi reveal">
              <div class="stars" aria-label="Bintang {{ $fb->rating }} dari 5">{{ $stars }}</div>
              <p>“{{ $fb->message }}”</p>
              <div class="testi-who"><span class="avatar" style="background:{{ $avatarColors[$i % 3] }}">{{ $initials }}</span>
                <div><b>{{ $fb->name }}</b><span>{{ $fb->city ?: 'Pengguna KAYUAH' }}</span></div>
              </div>
            </article>
          @endforeach
        @else
          <article class="testi reveal" data-example-testi="1">
            <div class="stars" aria-label="Bintang 5 dari 5">★★★★★</div>
            <p>“Rute ke Pantai Air Manis sinyalnya putus-putus, tapi rekaman KAYUAH tetap utuh dari awal sampai pulang.
              Peta offline-nya penyelamat.”</p>
            <div class="testi-who"><span class="avatar" style="background:var(--orange)">RA</span>
              <div><b>Rian A.</b><span>Pesepeda harian, Padang <span class="contoh">contoh</span></span></div>
            </div>
          </article>
          <article class="testi reveal" data-example-testi="1">
            <div class="stars" aria-label="Bintang 5 dari 5">★★★★★</div>
            <p>“Cincin kalorinya bikin saya konsisten. Sekali target 600 kkal tercapai dan animasinya meledak, besoknya
              pengin mengulang lagi.”</p>
            <div class="testi-who"><span class="avatar" style="background:var(--green)">SM</span>
              <div><b>Sari M.</b><span>Pelari pagi, Lubuk Begalung <span class="contoh">contoh</span></span></div>
            </div>
          </article>
          <article class="testi reveal" data-example-testi="1">
            <div class="stars" aria-label="Bintang 4 dari 5">★★★★☆</div>
            <p>“Auto-pause-nya akurat, berhenti di warung kopi tidak mengotori data kecepatan. Bagikan rutenya juga rapi
              buat grup komunitas.”</p>
            <div class="testi-who"><span class="avatar" style="background:var(--blue)">DP</span>
              <div><b>Dedi P.</b><span>Komunitas gowes Sumbar <span class="contoh">contoh</span></span></div>
            </div>
          </article>
        @endif
      </div>

      <div class="reveal" style="margin-top:36px;background:var(--card);border:2px solid var(--ink);box-shadow:10px 10px 0 var(--orange);padding:26px 24px">
        <span class="tag">Rating &amp; Masukan APK</span>
        <h3 style="font-size:1.55rem;margin:8px 0 6px">Beri rating &amp; pesan untuk KAYUAH</h3>
        <p style="color:var(--muted);margin-bottom:18px">Sudah mencoba APK KAYUAH? Kirim rating dan saranmu agar aplikasi terus berkembang.</p>
        <form id="apkFeedbackForm" style="display:grid;gap:14px">
          @csrf
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <span style="font-weight:700;font-size:.95rem">Rating:</span>
            <div id="fbStars" role="radiogroup" aria-label="Pilih rating 1 sampai 5 bintang" style="display:inline-flex;gap:6px">
              @for ($s = 1; $s <= 5; $s++)
                <button type="button" data-star="{{ $s }}" aria-label="{{ $s }} bintang" style="background:transparent;border:0;padding:2px 4px;font-size:1.65rem;line-height:1;color:#D94F1E;cursor:pointer;transition:color .15s,transform .12s">★</button>
              @endfor
            </div>
            <input type="hidden" name="rating" id="fbRating" value="5">
            <span id="fbRatingText" style="font-size:.92rem;color:var(--muted);font-weight:700">5 / 5 Rating</span>
          </div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
            <input type="text" name="name" id="fbName" placeholder="Nama kamu" required style="width:100%;padding:12px 14px;border:2px solid var(--line);border-radius:4px;background:var(--bg);color:var(--ink);font:inherit">
            <input type="text" name="city" id="fbCity" placeholder="Kota / Komunitas (opsional)" style="width:100%;padding:12px 14px;border:2px solid var(--line);border-radius:4px;background:var(--bg);color:var(--ink);font:inherit">
          </div>
          <textarea name="message" id="fbMessage" rows="3" placeholder="Tulis pesan, kesan, atau saran untuk APK KAYUAH…" required style="width:100%;padding:12px 14px;border:2px solid var(--line);border-radius:4px;background:var(--bg);color:var(--ink);font:inherit;resize:vertical"></textarea>
          <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
            <button type="submit" class="btn btn-orange" id="fbSubmit">Kirim Rating &amp; Pesan</button>
            <span id="fbStatus" style="font-size:.92rem;font-weight:600"></span>
          </div>
        </form>
      </div>
    </div>
  </section>

  <!-- ============ HARGA ============ -->
  <section class="section alt" id="harga">
    <div class="wrap">
      <div class="sec-head reveal" style="margin-left:auto;margin-right:auto;text-align:center">
        <span class="tag" style="justify-content:center">Harga</span>
        <h2>Mulai gratis, naik kelas kapan saja <span class="contoh">contoh</span></h2>
        <p>Harga di bawah ini contoh untuk preview tampilan.</p>
      </div>
      <div class="price-grid">
        <article class="price hot reveal">
          <span class="flag">Semua Fitur</span>
          <h3>Gratis</h3>
          <div class="amount">Rp0<small> / selamanya</small></div>
          <p style="color:var(--muted)">Semua fitur lengkap KAYUAH langsung bisa dipakai gratis.</p>
          <ul>
            <li>Rekam rute GPS offline tanpa batas</li>
            <li>Peta offline area Padang &amp; sekitarnya</li>
            <li>Mode Sepeda, Lari, Jalan, Motor, Mobil</li>
            <li>Statistik, elevasi &amp; target kalori harian</li>
            <li>Riwayat aktivitas &amp; analisis rute</li>
            <li>Sinkronisasi perangkat JEJAK by Kayuah</li>
            <li>Dashboard web &amp; ekspor data CSV</li>
            <li>Template bagikan rute eksklusif</li>
          </ul>
          <a class="btn btn-orange" href="{{ route('apk.download') }}" download="kayuah.apk">Mulai Gratis</a>
        </article>
        <article class="price reveal" style="background:#F1F2F0;border-color:#CFD4CE;opacity:.68;filter:grayscale(1);box-shadow:none">
          <span class="flag" style="background:#5A6660;color:#fff">Coming Soon</span>
          <h3>Premium</h3>
          <div class="amount" style="color:#5A6660">Coming Soon</div>
          <p style="color:var(--muted)">Paket berbayar sedang dalam tahap pengembangan dan akan segera hadir.</p>
          <ul>
            <li>Semua fitur Gratis</li>
            <li>Fitur lanjutan sedang disiapkan</li>
            <li>Segera hadir di pembaruan berikutnya</li>
          </ul>
          <button class="btn" type="button" disabled style="background:#9AA39D;color:#fff;border-color:#9AA39D;cursor:not-allowed;box-shadow:none">Coming Soon</button>
        </article>
      </div>
    </div>
  </section>

  <!-- ============ FAQ ============ -->
  <section class="section" id="faq">
    <div class="wrap">
      <div class="sec-head reveal" style="margin-left:auto;margin-right:auto;text-align:center">
        <span class="tag" style="justify-content:center">FAQ</span>
        <h2>Pertanyaan yang sering ditanyakan</h2>
      </div>
      <div class="faq" id="faqList"></div>
    </div>
  </section>

  <!-- ============ CTA ============ -->
  <section class="cta">
    <div class="wrap cta-in reveal">
      <h2>Rute berikutnya <span class="cta-outline">menunggumu</span> di jalan</h2>
      <p>Unduh KAYUAH, unduh peta Padang sekali, lalu gowes sejauh yang kamu mau — sinyal boleh hilang, rekamanmu tidak.
      </p>
      <a class="btn btn-orange" href="{{ route('apk.download') }}" download="kayuah.apk" style="font-size:1.08rem;padding:16px 34px">Unduh untuk
        Android{{ !empty($latestApkVersion) ? ' (' . $latestApkVersion . ')' : '' }}</a>
      <p style="margin-top:16px;font-size:.92rem;color:#B9C4BA">Gratis · {{ !empty($latestApkVersion) ? 'Versi ' . $latestApkVersion . ' · ' : '' }}Android 8.0 ke atas · {{ !empty($latestApkSizeMb) ? $latestApkSizeMb . ' MB' : '± 55 MB' }}</p>
    </div>
  </section>

  <!-- ============ FOOTER ============ -->
  <footer>
    <div class="wrap">
      <div class="foot-grid">
        <div>
          <a class="logo" href="#atas" style="color:#fff">
            <span class="logo-diamond"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.9"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="5.5" cy="17" r="3.4" />
                <circle cx="18.5" cy="17" r="3.4" />
                <path d="M5.5 17 9 9h6l3.5 8M9 9 8 6H6.2M15 9l-1.2-3H11M12.5 17 9 9" />
              </svg></span>
            <span class="wordmark">KA<em>Y</em>UA<em>H</em></span>
          </a>
          <p style="margin-top:16px;max-width:320px">Aplikasi rekam rute sepeda dari Padang. GPS offline, peta offline,
            dan statistik yang membuatmu terus bergerak.</p>
        </div>
        <div>
          <h4>Produk</h4>
          <ul>
            <li><a href="#fitur">Fitur</a></li>
            <li><a href="#peta-offline">Peta Offline</a></li>
            <li><a href="#statistik">Statistik &amp; Target</a></li>
            <li><a href="#harga">Harga</a></li>
          </ul>
        </div>
        <div>
          <h4>Bantuan</h4>
          <ul>
            <li><a href="#cara-kerja">Cara Kerja</a></li>
            <li><a href="#faq">FAQ</a></li>
            <li><a href="#testimoni">Testimoni</a></li>
          </ul>
        </div>
        <div>
          <h4>Perusahaan</h4>
          <ul>
            <li><a href="#atas">Tentang KAYUAH</a></li>
            <li><a href="#perangkat">JEJAK by Kayuah</a></li>
            <li><a href="#fitur">Dashboard Admin</a></li>
          </ul>
        </div>
      </div>
      <div class="foot-bottom">
        <span>© 2026 KAYUAH · Padang, Sumatera Barat</span>
        <span>Preview UI/UX — halaman contoh, belum terhubung ke layanan unduhan atau akun asli.</span>
      </div>
    </div>
  </footer>

  <!-- ============ ANIMASI PENCAPAIAN TARGET ============ -->
  <div class="achieve" id="achieve" role="dialog" aria-modal="true" aria-labelledby="achieveTitle" aria-hidden="true">
    <div class="achieve-rays" aria-hidden="true"></div>
    <canvas id="achieveCanvas" aria-hidden="true"></canvas>
    <div class="achieve-in">
      <div class="badge-zone">
        <div class="fire-ring" aria-hidden="true"></div>
        <svg class="trophy" viewBox="0 0 100 100" aria-hidden="true">
          <path d="M28 12h44v10c0 16-9 27-22 27S28 38 28 22V12Z" fill="#F2B705" stroke="#050806" stroke-width="4" />
          <path d="M28 18H14c0 14 7 22 17 24M72 18h14c0 14-7 22-17 24" fill="none" stroke="#F2B705" stroke-width="7" />
          <path d="M50 49v13M36 84h28M42 62h16l3 22H39l3-22Z" fill="#D99A06" stroke="#050806" stroke-width="4"
            stroke-linejoin="round" />
          <path d="m50 20 3.4 7 7.6 1-5.5 5.3 1.3 7.5L50 37.2l-6.8 3.6 1.3-7.5L39 28l7.6-1L50 20Z" fill="#FFF3C4" />
        </svg>
        <svg class="medal medal-a" viewBox="0 0 80 100" aria-hidden="true">
          <path d="M28 4 40 34 52 4h16L50 48H30L12 4h16Z" fill="#1668B4" stroke="#050806" stroke-width="4"
            stroke-linejoin="round" />
          <path d="M34 4l6 16 6-16h8L44 34h-8L26 4h8Z" fill="#D94F1E" />
          <circle cx="40" cy="66" r="27" fill="#F2B705" stroke="#050806" stroke-width="4" />
          <circle cx="40" cy="66" r="19" fill="none" stroke="#B57E04" stroke-width="3" stroke-dasharray="4 4" />
          <path d="m40 53 4 8.2 9 1.3-6.5 6.3 1.5 9-8-4.2-8 4.2 1.5-9L27 62.5l9-1.3L40 53Z" fill="#FFF3C4" />
        </svg>
        <svg class="medal medal-b" viewBox="0 0 80 100" aria-hidden="true">
          <path d="M28 4 40 34 52 4h16L50 48H30L12 4h16Z" fill="#1E7A4C" stroke="#050806" stroke-width="4"
            stroke-linejoin="round" />
          <path d="M34 4l6 16 6-16h8L44 34h-8L26 4h8Z" fill="#F2B705" />
          <circle cx="40" cy="66" r="27" fill="#E8ECE8" stroke="#050806" stroke-width="4" />
          <circle cx="40" cy="66" r="19" fill="none" stroke="#9AA7A0" stroke-width="3" stroke-dasharray="4 4" />
          <path d="m40 53 4 8.2 9 1.3-6.5 6.3 1.5 9-8-4.2-8 4.2 1.5-9L27 62.5l9-1.3L40 53Z" fill="#fff" />
        </svg>
        <div class="achieve-badge" aria-hidden="true">
          <div class="achieve-badge-in">
            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round"
              stroke-linejoin="round">
              <circle cx="5.5" cy="17" r="3.4" />
              <circle cx="18.5" cy="17" r="3.4" />
              <path d="M5.5 17 9 9h6l3.5 8M9 9 8 6H6.2M15 9l-1.2-3H11M12.5 17 9 9" />
            </svg>
            <b>KA<em>Y</em>UA<em>H</em></b>
            <span>PADANG</span>
          </div>
        </div>
      </div>
      <h2 class="achieve-title" id="achieveTitle" aria-label="Target tercapai!">TARGET TERCAPAI!</h2>
      <div class="achieve-count"><span id="achieveCount">0</span> <small>kcal</small></div>
      <p class="achieve-sub">Target kalori harianmu tembus. Cincin merah-oranye tertutup penuh — gas terus, Bang!</p>
      <button class="btn btn-orange mantap" id="mantapBtn" type="button">Mantap!</button>
    </div>
  </div>

  <!-- ============ MODAL & TOAST ============ -->
  <div class="modal-back" id="modalBack" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal">
      <button class="modal-x" id="modalX" aria-label="Tutup">✕</button>
      <div id="modalBody"></div>
    </div>
  </div>
  <div class="toast" id="toast" role="status"></div>

<script src="{{ asset('js/welcome.js') }}?v={{ @filemtime(public_path('js/welcome.js')) ?: 2 }}"></script>
</body>
</html>
