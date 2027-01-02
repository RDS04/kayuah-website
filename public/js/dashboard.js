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
                 peta: 'Peta / Rute', notifikasi: 'Notifikasi', galeri: 'Galeri Landing', ulasan: 'Rating & Ulasan', api: 'API', pengaturan: 'Pengaturan' };
  function switchSection(name, skipFetch) {
    if (!titles[name] || !$('section-' + name)) name = 'ringkasan';
    localStorage.setItem('kayuah_admin_section', name);
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '#' + name);
    }
    document.querySelectorAll('.nav-item[data-section]').forEach(function (b) {
      b.classList.toggle('active', b.getAttribute('data-section') === name);
    });
    document.querySelectorAll('.section').forEach(function (s) { s.classList.remove('active'); });
    $('section-' + name).classList.add('active');
    $('page-title').textContent = titles[name];
    $('filters').style.display = (name === 'api' || name === 'pengaturan' || name === 'galeri' || name === 'ulasan') ? 'none' : '';
    if (!skipFetch) {
      if (name === 'peta') { loadMap(); loadOfflineMaps(); }
      if (name === 'pengguna') loadUsers();
      if (name === 'notifikasi') loadMessages();
      if (name === 'galeri') loadLandingSlides();
      if (name === 'ulasan') loadFeedbacks();
    }
    if (mobileMq.matches) closeMobileDrawer(false);
  }
  document.querySelectorAll('.nav-item[data-section]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchSection(btn.getAttribute('data-section'));
    });
  });
  var initialAdminSection = (window.location.hash || '').replace(/^#/, '') || localStorage.getItem('kayuah_admin_section') || 'ringkasan';
  if (initialAdminSection && initialAdminSection !== 'ringkasan') {
    switchSection(initialAdminSection, true);
  }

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
      if ($('s-visits')) $('s-visits').textContent = num(d.total_website_visits || 0);
      if ($('s-apk-downloads')) $('s-apk-downloads').textContent = num(d.total_apk_downloads || 0);
      if ($('nav-badge-activities')) {
        $('nav-badge-activities').textContent = num(d.total_activities);
        $('nav-badge-activities').classList.toggle('hidden', !d.total_activities);
      }
      if ($('nav-badge-users')) {
        $('nav-badge-users').textContent = num(d.total_users);
        $('nav-badge-users').classList.toggle('hidden', !d.total_users);
      }
      if ($('nav-badge-messages')) {
        $('nav-badge-messages').textContent = num(d.total_messages);
        $('nav-badge-messages').classList.toggle('hidden', !d.total_messages);
      }
      if ($('nav-badge-feedbacks')) {
        $('nav-badge-feedbacks').textContent = num(d.total_feedbacks);
        $('nav-badge-feedbacks').classList.toggle('hidden', !d.total_feedbacks);
      }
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
        return '<div class="user-card" data-user-id="' + u.id + '" title="Klik untuk lihat detail aktivitas">' +
          '<div class="user-head">' +
            '<div class="avatar">' + esc(initials) + '</div>' +
            '<div class="user-meta">' +
              '<div class="user-name"><span>' + esc(u.name) + '</span>' + (u.role === 'admin' ? '<span class="badge">admin</span>' : '') + '</div>' +
              '<div class="mail" title="' + esc(u.email) + '">' + esc(u.email) + '</div>' +
            '</div>' +
          '</div>' +
          '<div class="nums">' +
            '<div class="stat-pill"><b>' + num(u.activities_count) + '</b><span>Aktivitas</span></div>' +
            '<div class="stat-pill"><b>' + km(u.activities_sum_distance_km) + ' km</b><span>Jarak</span></div>' +
            '<div class="stat-pill"><b>' + num(u.activities_sum_calories) + '</b><span>Kkal</span></div>' +
            '<div class="stat-pill"><b>' + num(u.following_count) + '</b><span>Mengikuti</span></div>' +
            '<div class="stat-pill"><b>' + num(u.followers_count) + '</b><span>Pengikut</span></div>' +
            '<div class="stat-pill"><b>' + num(u.offline_maps_count) + '</b><span>Peta offline</span></div>' +
          '</div></div>';
      }).join('') : '<div class="loading">Tidak ada pengguna yang cocok.</div>';
      $('users-grid').querySelectorAll('.user-card[data-user-id]').forEach(function (card) {
        card.addEventListener('click', function () {
          openUserDetail(card.getAttribute('data-user-id'));
        });
      });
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
      var mapboxToken = window.KAYUAH.mapboxToken;
      var osmFallback = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
      });
      var esriSatellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '© Esri, Maxar, Earthstar Geographics',
        maxZoom: 19
      });
      var mbCustom = mapboxToken ? L.tileLayer('https://api.mapbox.com/styles/v1/pirex/c1rm0b9glfmepntk9voqs5tjm/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(mapboxToken), {
        attribution: '© Mapbox © OpenStreetMap contributors',
        maxNativeZoom: 19,
        maxZoom: 20
      }) : osmFallback;
      var mbSatellite = mapboxToken ? L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/satellite-streets-v12/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(mapboxToken), {
        attribution: '© Mapbox © Maxar © OpenStreetMap contributors',
        maxNativeZoom: 19,
        maxZoom: 20
      }) : esriSatellite;
      var mbStreets = mapboxToken ? L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/streets-v12/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(mapboxToken), {
        attribution: '© Mapbox © OpenStreetMap contributors',
        maxNativeZoom: 19,
        maxZoom: 20
      }) : osmFallback;
      var activeBaseLayer = null;
      var gmapsCtrlBtn = null;
      var currentStyle = localStorage.getItem('kayuah_map_style') || 'mapbox';
      if (currentStyle !== 'satellite') currentStyle = 'mapbox';

      function syncMapToggleUi() {
        var toggle = $('admin-map-style-toggle');
        if (toggle) {
          toggle.querySelectorAll('[data-map-style]').forEach(function (btn) {
            var isActive = btn.getAttribute('data-map-style') === currentStyle;
            btn.classList.toggle('secondary', !isActive);
          });
        }
        if (gmapsCtrlBtn) {
          gmapsCtrlBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg><span>' + (currentStyle === 'satellite' ? 'Peta' : 'Satelit') + '</span>';
          gmapsCtrlBtn.title = currentStyle === 'satellite' ? 'Ubah ke tampilan Peta' : 'Ubah ke tampilan Satelit';
        }
      }

      function applyMapStyle(style) {
        currentStyle = style === 'satellite' ? 'satellite' : 'mapbox';
        localStorage.setItem('kayuah_map_style', currentStyle);
        if (activeBaseLayer && map.hasLayer(activeBaseLayer)) {
          map.removeLayer(activeBaseLayer);
        }
        activeBaseLayer = currentStyle === 'satellite' ? mbSatellite : mbCustom;
        activeBaseLayer.addTo(map);
        syncMapToggleUi();
      }

      mbCustom.on('tileerror', function () {
        if (activeBaseLayer !== mbCustom) return;
        map.removeLayer(mbCustom);
        activeBaseLayer = mbStreets;
        mbStreets.addTo(map);
      });
      mbStreets.on('tileerror', function () {
        if (activeBaseLayer !== mbStreets) return;
        map.removeLayer(mbStreets);
        activeBaseLayer = osmFallback;
        osmFallback.addTo(map);
      });
      mbSatellite.on('tileerror', function () {
        if (activeBaseLayer !== mbSatellite || mbSatellite === esriSatellite) return;
        map.removeLayer(mbSatellite);
        activeBaseLayer = esriSatellite;
        esriSatellite.addTo(map);
      });

      var GmapsLayerControl = L.Control.extend({
        options: { position: 'bottomleft' },
        onAdd: function () {
          var div = L.DomUtil.create('div', 'leaflet-bar');
          var btn = L.DomUtil.create('button', '', div);
          btn.type = 'button';
          btn.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:7px 11px;background:#fff;color:#1F2937;border:0;border-radius:4px;font:600 12px/1 sans-serif;cursor:pointer;box-shadow:0 1px 4px rgba(0,0,0,.22)';
          gmapsCtrlBtn = btn;
          L.DomEvent.disableClickPropagation(div);
          L.DomEvent.on(btn, 'click', function () {
            applyMapStyle(currentStyle === 'satellite' ? 'mapbox' : 'satellite');
          });
          syncMapToggleUi();
          return div;
        }
      });
      map.addControl(new GmapsLayerControl());

      var toggleEl = $('admin-map-style-toggle');
      if (toggleEl) {
        toggleEl.querySelectorAll('[data-map-style]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            applyMapStyle(btn.getAttribute('data-map-style'));
          });
        });
      }
      applyMapStyle(currentStyle);
      mapLayer = L.layerGroup().addTo(map);
    }
    setTimeout(function () { map.invalidateSize(); }, 80);
    setTimeout(function () { map.invalidateSize(); }, 350);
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

  function loadOfflineMaps() {
    var q = state.search ? '?search=' + encodeURIComponent(state.search) + '&per_page=50' : '?per_page=50';
    return api('/admin/offline-maps' + q).then(function (res) {
      $('offline-maps-body').innerHTML = res.data.length ? res.data.map(function (m) {
        return '<tr><td><b>' + esc(m.user_name) + '</b><br><small style="color:var(--muted)">' + esc(m.user_email) + '</small></td>' +
          '<td><b>' + esc(m.name) + '</b></td>' +
          '<td>' + esc(m.detail) + '</td>' +
          '<td>' + km(m.size_mb) + ' MB</td>' +
          '<td>' + dateTime(m.downloaded_at) + '</td></tr>';
      }).join('') : '<tr><td colspan="5" class="loading">Belum ada area peta offline yang diunduh.</td></tr>';
    });
  }

  /* ---------- Notifikasi & Pesan Aplikasi ---------- */
  function msgTypeLabel(type) {
    return { device_connected: 'Perangkat', follow: 'Pengikut', activity: 'Aktivitas' }[type] || type;
  }
  function loadMessages() {
    var p = new URLSearchParams({ per_page: '100' });
    var t = $('f-msg-type') ? $('f-msg-type').value : '';
    var st = $('f-msg-status') ? $('f-msg-status').value : '';
    var usr = $('f-msg-user') ? $('f-msg-user').value.trim() : '';
    var q = $('f-msg-search') ? $('f-msg-search').value.trim() : '';
    if (t) p.set('type', t);
    if (st) p.set('status', st);
    if (usr) p.set('user', usr);
    if (q || state.search) p.set('search', q || state.search);
    return api('/admin/messages?' + p.toString()).then(function (res) {
      $('messages-body').innerHTML = res.data.length ? res.data.map(function (m) {
        return '<tr><td><b>' + esc(m.user_name) + '</b><br><small style="color:var(--muted)">' + esc(m.user_email) + '</small></td>' +
          '<td><span class="badge">' + esc(msgTypeLabel(m.type)) + '</span></td>' +
          '<td><b>' + esc(m.title) + '</b></td>' +
          '<td>' + esc(m.body) + '</td>' +
          '<td>' + (m.is_read ? 'Dibaca' : '<b>Belum dibaca</b>') + '</td>' +
          '<td>' + dateTime(m.created_at) + '</td></tr>';
      }).join('') : '<tr><td colspan="6" class="loading">Tidak ada notifikasi yang cocok dengan filter.</td></tr>';
    });
  }
  var msgTimer = null;
  function scheduleLoadMessages() {
    clearTimeout(msgTimer);
    msgTimer = setTimeout(loadMessages, 220);
  }
  if ($('f-msg-type')) $('f-msg-type').addEventListener('change', loadMessages);
  if ($('f-msg-status')) $('f-msg-status').addEventListener('change', loadMessages);
  if ($('f-msg-user')) $('f-msg-user').addEventListener('input', scheduleLoadMessages);
  if ($('f-msg-search')) $('f-msg-search').addEventListener('input', scheduleLoadMessages);
  if ($('f-msg-reset')) $('f-msg-reset').addEventListener('click', function () {
    if ($('f-msg-type')) $('f-msg-type').value = '';
    if ($('f-msg-status')) $('f-msg-status').value = '';
    if ($('f-msg-user')) $('f-msg-user').value = '';
    if ($('f-msg-search')) $('f-msg-search').value = '';
    loadMessages();
  });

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
  var detailMap = null;
  function renderDetailMap(containerId, toggleId, points) {
    if (detailMap) {
      detailMap.remove();
      detailMap = null;
    }
    var el = $(containerId);
    if (!el || !points || points.length < 2) return;
    if (typeof L === 'undefined') {
      el.outerHTML = routeSvg(points);
      return;
    }
    var mapboxToken = window.KAYUAH.mapboxToken;
    var osmFallback = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap contributors',
      maxZoom: 19
    });
    var esriSatellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
      attribution: '© Esri, Maxar, Earthstar Geographics',
      maxZoom: 19
    });
    var mbCustom = mapboxToken ? L.tileLayer('https://api.mapbox.com/styles/v1/pirex/c1rm0b9glfmepntk9voqs5tjm/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(mapboxToken), {
      attribution: '© Mapbox © OpenStreetMap contributors',
      maxNativeZoom: 19,
      maxZoom: 20
    }) : osmFallback;
    var mbSatellite = mapboxToken ? L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/satellite-streets-v12/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(mapboxToken), {
      attribution: '© Mapbox © Maxar © OpenStreetMap contributors',
      maxNativeZoom: 19,
      maxZoom: 20
    }) : esriSatellite;
    var mbStreets = mapboxToken ? L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/streets-v12/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(mapboxToken), {
      attribution: '© Mapbox © OpenStreetMap contributors',
      maxNativeZoom: 19,
      maxZoom: 20
    }) : osmFallback;

    detailMap = L.map(containerId, { zoomControl: true });
    var activeLayer = null;
    var gmapsDetailBtn = null;
    var style = localStorage.getItem('kayuah_map_style') === 'satellite' ? 'satellite' : 'mapbox';
    function syncDetailToggleUi() {
      var tg = $(toggleId);
      if (tg) {
        tg.querySelectorAll('[data-map-style]').forEach(function (btn) {
          btn.classList.toggle('secondary', btn.getAttribute('data-map-style') !== style);
        });
      }
      if (gmapsDetailBtn) {
        gmapsDetailBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg><span>' + (style === 'satellite' ? 'Peta' : 'Satelit') + '</span>';
        gmapsDetailBtn.title = style === 'satellite' ? 'Ubah ke tampilan Peta' : 'Ubah ke tampilan Satelit';
      }
    }
    function setStyle(s) {
      style = s === 'satellite' ? 'satellite' : 'mapbox';
      localStorage.setItem('kayuah_map_style', style);
      if (activeLayer && detailMap.hasLayer(activeLayer)) detailMap.removeLayer(activeLayer);
      activeLayer = style === 'satellite' ? mbSatellite : mbCustom;
      activeLayer.addTo(detailMap);
      syncDetailToggleUi();
    }
    mbCustom.on('tileerror', function () {
      if (activeLayer !== mbCustom) return;
      detailMap.removeLayer(mbCustom);
      activeLayer = mbStreets;
      mbStreets.addTo(detailMap);
    });
    mbStreets.on('tileerror', function () {
      if (activeLayer !== mbStreets) return;
      detailMap.removeLayer(mbStreets);
      activeLayer = osmFallback;
      osmFallback.addTo(detailMap);
    });
    mbSatellite.on('tileerror', function () {
      if (activeLayer !== mbSatellite || mbSatellite === esriSatellite) return;
      detailMap.removeLayer(mbSatellite);
      activeLayer = esriSatellite;
      esriSatellite.addTo(detailMap);
    });
    var GmapsDetailControl = L.Control.extend({
      options: { position: 'bottomleft' },
      onAdd: function () {
        var div = L.DomUtil.create('div', 'leaflet-bar');
        var btn = L.DomUtil.create('button', '', div);
        btn.type = 'button';
        btn.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:7px 11px;background:#fff;color:#1F2937;border:0;border-radius:4px;font:600 12px/1 sans-serif;cursor:pointer;box-shadow:0 1px 4px rgba(0,0,0,.22)';
        gmapsDetailBtn = btn;
        L.DomEvent.disableClickPropagation(div);
        L.DomEvent.on(btn, 'click', function () {
          setStyle(style === 'satellite' ? 'mapbox' : 'satellite');
        });
        syncDetailToggleUi();
        return div;
      }
    });
    detailMap.addControl(new GmapsDetailControl());
    setStyle(style);
    var tgEl = $(toggleId);
    if (tgEl) {
      tgEl.querySelectorAll('[data-map-style]').forEach(function (btn) {
        btn.addEventListener('click', function () { setStyle(btn.getAttribute('data-map-style')); });
      });
    }
    var line = L.polyline(points, { color: '#D94F1E', weight: 4, opacity: 0.9 }).addTo(detailMap);
    L.circleMarker(points[0], { radius: 6, color: '#fff', weight: 2, fillColor: '#2E7D4F', fillOpacity: 1 }).addTo(detailMap);
    L.circleMarker(points[points.length - 1], { radius: 6, color: '#fff', weight: 2, fillColor: '#23201D', fillOpacity: 1 }).addTo(detailMap);
    var fitOpts = { padding: [28, 28], maxZoom: 16 };
    detailMap.fitBounds(line.getBounds(), fitOpts);
    setTimeout(function () { if (detailMap) { detailMap.invalidateSize(); detailMap.fitBounds(line.getBounds(), fitOpts); } }, 120);
    setTimeout(function () { if (detailMap) { detailMap.invalidateSize(); detailMap.fitBounds(line.getBounds(), fitOpts); } }, 360);
  }
  function detailMapHtml(points) {
    if (!points || points.length < 2) return '<p style="color:var(--muted)">Tidak ada titik rute.</p>';
    return '<div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin:.85rem 0 .45rem">' +
      '<span style="font-size:.82rem;font-weight:700;color:var(--muted)">Peta Rute</span>' +
      '<div id="detail-map-style-toggle" style="display:flex;gap:.35rem">' +
      '<button type="button" class="btn small" data-map-style="mapbox" style="display:inline-flex;align-items:center;gap:.3rem"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>Mapbox</button>' +
      '<button type="button" class="btn small secondary" data-map-style="satellite" style="display:inline-flex;align-items:center;gap:.3rem"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>Satelit</button>' +
      '</div></div>' +
      '<div id="detail-map" style="height:260px;border-radius:12px;border:1px solid var(--border);overflow:hidden"></div>' +
      '<p class="sample-note" style="margin-top:.45rem">Garis rute dilihat dari atas · hijau = mulai, hitam = selesai.</p>';
  }
  function openDetail(id) {
    var drawer = $('drawer');
    drawer.classList.add('open');
    drawer.setAttribute('aria-hidden', 'false');
    $('drawer-content').innerHTML = '<div class="loading">Memuat dari API…</div>';
    api('/admin/activities/' + id).then(function (res) {
      var a = res.data;
      $('drawer-content').innerHTML =
        '<span class="badge">' + esc(modeLabel(a.mode)) + '</span> ' +
        (a.source ? '<span class="badge" style="background:#EEF4F0;color:#1E7A4C">' + esc(a.source) + '</span>' : '') +
        '<h3>' + esc(a.title) + '</h3>' +
        '<div style="color:var(--muted)">' + esc(a.user ? a.user.name : '-') + ' · ' + dateTime(a.started_at) + '</div>' +
        '<div class="detail-grid">' +
        '<div class="stat"><div class="label">Jarak</div><div class="value">' + km(a.distance_km) + ' <small>km</small></div></div>' +
        '<div class="stat"><div class="label">Waktu</div><div class="value">' + duration(a.duration_seconds) + '</div></div>' +
        '<div class="stat"><div class="label">Kecepatan rata-rata</div><div class="value">' + km(a.avg_speed_kmh) + ' <small>km/j</small></div></div>' +
        '<div class="stat"><div class="label">Kecepatan maks</div><div class="value">' + km(a.max_speed_kmh) + ' <small>km/j</small></div></div>' +
        '<div class="stat"><div class="label">Kalori</div><div class="value">' + num(a.calories) + ' <small>kkal</small></div></div>' +
        '<div class="stat"><div class="label">Kenaikan elevasi</div><div class="value">' + num(a.elevation_gain_m) + ' <small>m</small></div></div>' +
        '</div>' + detailMapHtml(a.route_points);
      renderDetailMap('detail-map', 'detail-map-style-toggle', a.route_points);
    }).catch(function () {
      $('drawer-content').innerHTML = '<div class="loading">Gagal memuat detail dari API.</div>';
    });
  }
  function openUserDetail(userId) {
    var drawer = $('drawer');
    drawer.classList.add('open');
    drawer.setAttribute('aria-hidden', 'false');
    $('drawer-content').innerHTML = '<div class="loading">Memuat aktivitas pengguna…</div>';
    api('/admin/users/' + userId).then(function (res) {
      var u = res.data;
      var acts = u.activities || [];
      var listHtml = acts.length ? acts.map(function (a) {
        return '<div class="rank" data-activity-id="' + a.id + '" style="cursor:pointer">' +
          '<div class="who"><b>' + esc(a.title) + '</b>' +
          '<span><span class="badge">' + esc(modeLabel(a.mode)) + '</span> · ' + dateTime(a.started_at) +
          ' · ' + duration(a.duration_seconds) + ' · ' + num(a.calories) + ' kkal</span></div>' +
          '<b>' + km(a.distance_km) + ' km</b></div>';
      }).join('') : '<div class="loading">Pengguna ini belum memiliki aktivitas.</div>';

      $('drawer-content').innerHTML =
        '<span class="badge">' + esc(u.role) + '</span>' +
        '<h3>' + esc(u.name) + '</h3>' +
        '<div style="color:var(--muted)">' + esc(u.email) + '</div>' +
        '<div class="detail-grid">' +
        '<div class="stat"><div class="label">Total aktivitas</div><div class="value">' + num(u.activities_count) + '</div></div>' +
        '<div class="stat"><div class="label">Total jarak</div><div class="value">' + km(u.total_distance_km) + ' <small>km</small></div></div>' +
        '<div class="stat"><div class="label">Total waktu</div><div class="value">' + duration(u.total_duration_seconds) + '</div></div>' +
        '<div class="stat"><div class="label">Total kalori</div><div class="value">' + num(u.total_calories) + ' <small>kkal</small></div></div>' +
        '<div class="stat"><div class="label">Pengikut / Mengikuti</div><div class="value" style="font-size:1.15rem">' + num(u.followers_count) + ' / ' + num(u.following_count) + '</div></div>' +
        '<div class="stat"><div class="label">Peta offline</div><div class="value">' + num(u.offline_maps_count) + '</div></div>' +
        '</div>' +
        '<h4 style="margin:1rem 0 .4rem">Daftar Aktivitas (' + acts.length + ')</h4>' +
        '<div id="user-detail-acts">' + listHtml + '</div>';

      $('user-detail-acts').querySelectorAll('[data-activity-id]').forEach(function (item) {
        item.addEventListener('click', function () {
          openDetail(item.getAttribute('data-activity-id'));
        });
      });
    }).catch(function () {
      $('drawer-content').innerHTML = '<div class="loading">Gagal memuat detail pengguna.</div>';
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

  /* ---------- Galeri Landing Page ---------- */
  function loadLandingSlides() {
    api('/admin/landing-slides').then(function (res) {
      var list = res.data || [];
      $('galeri-list').innerHTML = list.length ? list.map(function (s) {
        return '<div style="display:flex;gap:.9rem;align-items:center;padding:.75rem 0;border-bottom:1px solid #F3EEE5">' +
          '<img src="' + esc(s.image_url) + '" alt="" style="width:92px;height:64px;object-fit:cover;border-radius:8px;border:1px solid var(--border);flex:none">' +
          '<div style="flex:1;min-width:0"><b>' + esc(s.title) + '</b><div style="color:var(--muted);font-size:.85rem;margin-top:.15rem">' + esc(s.subtitle || '') + '</div></div>' +
          '<button type="button" class="btn small secondary" data-del-slide="' + s.id + '" style="color:#B3261E;border-color:#F3C6C2">Hapus</button>' +
          '</div>';
      }).join('') : '<div class="loading">Belum ada foto khusus — landing page memakai foto bawaan Pantai Padang.</div>';

      $('galeri-list').querySelectorAll('[data-del-slide]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var id = btn.getAttribute('data-del-slide');
          fetch(API + '/admin/landing-slides/' + encodeURIComponent(id), {
            method: 'DELETE',
            headers: { 'Authorization': 'Bearer ' + TOKEN, 'Accept': 'application/json' }
          }).then(function () { loadLandingSlides(); });
        });
      });
    });
  }

  if ($('galeri-form')) {
    $('galeri-form').addEventListener('submit', function (e) {
      e.preventDefault();
      var form = e.target;
      var fd = new FormData(form);
      var msg = $('galeri-msg');
      var submitBtn = $('galeri-submit');
      submitBtn.disabled = true;
      msg.textContent = 'Mengunggah foto…';
      msg.style.color = 'var(--muted)';
      fetch(API + '/admin/landing-slides', {
        method: 'POST',
        headers: { 'Authorization': 'Bearer ' + TOKEN, 'Accept': 'application/json' },
        body: fd
      }).then(function (r) {
        return r.json().then(function (data) { return { ok: r.ok, data: data }; });
      }).then(function (res) {
        submitBtn.disabled = false;
        if (!res.ok) {
          msg.textContent = res.data.message || 'Gagal mengunggah foto.';
          msg.style.color = '#B3261E';
          return;
        }
        form.reset();
        msg.textContent = 'Foto & tulisan berhasil ditambahkan ke landing page!';
        msg.style.color = 'var(--green)';
        loadLandingSlides();
      }).catch(function () {
        submitBtn.disabled = false;
        msg.textContent = 'Gagal terhubung ke server.';
        msg.style.color = '#B3261E';
      });
    });
  }

  /* ---------- Rating & Ulasan APK ---------- */
  function loadFeedbacks() {
    var p = new URLSearchParams({ per_page: '100' });
    var r = $('f-fb-rating') ? $('f-fb-rating').value : '';
    var q = $('f-fb-search') ? $('f-fb-search').value.trim() : '';
    if (r) p.set('rating', r);
    if (q) p.set('search', q);
    return api('/admin/feedbacks?' + p.toString()).then(function (res) {
      if ($('fb-avg-rating')) $('fb-avg-rating').innerHTML = (res.avg_rating || 0) + ' <small>★</small>';
      if ($('fb-total-count')) $('fb-total-count').textContent = num(res.total_count || 0);
      if ($('nav-badge-feedbacks')) {
        $('nav-badge-feedbacks').textContent = num(res.total_count || 0);
        $('nav-badge-feedbacks').classList.toggle('hidden', !res.total_count);
      }
      var rows = res.data || [];
      $('feedbacks-body').innerHTML = rows.length ? rows.map(function (f) {
        var stars = '★'.repeat(Number(f.rating || 0)) + '☆'.repeat(Math.max(0, 5 - Number(f.rating || 0)));
        return '<tr><td><b>' + esc(f.name) + '</b></td>' +
          '<td>' + esc(f.city || '–') + '</td>' +
          '<td style="color:var(--orange);font-weight:700;white-space:nowrap">' + stars + '</td>' +
          '<td>' + esc(f.message) + '</td>' +
          '<td>' + dateTime(f.created_at) + '</td>' +
          '<td><button type="button" class="btn small secondary" data-del-fb="' + f.id + '" style="color:#B3261E;border-color:#F3C6C2">Hapus</button></td></tr>';
      }).join('') : '<tr><td colspan="6" class="loading">Belum ada rating atau ulasan.</td></tr>';

      $('feedbacks-body').querySelectorAll('[data-del-fb]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var id = btn.getAttribute('data-del-fb');
          fetch(API + '/admin/feedbacks/' + encodeURIComponent(id), {
            method: 'DELETE',
            headers: { 'Authorization': 'Bearer ' + TOKEN, 'Accept': 'application/json' }
          }).then(function () { loadFeedbacks(); });
        });
      });
    });
  }
  var fbTimer = null;
  if ($('f-fb-rating')) $('f-fb-rating').addEventListener('change', loadFeedbacks);
  if ($('f-fb-search')) $('f-fb-search').addEventListener('input', function () {
    clearTimeout(fbTimer);
    fbTimer = setTimeout(loadFeedbacks, 220);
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
    if ($('section-peta').classList.contains('active')) { loadMap(); loadOfflineMaps(); }
    if ($('section-notifikasi').classList.contains('active')) loadMessages();
    if ($('section-galeri').classList.contains('active')) loadLandingSlides();
    if ($('section-ulasan').classList.contains('active')) loadFeedbacks();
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
