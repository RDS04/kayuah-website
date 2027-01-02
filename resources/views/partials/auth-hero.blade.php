<section class="auth-hero">
    <div class="auth-hero-bg" aria-hidden="true">
        <svg viewBox="0 0 600 600" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M-40 460 C 90 360, 180 490, 310 340 S 470 190, 640 120" stroke="rgba(217,79,30,0.38)" stroke-width="3.5" stroke-dasharray="10 8" stroke-linecap="round"/>
            <path d="M-20 530 C 120 430, 220 540, 360 400 S 520 260, 650 200" stroke="rgba(255,255,255,0.08)" stroke-width="2" stroke-linecap="round"/>
            <circle cx="310" cy="340" r="7" fill="#D94F1E"/>
            <circle cx="310" cy="340" r="16" stroke="rgba(217,79,30,0.35)" stroke-width="2"/>
        </svg>
    </div>

    <div class="auth-hero-inner">
        <div class="auth-hero-top">
            @include('partials.logo')
            <span class="auth-hero-pill">{{ $badge ?? 'REKAM RUTE • OFFLINE-FIRST' }}</span>
        </div>

        <h1>{{ $headline ?? 'Rekam setiap kayuhan, lari, dan perjalananmu.' }}</h1>
        <p class="auth-hero-sub">{{ $subtitle ?? 'Pantau jarak, elevasi, kecepatan, dan peta rute secara menyeluruh di aplikasi HP maupun web KAYUAH.' }}</p>

        <div class="hero-stats">
            <div class="hero-stat-card">
                <b>5 Mode</b>
                <span>Sepeda, Lari, Jalan, Motor &amp; Mobil</span>
            </div>
            <div class="hero-stat-card">
                <b>Peta Offline</b>
                <span>Tetap merekam rute meski tanpa sinyal</span>
            </div>
            <div class="hero-stat-card">
                <b>Statistik</b>
                <span>Jarak, elevasi, kalori &amp; riwayat rute</span>
            </div>
        </div>
    </div>
</section>
