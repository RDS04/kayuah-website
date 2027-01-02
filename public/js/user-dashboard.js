(function () {
  var API = window.KAYUAH_USER.apiBase;
  var TOKEN = window.KAYUAH_USER.apiToken;
  var labels = { sepeda: 'Sepeda', lari: 'Lari', jalan: 'Jalan', motor: 'Motor', mobil: 'Mobil' };
  var allActivities = [];
  var map = null, mapLayer = null;

  function $(id) { return document.getElementById(id); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function num(n) { return Number(n || 0).toLocaleString('id-ID'); }
  function km(n) { return Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 }); }
  function dur(sec) {
    sec = Number(sec || 0);
    var h = Math.floor(sec / 3600), m = Math.round((sec % 3600) / 60);
    return h > 0 ? h + 'j ' + m + 'm' : m + 'm';
  }
  function dt(iso) {
    return new Date(iso).toLocaleString('id-ID', {
      day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
    });
  }
  function api(path) {
    return fetch(API + path, {
      headers: { 'Authorization': 'Bearer ' + TOKEN, 'Accept': 'application/json' }
    }).then(function (r) {
      if (!r.ok) throw new Error('API ' + r.status);
      return r.json();
    });
  }

  /* ---------- Sidebar & Mobile Drawer ---------- */
  var shell = $('app-shell');
  var sidebar = $('sidebar-drawer');
  var backdrop = $('sidebar-backdrop');
  var openBtn = $('sidebar-open');
  var closeBtn = $('sidebar-close');
  var collapseBtn = $('sidebar-collapse');
  var mainEl = $('main-content');
  var mobileMq = window.matchMedia('(max-width: 820px)');

  if (localStorage.getItem('kayuah_user_sidebar_collapsed') === '1' && !mobileMq.matches) {
    shell.classList.add('is-collapsed');
    collapseBtn.setAttribute('aria-pressed', 'true');
  }
  collapseBtn.addEventListener('click', function () {
    var collapsed = shell.classList.toggle('is-collapsed');
    collapseBtn.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
    localStorage.setItem('kayuah_user_sidebar_collapsed', collapsed ? '1' : '0');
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
  function syncViewportMode() { if (!mobileMq.matches) closeMobileDrawer(false); }
  if (mobileMq.addEventListener) mobileMq.addEventListener('change', syncViewportMode);
  else mobileMq.addListener(syncViewportMode);

  openBtn.addEventListener('click', openMobileDrawer);
  closeBtn.addEventListener('click', function () { closeMobileDrawer(true); });
  backdrop.addEventListener('click', function () { closeMobileDrawer(true); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sidebar.classList.contains('open')) closeMobileDrawer(true);
  });

  var titles = { ringkasan: 'Ringkasan', aktivitas: 'Aktivitas Saya', peta: 'Peta & Rute' };
  function switchSection(name) {
    if (!titles[name] || !$('section-' + name)) name = 'ringkasan';
    localStorage.setItem('kayuah_user_section', name);
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '#' + name);
    }
    document.querySelectorAll('.nav-item[data-section]').forEach(function (b) {
      b.classList.toggle('active', b.getAttribute('data-section') === name);
    });
    document.querySelectorAll('.section').forEach(function (s) { s.classList.remove('active'); });
    $('section-' + name).classList.add('active');
    $('page-title').textContent = titles[name];
    if (name === 'peta') renderUserMap();
    if (mobileMq.matches) closeMobileDrawer(false);
  }
  document.querySelectorAll('.nav-item[data-section]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchSection(btn.getAttribute('data-section'));
    });
  });
  var initialUserSection = (window.location.hash || '').replace(/^#/, '') || localStorage.getItem('kayuah_user_section') || 'ringkasan';
  if (initialUserSection && initialUserSection !== 'ringkasan') {
    switchSection(initialUserSection);
  }

  api('/auth/me').then(function () {
    $('api-status').classList.add('ok');
    $('api-status-text').textContent = 'API Terhubung';
  }).catch(function () {
    $('api-status-text').textContent = 'API tidak terhubung';
  });

  /* ---------- Peta & Rute Mapbox ---------- */
  function renderUserMap(focusActivity) {
    if (typeof L === 'undefined') {
      $('user-map').innerHTML = '<div class="loading">Peta tidak termuat (Leaflet CDN butuh internet).</div>';
      return;
    }
    if (!map) {
      map = L.map('user-map').setView([-0.9492, 100.3543], 12);
      var token = window.KAYUAH_USER.mapboxToken;
      var osmFallback = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
      });
      var esriSatellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '© Esri, Maxar, Earthstar Geographics',
        maxZoom: 19
      });
      var mbCustom = token ? L.tileLayer('https://api.mapbox.com/styles/v1/pirex/c1rm0b9glfmepntk9voqs5tjm/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(token), {
        attribution: '© Mapbox © OpenStreetMap contributors',
        maxNativeZoom: 19,
        maxZoom: 20
      }) : osmFallback;
      var mbSatellite = token ? L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/satellite-streets-v12/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(token), {
        attribution: '© Mapbox © Maxar © OpenStreetMap contributors',
        maxNativeZoom: 19,
        maxZoom: 20
      }) : esriSatellite;
      var mbStreets = token ? L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/streets-v12/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(token), {
        attribution: '© Mapbox © OpenStreetMap contributors',
        maxNativeZoom: 19,
        maxZoom: 20
      }) : osmFallback;
      var activeBaseLayer = null;
      var gmapsCtrlBtn = null;
      var currentStyle = localStorage.getItem('kayuah_map_style') || 'mapbox';
      if (currentStyle !== 'satellite') currentStyle = 'mapbox';

      function syncMapToggleUi() {
        var toggle = $('user-map-style-toggle');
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

      var toggleEl = $('user-map-style-toggle');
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

    mapLayer.clearLayers();
    var bounds = [];
    var sel = $('u-map-activity') ? $('u-map-activity').value : 'latest';
    var items = [];
    if (focusActivity) {
      items = [focusActivity];
      if ($('u-map-activity')) $('u-map-activity').value = String(focusActivity.id);
    } else if (sel === 'all') {
      items = allActivities;
    } else if (sel === 'latest') {
      items = allActivities.length ? [allActivities[0]] : [];
    } else {
      items = allActivities.filter(function (a) { return String(a.id) === sel; });
    }
    var palette = ['#D94F1E', '#1668B4', '#1E7A4C', '#9333EA', '#D97706'];
    items.forEach(function (a, i) {
      if (!a.route_points || a.route_points.length < 2) return;
      var color = items.length > 1 ? palette[i % palette.length] : '#D94F1E';
      var line = L.polyline(a.route_points, { color: color, weight: items.length > 1 ? 3.5 : 5, opacity: 0.88 })
        .bindPopup('<b>' + esc(a.title) + '</b><br>' + esc(labels[a.mode] || a.mode) + ' · ' + km(a.distance_km) + ' km · ' + dt(a.started_at));
      line.addTo(mapLayer);
      L.circleMarker(a.route_points[0], { radius: 6, color: '#fff', weight: 2, fillColor: '#2E7D4F', fillOpacity: 1 }).addTo(mapLayer);
      L.circleMarker(a.route_points[a.route_points.length - 1], { radius: 6, color: '#fff', weight: 2, fillColor: '#23201D', fillOpacity: 1 }).addTo(mapLayer);
      bounds = bounds.concat(a.route_points);
    });
    if (bounds.length) map.fitBounds(bounds, { padding: [32, 32] });
  }

  /* ---------- Drawer Detail ---------- */
  function routeSvg(points) {
    if (!points || points.length < 2) return '<p style="color:var(--muted)">Tidak ada titik rute.</p>';
    var lats = points.map(function (p) { return p[0]; });
    var lngs = points.map(function (p) { return p[1]; });
    var minLat = Math.min.apply(null, lats), maxLat = Math.max.apply(null, lats);
    var minLng = Math.min.apply(null, lngs), maxLng = Math.max.apply(null, lngs);
    var W = 360, H = 260, pad = 18;
    var sx = function (lng) { return pad + (lng - minLng) / Math.max(1e-9, maxLng - minLng) * (W - pad * 2); };
    var sy = function (lat) { return H - pad - (lat - minLat) / Math.max(1e-9, maxLat - minLat) * (H - pad * 2); };
    var d = points.map(function (p, i) { return (i ? 'L' : 'M') + sx(p[1]).toFixed(1) + ' ' + sy(p[0]).toFixed(1); }).join(' ');
    return '<svg viewBox="0 0 ' + W + ' ' + H + '" style="width:100%;background:#FBFAF7;border:1px solid var(--border);border-radius:12px">' +
      '<path d="' + d + '" fill="none" stroke="#D94F1E" stroke-width="3.5" stroke-linejoin="round" stroke-linecap="round"/>' +
      '<circle cx="' + sx(points[0][1]) + '" cy="' + sy(points[0][0]) + '" r="6" fill="#2E7D4F"/>' +
      '<circle cx="' + sx(points[points.length - 1][1]) + '" cy="' + sy(points[points.length - 1][0]) + '" r="6" fill="#23201D"/>' +
      '</svg>';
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
    var token = window.KAYUAH_USER.mapboxToken;
    var osmFallback = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap contributors',
      maxZoom: 19
    });
    var esriSatellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
      attribution: '© Esri, Maxar, Earthstar Geographics',
      maxZoom: 19
    });
    var mbCustom = token ? L.tileLayer('https://api.mapbox.com/styles/v1/pirex/c1rm0b9glfmepntk9voqs5tjm/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(token), {
      attribution: '© Mapbox © OpenStreetMap contributors',
      maxNativeZoom: 19,
      maxZoom: 20
    }) : osmFallback;
    var mbSatellite = token ? L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/satellite-streets-v12/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(token), {
      attribution: '© Mapbox © Maxar © OpenStreetMap contributors',
      maxNativeZoom: 19,
      maxZoom: 20
    }) : esriSatellite;
    var mbStreets = token ? L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/streets-v12/tiles/256/{z}/{x}/{y}@2x?access_token=' + encodeURIComponent(token), {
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
      '<div id="user-detail-map-style-toggle" style="display:flex;gap:.35rem">' +
      '<button type="button" class="btn small" data-map-style="mapbox" style="display:inline-flex;align-items:center;gap:.3rem"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>Mapbox</button>' +
      '<button type="button" class="btn small secondary" data-map-style="satellite" style="display:inline-flex;align-items:center;gap:.3rem"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>Satelit</button>' +
      '</div></div>' +
      '<div id="user-detail-map" style="height:260px;border-radius:12px;border:1px solid var(--border);overflow:hidden"></div>' +
      '<p class="sample-note" style="margin-top:.45rem">Garis rute dilihat dari atas · hijau = mulai, hitam = selesai.</p>';
  }

  function openDetail(a) {
    var drawer = $('drawer');
    drawer.classList.add('open');
    drawer.setAttribute('aria-hidden', 'false');
    $('drawer-content').innerHTML =
      '<span class="badge">' + esc(labels[a.mode] || a.mode) + '</span>' +
      '<h3>' + esc(a.title) + '</h3>' +
      '<div style="color:var(--muted)">' + dt(a.started_at) + '</div>' +
      '<div class="detail-grid">' +
      '<div class="stat"><div class="label">Jarak</div><div class="value">' + km(a.distance_km) + ' <small>km</small></div></div>' +
      '<div class="stat"><div class="label">Waktu</div><div class="value">' + dur(a.duration_seconds) + '</div></div>' +
      '<div class="stat"><div class="label">Kecepatan</div><div class="value">' + km(a.avg_speed_kmh) + ' <small>km/j</small></div></div>' +
      '<div class="stat"><div class="label">Kalori</div><div class="value">' + num(a.calories) + ' <small>kkal</small></div></div>' +
      '<div class="stat"><div class="label">Kenaikan elevasi</div><div class="value">' + num(a.elevation_gain_m) + ' <small>m</small></div></div>' +
      '<div class="stat"><div class="label">Sumber</div><div class="value" style="font-size:1.1rem">' + esc(a.source || 'manual') + '</div></div>' +
      '</div>' + detailMapHtml(a.route_points) +
      '<button class="btn" id="btn-focus-map" type="button" style="margin-top:.8rem">Lihat Rute di Peta</button>';
    renderDetailMap('user-detail-map', 'user-detail-map-style-toggle', a.route_points);
    $('btn-focus-map').addEventListener('click', function () {
      drawer.classList.remove('open');
      drawer.setAttribute('aria-hidden', 'true');
      switchSection('peta');
      renderUserMap(a);
    });
  }
  $('drawer-close').addEventListener('click', function () {
    $('drawer').classList.remove('open');
    $('drawer').setAttribute('aria-hidden', 'true');
  });

  function bindRows(root) {
    root.querySelectorAll('tr[data-idx]').forEach(function (tr) {
      tr.addEventListener('click', function () {
        var idx = Number(tr.getAttribute('data-idx'));
        if (allActivities[idx]) openDetail(allActivities[idx]);
      });
    });
  }

  function loadUserDashboard() {
    var mode = $('u-mode').value;
    var q = mode ? '?mode=' + encodeURIComponent(mode) : '';
    api('/activities/summary' + q).then(function (res) {
      var d = res.data;
      $('u-acts').textContent = num(d.total_activities);
      $('u-dist').innerHTML = km(d.total_distance_km) + ' <small>km</small>';
      $('u-dur').textContent = dur(d.total_duration_seconds);
      $('u-cal').innerHTML = num(d.total_calories) + ' <small>kkal</small>';
      $('u-badge-acts').textContent = num(d.total_activities);
      $('u-badge-acts').classList.toggle('hidden', !d.total_activities);
    });

    var listQ = mode ? '?per_page=100&mode=' + encodeURIComponent(mode) : '?per_page=100';
    api('/activities' + listQ).then(function (res) {
      allActivities = res.data || [];
      $('u-recent').innerHTML = allActivities.length ? allActivities.slice(0, 6).map(function (a, idx) {
        return '<tr data-idx="' + idx + '"><td><b>' + esc(a.title) + '</b></td>' +
          '<td><span class="badge">' + esc(labels[a.mode] || a.mode) + '</span></td>' +
          '<td>' + dt(a.started_at) + '</td><td>' + km(a.distance_km) + ' km</td><td>' + dur(a.duration_seconds) + '</td></tr>';
      }).join('') : '<tr><td colspan="5" class="loading">Belum ada aktivitas.</td></tr>';

      $('u-body').innerHTML = allActivities.length ? allActivities.map(function (a, idx) {
        return '<tr data-idx="' + idx + '"><td><b>' + esc(a.title) + '</b></td>' +
          '<td><span class="badge">' + esc(labels[a.mode] || a.mode) + '</span></td>' +
          '<td>' + dt(a.started_at) + '</td><td>' + km(a.distance_km) + ' km</td>' +
          '<td>' + dur(a.duration_seconds) + '</td><td>' + km(a.avg_speed_kmh) + ' km/j</td>' +
          '<td>' + num(a.calories) + '</td><td>' + num(a.elevation_gain_m) + ' m</td></tr>';
      }).join('') : '<tr><td colspan="8" class="loading">Belum ada aktivitas.</td></tr>';

      bindRows($('u-recent'));
      bindRows($('u-body'));
      var mapSel = $('u-map-activity');
      if (mapSel) {
        var prev = mapSel.value;
        mapSel.innerHTML = '<option value="latest">Rute terbaru</option><option value="all">Semua rute (' + allActivities.length + ')</option>' +
          allActivities.map(function (a) {
            return '<option value="' + a.id + '">' + esc(a.title) + ' (' + km(a.distance_km) + ' km)</option>';
          }).join('');
        if (prev) mapSel.value = prev;
        if (!mapSel.value) mapSel.value = 'latest';
      }
      if ($('section-peta').classList.contains('active')) renderUserMap();
    }).catch(function () {
      $('u-body').innerHTML = '<tr><td colspan="8" class="loading">Gagal memuat aktivitas dari API.</td></tr>';
    });
  }

  $('u-mode').addEventListener('change', loadUserDashboard);
  if ($('u-map-activity')) $('u-map-activity').addEventListener('change', function () { renderUserMap(); });
  loadUserDashboard();
})();
