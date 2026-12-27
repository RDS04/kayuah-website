/*
 * Dashboard Admin KAYUAH — semua data diambil dari API Laravel yang sama
 * dengan aplikasi HP: GET /api/admin/summary, /api/admin/activities,
 * /api/admin/users, /api/admin/activities/{id} (token Sanctum sesi login).
 */
(function () {
  var API = window.KAYUAH.apiBase;
  var TOKEN = window.KAYUAH.apiToken;
  var state = { range: 'all', mode: '', search: '', sort: 'latest', page: 1, metric: 'activities', summary: null };
  var map = null, mapLayer = null;

  function $(id) { return document.getElementById(id); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function num(n) { return Number(n || 0).toLocaleString('id-ID'); }
  function km(n) { return Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 }); }
  function duration(sec) {
    sec = Number(sec || 0);
    var h = Math.floor(sec / 3600), m = Math.round((sec % 3600) / 60);
    return h > 0 ? h + 'j ' + m + 'm' : m + 'm';
  }
  function dateTime(iso) {
    return new Date(iso).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  }
  function query(extra) {
    var p = new URLSearchParams();
    if (state.range !== 'all') p.set('range', state.range);
    if (state.mode) p.set('mode', state.mode);
    if (state.search) p.set('search', state.search);
    Object.keys(extra || {}).forEach(function (k) { p.set(k, extra[k]); });
    var s = p.toString();
    return s ? '?' + s : '';
  }
  function api(path) {
    return fetch(API + path, {
      headers: { 'Authorization': 'Bearer ' + TOKEN, 'Accept': 'application/json' }
    }).then(function (r) {
      if (!r.ok) throw new Error('API ' + r.status);
      return r.json();
    });
  }

  /* ---------- Navigasi & Drawer Sidebar Responsif ---------- */
  var shell = $('app-shell');
  var sidebar = $('sidebar-drawer');
  var backdrop = $('sidebar-backdrop');
  var openBtn = $('sidebar-open');
  var closeBtn = $('sidebar-close');
  var collapseBtn = $('sidebar-collapse');
  var mainEl = $('main-content');
  var mobileMq = window.matchMedia('(max-width: 820px)');

  if (localStorage.getItem('kayuah_sidebar_collapsed') === '1' && !mobileMq.matches) {
    shell.classList.add('is-collapsed');
    collapseBtn.setAttribute('aria-pressed', 'true');
  }

  collapseBtn.addEventListener('click', function () {
    var collapsed = shell.classList.toggle('is-collapsed');
    collapseBtn.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
    localStorage.setItem('kayuah_sidebar_collapsed', collapsed ? '1' : '0');
  });

  function openMobileDrawer() {
    if (!mobileMq.matches) return;
    sidebar.classList.add('open');
    backdrop.classList.add('open');
    sidebar.setAttribute('role', 'dialog');
    sidebar.setAttribute('aria-modal', 'true');
    openBtn.setAttribute('aria-expanded', 'true');
    mainEl.inert = true;
    closeBtn.focus();
  }

  function closeMobileDrawer(restoreFocus) {
    if (!sidebar.classList.contains('open')) return;
    sidebar.classList.remove('open');
    backdrop.classList.remove('open');
    sidebar.removeAttribute('role');
    sidebar.removeAttribute('aria-modal');
    openBtn.setAttribute('aria-expanded', 'false');
    mainEl.inert = false;
    if (restoreFocus) openBtn.focus();
  }

  function syncViewportMode() {
    if (!mobileMq.matches) {
      closeMobileDrawer(false);
    }
  }
  if (mobileMq.addEventListener) mobileMq.addEventListener('change', syncViewportMode);
  else mobileMq.addListener(syncViewportMode);

  openBtn.addEventListener('click', openMobileDrawer);
  closeBtn.addEventListener('click', function () { closeMobileDrawer(true); });
  backdrop.addEventListener('click', function () { closeMobileDrawer(true); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sidebar.classList.contains('open')) closeMobileDrawer(true);
  });

  var titles = { ringkasan: 'Ringkasan', aktivitas: 'Aktivitas', pengguna: 'Pengguna',
                 peta: 'Peta / Rute', api: 'API', pengaturan: 'Pengaturan' };
  document.querySelectorAll('.nav-item[data-section]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.nav-item[data-section]').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
      var name = btn.getAttribute('data-section');
      document.querySelectorAll('.section').forEach(function (s) { s.classList.remove('active'); });
      $('section-' + name).classList.add('active');
      $('page-title').textContent = titles[name];
      $('filters').style.display = (name === 'api' || name === 'pengaturan') ? 'none' : '';
      if (name === 'peta') loadMap();
      if (name === 'pengguna') loadUsers();
      if (mobileMq.matches) closeMobileDrawer(false);
    });
  });

  /* ---------- Status API ---------- */
  api('/auth/me').then(function () {
    $('api-status').classList.add('ok');
    $('api-status-text').textContent = 'API Terhubung';
  }).catch(function () {
    $('api-status-text').textContent = 'API tidak terhubung';
  });

  /* ---------- Ringkasan ---------- */
  function renderChart() {
    if (!state.summary) return;
    var rows = state.summary.monthly;
    var max = Math.max.apply(null, rows.map(function (r) { return r[state.metric]; }).concat([1]));
    $('chart-bars').innerHTML = rows.map(function (r) {
      var v = r[state.metric];
      var label = state.metric === 'activities' ? v + ' aktivitas' : km(v) + ' km';
      return '<div class="bar-col" title="' + esc(r.label) + ': ' + label + '">' +
        '<div class="bar" style="height:' + Math.max(2, v / max * 150) + 'px"></div>' +
        '<div class="cap">' + esc(r.label) + '</div></div>';
    }).join('');
  }
  $('chart-toggle').addEventListener('click', function (e) {
    var btn = e.target.closest('button'); if (!btn) return;
    state.metric = btn.getAttribute('data-metric');
    $('chart-toggle').querySelectorAll('button').forEach(function (b) {
      b.classList.toggle('active', b === btn);
    });
    renderChart();
  });

  function loadSummary() {
    return api('/admin/summary' + query()).then(function (res) {
      var d = state.summary = res.data;
      $('s-users').textContent = num(d.total_users);
      $('s-activities').textContent = num(d.total_activities);
      $('s-distance').innerHTML = km(d.total_distance_km) + ' <small>km</small>';
      $('s-duration').textContent = duration(d.total_duration_seconds);
      $('s-calories').innerHTML = num(d.total_calories) + ' <small>kkal</small>';
      renderChart();
      var maxMode = Math.max.apply(null, d.by_mode.map(function (m) { return m.activities; }).concat([1]));
      $('by-mode').innerHTML = d.by_mode.length ? d.by_mode.map(function (m) {
        return '<div class="mode-row"><span class="name">' + esc(m.label) + '</span>' +
          '<span class="track"><span class="fill" style="display:block;width:' + (m.activities / maxMode * 100) + '%"></span></span>' +
          '<span class="num">' + num(m.activities) + ' aktivitas · ' + km(m.distance_km) + ' km</span></div>';
      }).join('') : '<div class="loading">Tidak ada data pada filter ini.</div>';
      $('top-users').innerHTML = d.top_users.length ? d.top_users.map(function (u, i) {
        return '<div class="rank"><span class="pos">' + (i + 1) + '</span>' +
          '<div class="who"><b>' + esc(u.name) + '</b><span>' + num(u.activities) + ' aktivitas</span></div>' +
          '<b>' + km(u.distance_km) + ' km</b></div>';
      }).join('') : '<div class="loading">Tidak ada data.</div>';
      $('api-example').textContent = JSON.stringify({ data: {
        total_users: d.total_users, total_activities: d.total_activities,
        total_distance_km: d.total_distance_km, total_calories: d.total_calories,
        monthly: d.monthly.slice(-2), by_mode: d.by_mode, top_users: d.top_users.slice(0, 2)
      } }, null, 2);
    });
  }

  function activityRow(a, compact) {
    var cells = '<td><b>' + esc(a.user ? a.user.name : '-') + '</b></td>' +
      '<td>' + esc(a.title) + '</td>' +
      '<td><span class="badge">' + esc(modeLabel(a.mode)) + '</span></td>' +
      '<td>' + dateTime(a.started_at) + '</td>' +
      '<td>' + km(a.distance_km) + ' km</td>' +
      '<td>' + duration(a.duration_seconds) + '</td>';
    if (!compact) {
      cells += '<td>' + km(a.avg_speed_kmh) + ' km/j</td>' +
        '<td>' + num(a.calories) + '</td>' +
        '<td>' + num(a.elevation_gain_m) + ' m</td>';
    }
    return '<tr data-activity-id="' + a.id + '">' + cells + '</tr>';
  }
  function modeLabel(mode) {
    return { sepeda: 'Sepeda', lari: 'Lari', jalan: 'Jalan', motor: 'Motor', mobil: 'Mobil' }[mode] || mode;
  }

  function loadRecent() {
    return api('/admin/activities' + query({ per_page: 6, sort: 'latest' })).then(function (res) {
      $('recent').innerHTML = res.data.length
        ? '<div style="overflow:auto"><table><tbody>' +
          res.data.map(function (a) { return activityRow(a, true); }).join('') + '</tbody></table></div>'
        : '<div class="loading">Tidak ada aktivitas pada filter ini.</div>';
      bindRows($('recent'));
    });
  }

  /* ---------- Tabel aktivitas + pagination ---------- */
  function loadActivities() {
    return api('/admin/activities' + query({ sort: state.sort, page: state.page, per_page: 15 }))
      .then(function (res) {
        $('activities-body').innerHTML = res.data.length
          ? res.data.map(function (a) { return activityRow(a, false); }).join('')
          : '<tr><td colspan="9" class="loading">Tidak ada aktivitas pada filter ini.</td></tr>';
        $('pager-info').textContent = 'Halaman ' + res.current_page + ' dari ' + res.last_page +
          ' · ' + num(res.total) + ' aktivitas';
        $('page-prev').disabled = res.current_page <= 1;
        $('page-next').disabled = res.current_page >= res.last_page;
        bindRows($('activities-body'));
      });
  }
  $('page-prev').addEventListener('click', function () { if (state.page > 1) { state.page--; loadActivities(); } });
  $('page-next').addEventListener('click', function () { state.page++; loadActivities(); });
  $('f-sort').addEventListener('change', function () { state.sort = this.value; state.page = 1; loadActivities(); });

  /* ---------- Pengguna ---------- */
  function loadUsers() {
    var q = state.search ? '?search=' + encodeURIComponent(state.search) + '&per_page=60' : '?per_page=60';
    return api('/admin/users' + q).then(function (res) {
      $('users-grid').innerHTML = res.data.length ? res.data.map(function (u) {
        var initials = u.name.split(' ').map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase();
        return '<div class="user-card"><div class="avatar">' + esc(initials) + '</div>' +
          '<b>' + esc(u.name) + (u.role === 'admin' ? ' <span class="badge">admin</span>' : '') + '</b>' +
          '<div class="mail">' + esc(u.email) + '</div>' +
          '<div class="nums"><span><b>' + num(u.activities_count) + '</b><br>aktivitas</span>' +
          '<span><b>' + km(u.activities_sum_distance_km) + ' km</b><br>jarak</span>' +
          '<span><b>' + num(u.activities_sum_calories) + '</b><br>kkal</span>' +
          '<span><b>' + num(u.following_count) + '</b><br>mengikuti</span>' +
          '<span><b>' + num(u.followers_count) + '</b><br>pengikut</span></div></div>';
      }).join('') : '<div class="loading">Tidak ada pengguna yang cocok.</div>';
    });
  }

  /* ---------- Peta rute Padang ---------- */
  function loadMap() {
    if (typeof L === 'undefined') {
      $('map').innerHTML = '<div class="loading">Peta tidak termuat (Leaflet CDN butuh internet).</div>';
      return;
    }
    if (!map) {
      map = L.map('map').setView([-0.9492, 100.3543], 12);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors', maxZoom: 18
      }).addTo(map);
      mapLayer = L.layerGroup().addTo(map);
    }
    setTimeout(function () { map.invalidateSize(); }, 60);
    api('/admin/activities' + query({ per_page: 25, sort: 'latest' })).then(function (res) {
      mapLayer.clearLayers();
      var bounds = [];
      res.data.forEach(function (a) {
        if (!a.route_points || a.route_points.length < 2) return;
        var line = L.polyline(a.route_points, { color: '#D94F1E', weight: 3, opacity: 0.75 })
          .bindPopup('<b>' + esc(a.title) + '</b><br>' + esc(a.user ? a.user.name : '') +
                     ' · ' + km(a.distance_km) + ' km');
        line.addTo(mapLayer);
        bounds = bounds.concat(a.route_points);
      });
      if (bounds.length) map.fitBounds(bounds, { padding: [24, 24] });
    });
  }

  /* ---------- Detail aktivitas (drawer + garis rute dari atas) ---------- */
  function bindRows(root) {
    root.querySelectorAll('tr[data-activity-id]').forEach(function (tr) {
      tr.addEventListener('click', function () { openDetail(tr.getAttribute('data-activity-id')); });
    });
  }
  function routeSvg(points) {
    if (!points || points.length < 2) return '<p style="color:var(--muted)">Tidak ada titik rute.</p>';
    var lats = points.map(function (p) { return p[0]; });
    var lngs = points.map(function (p) { return p[1]; });
    var minLat = Math.min.apply(null, lats), maxLat = Math.max.apply(null, lats);
    var minLng = Math.min.apply(null, lngs), maxLng = Math.max.apply(null, lngs);
    var W = 360, H = 300, pad = 18;
    var sx = function (lng) { return pad + (lng - minLng) / Math.max(1e-9, maxLng - minLng) * (W - pad * 2); };
    var sy = function (lat) { return H - pad - (lat - minLat) / Math.max(1e-9, maxLat - minLat) * (H - pad * 2); };
    var d = points.map(function (p, i) { return (i ? 'L' : 'M') + sx(p[1]).toFixed(1) + ' ' + sy(p[0]).toFixed(1); }).join(' ');
    return '<svg viewBox="0 0 ' + W + ' ' + H + '" style="width:100%;background:#FBFAF7;border:1px solid var(--border);border-radius:12px">' +
      '<path d="' + d + '" fill="none" stroke="#D94F1E" stroke-width="3.5" stroke-linejoin="round" stroke-linecap="round"/>' +
      '<circle cx="' + sx(points[0][1]) + '" cy="' + sy(points[0][0]) + '" r="6" fill="#2E7D4F"/>' +
      '<circle cx="' + sx(points[points.length - 1][1]) + '" cy="' + sy(points[points.length - 1][0]) + '" r="6" fill="#23201D"/>' +
      '</svg><p class="sample-note">Garis rute dilihat dari atas · hijau = mulai, hitam = selesai.</p>';
  }
  function openDetail(id) {
    var drawer = $('drawer');
    drawer.classList.add('open');
    drawer.setAttribute('aria-hidden', 'false');
    $('drawer-content').innerHTML = '<div class="loading">Memuat dari API…</div>';
    api('/admin/activities/' + id).then(function (res) {
      var a = res.data;
      $('drawer-content').innerHTML =
        '<span class="badge">' + esc(modeLabel(a.mode)) + '</span>' +
        '<h3>' + esc(a.title) + '</h3>' +
        '<div style="color:var(--muted)">' + esc(a.user ? a.user.name : '-') + ' · ' + dateTime(a.started_at) + '</div>' +
        '<div class="detail-grid">' +
        '<div class="stat"><div class="label">Jarak</div><div class="value">' + km(a.distance_km) + ' <small>km</small></div></div>' +
        '<div class="stat"><div class="label">Waktu</div><div class="value">' + duration(a.duration_seconds) + '</div></div>' +
        '<div class="stat"><div class="label">Kecepatan rata-rata</div><div class="value">' + km(a.avg_speed_kmh) + ' <small>km/j</small></div></div>' +
        '<div class="stat"><div class="label">Kalori</div><div class="value">' + num(a.calories) + ' <small>kkal</small></div></div>' +
        '<div class="stat"><div class="label">Kenaikan elevasi</div><div class="value">' + num(a.elevation_gain_m) + ' <small>m</small></div></div>' +
        '<div class="stat"><div class="label">Elevasi maks</div><div class="value">' + num(a.max_elevation_m) + ' <small>m</small></div></div>' +
        '</div>' + routeSvg(a.route_points);
    }).catch(function () {
      $('drawer-content').innerHTML = '<div class="loading">Gagal memuat detail dari API.</div>';
    });
  }
  $('drawer-close').addEventListener('click', function () {
    $('drawer').classList.remove('open');
    $('drawer').setAttribute('aria-hidden', 'true');
  });

  /* ---------- Ekspor CSV (dengan header token) ---------- */
  $('btn-csv').addEventListener('click', function () {
    fetch(API + '/admin/activities/export.csv' + query(), {
      headers: { 'Authorization': 'Bearer ' + TOKEN }
    }).then(function (r) { return r.blob(); }).then(function (blob) {
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'rekap-aktivitas-kayuh.csv';
      a.click();
      URL.revokeObjectURL(a.href);
    });
  });

  /* ---------- Dokumentasi endpoint ---------- */
  var endpoints = [
    ['POST', '/api/auth/register', 'Daftar akun baru, balasan berisi token Sanctum.'],
    ['POST', '/api/auth/login', 'Masuk, balasan berisi token Sanctum untuk aplikasi HP.'],
    ['POST', '/api/auth/logout', 'Keluar dan mencabut token yang sedang dipakai.'],
    ['GET', '/api/auth/me', 'Profil pengguna pemilik token.'],
    ['GET', '/api/activities', 'Aktivitas milik pengguna sendiri (aplikasi HP).'],
    ['POST', '/api/activities', 'Catat aktivitas baru dari aplikasi HP, termasuk route_points [[lat,lng],…].'],
    ['GET', '/api/admin/summary', 'Rekap kartu, grafik 12 bulan, sebaran mode, pengguna teraktif. Khusus admin.'],
    ['GET', '/api/admin/activities', 'Tabel semua aktivitas: ?range=week|month|year&mode=sepeda&search=&sort=latest|distance|calories&page=1. Khusus admin.'],
    ['GET', '/api/admin/activities/{id}', 'Detail satu aktivitas + garis rute. Khusus admin.'],
    ['GET', '/api/admin/users', 'Daftar pengguna + rekap per pengguna. Khusus admin.'],
    ['GET', '/api/admin/activities/export.csv', 'Ekspor CSV sesuai filter. Khusus admin.'],
  ];
  $('endpoint-list').innerHTML = endpoints.map(function (e) {
    return '<div class="endpoint"><span class="method">' + e[0] + '</span><code>' + e[1] + '</code><p>' + e[2] + '</p></div>';
  }).join('');

  /* ---------- Filter ---------- */
  var searchTimer = null;
  function reload() {
    state.page = 1;
    loadSummary(); loadRecent(); loadActivities();
    if ($('section-pengguna').classList.contains('active')) loadUsers();
    if ($('section-peta').classList.contains('active')) loadMap();
  }
  $('f-range').addEventListener('change', function () { state.range = this.value; reload(); });
  $('f-mode').addEventListener('change', function () { state.mode = this.value; reload(); });
  $('f-search').addEventListener('input', function () {
    var v = this.value.trim();
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () { state.search = v; reload(); }, 350);
  });

  reload();
})();
