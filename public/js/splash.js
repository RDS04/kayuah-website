/*
 * Animasi loading KAYUAH — sama persis dengan KayuahSplash (_SplashPainter) di APK:
 * - Gumpalan oranye dua lapis bergerak perlahan
 * - Tulisan KAYUAH tertidur ber-"z" di atas garis lantai oranye
 * - Pesepeda road bike (helm oranye, kacamata hitam, jersey oranye bergaris putih,
 *   roda berjari-jari dengan reflektor oranye) menggiling huruf sampai berdiri (Y & H oranye)
 * - Asap burnout lalu ngebut keluar kanan dengan garis kecepatan
 * - Teks memudar -> logo belah ketupat KAYUAH membesar dari tengah
 * - Progress bar + persentase (0% - 100%) di bagian bawah
 * Responsif penuh untuk layar mobile maupun desktop; ketuk untuk melewati.
 */
(function () {
  var DURATION = 3600;
  var ORANGE = '#D94F1E';
  var BLACK = '#171A17';
  var SKIN = '#A86E44';
  var SKIN_BACK = '#8A5835';
  var WORD = 'KAYUAH';

  function clamp(x, a, b) { return Math.max(a, Math.min(b, x)); }
  function seg(p, a, b) { return clamp((p - a) / (b - a), 0, 1); }
  function easeOutBack(x) {
    if (x <= 0) return 0;
    if (x >= 1) return 1;
    var c1 = 1.70158;
    var c3 = c1 + 1;
    return 1 + c3 * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2);
  }

  function drawBlobs(ctx, cx, cy, W, p) {
    for (var layer = 0; layer < 2; layer++) {
      var baseR = Math.min(W * (layer === 0 ? 0.46 : 0.40), layer === 0 ? 320 : 280);
      ctx.save();
      ctx.fillStyle = ORANGE;
      ctx.globalAlpha = layer === 0 ? 0.10 : 0.14;
      ctx.beginPath();
      for (var i = 0; i <= 60; i++) {
        var a = (i / 60) * Math.PI * 2;
        var wobble = 1 +
          0.10 * Math.sin(a * 3 + p * 6 + layer * 1.7) +
          0.06 * Math.sin(a * 5 - p * 4 + layer);
        var r = baseR * wobble;
        var px = cx + Math.cos(a) * r + layer * 14;
        var py = cy + Math.sin(a) * r * 0.82 - layer * 10;
        if (i === 0) ctx.moveTo(px, py); else ctx.lineTo(px, py);
      }
      ctx.closePath();
      ctx.fill();
      ctx.restore();
    }
  }

  function getLetterXs(W) {
    var w = Math.min(W * 0.78, 560);
    var start = (W - w) / 2;
    var xs = [];
    for (var i = 0; i < 6; i++) xs.push(start + w * (i + 0.5) / 6);
    return xs;
  }

  function getRiderX(W, p) {
    var xs = getLetterXs(W);
    var ride = seg(p, 0.02, 0.55);
    var exit = seg(p, 0.55, 0.67);
    var span = Math.min(W, 640);
    var startX = xs[0] - span * 0.30;
    var endX = xs[5] + span * 0.06;
    if (exit <= 0) return startX + (endX - startX) * ride;
    return endX + (W * 0.75) * Math.pow(exit, 2.35);
  }

  function drawLetters(ctx, cx, cy, W, H, p) {
    var fade = 1 - seg(p, 0.70, 0.78);
    if (fade <= 0) return;
    var xs = getLetterXs(W);
    var riderX = getRiderX(W, p);
    var baseY = cy + H * 0.10;
    var fontSize = clamp(W * 0.155, 42, 108);

    // Garis lantai oranye
    ctx.save();
    ctx.strokeStyle = ORANGE;
    ctx.globalAlpha = fade;
    ctx.lineWidth = 4;
    ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.moveTo(xs[0] - fontSize * 0.45, baseY + 8);
    ctx.lineTo(xs[5] + fontSize * 0.45, baseY + 8);
    ctx.stroke();
    ctx.restore();

    for (var i = 0; i < WORD.length; i++) {
      var awake = clamp((riderX - (xs[i] - fontSize * 0.4)) / (fontSize * 0.8), 0, 1);
      var isOrange = (i === 2 || i === 5);
      var color = isOrange ? ORANGE : BLACK;
      var alpha = (0.28 + 0.72 * awake) * fade;
      var squash = 0.14 + 0.86 * easeOutBack(awake);

      ctx.save();
      ctx.translate(xs[i], baseY);
      ctx.scale(1, squash);
      ctx.globalAlpha = alpha;
      ctx.fillStyle = color;
      ctx.font = '900 ' + fontSize + 'px "Segoe UI", system-ui, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'alphabetic';
      ctx.fillText(WORD[i], 0, -fontSize * 0.08);
      ctx.restore();

      if (awake < 0.1) {
        ctx.save();
        ctx.globalAlpha = 0.55 * fade;
        ctx.fillStyle = ORANGE;
        ctx.font = '700 ' + (fontSize * 0.28) + 'px "Segoe UI", system-ui, sans-serif';
        ctx.fillText('z', xs[i] + fontSize * 0.25, baseY - fontSize * 0.35);
        ctx.restore();
      }
    }
  }

  function drawSmoke(ctx, rearX, rearY, groundY, W, H, p) {
    var burn = seg(p, 0.52, 0.67);
    if (burn <= 0) return;
    for (var i = 0; i < 16; i++) {
      var t = clamp(burn * 1.4 - i / 16, 0, 1);
      if (t <= 0) continue;
      var px = rearX - t * Math.min(W, 560) * 0.16 - (i % 4) * 6;
      var py = groundY - t * H * 0.05 - (i % 3) * 7;
      ctx.save();
      ctx.globalAlpha = 0.30 * (1 - t);
      ctx.fillStyle = '#8C8C8C';
      ctx.beginPath();
      ctx.arc(px, py, 5 + t * 20, 0, Math.PI * 2);
      ctx.fill();
      ctx.restore();
    }
  }

  function drawCyclist(ctx, cx, cy, W, H, p) {
    var exit = seg(p, 0.55, 0.67);
    if (exit >= 1) return;
    var x = getRiderX(W, p);
    var groundY = cy + H * 0.10;
    var r = clamp(W * 0.064, 20, 42);
    var rearX = x - r * 2.1, rearY = groundY - r;
    var frontX = x + r * 0.5, frontY = groundY - r;
    var spin = p * 38 + exit * 28;

    drawSmoke(ctx, rearX, rearY, groundY, W, H, p);

    // Roda balap
    var hubs = [[rearX, rearY], [frontX, frontY]];
    for (var h = 0; h < hubs.length; h++) {
      var hx = hubs[h][0], hy = hubs[h][1];
      ctx.strokeStyle = BLACK; ctx.lineWidth = 4.2;
      ctx.beginPath(); ctx.arc(hx, hy, r, 0, Math.PI * 2); ctx.stroke();

      ctx.strokeStyle = '#E6E6E6'; ctx.lineWidth = 2.0;
      ctx.beginPath(); ctx.arc(hx, hy, r - 2.4, 0, Math.PI * 2); ctx.stroke();

      ctx.save();
      ctx.strokeStyle = BLACK; ctx.globalAlpha = 0.35; ctx.lineWidth = 1.2;
      for (var s = 0; s < 8; s++) {
        var a = spin + s * Math.PI / 4;
        ctx.beginPath();
        ctx.moveTo(hx, hy);
        ctx.lineTo(hx + Math.cos(a) * (r - 2), hy + Math.sin(a) * (r - 2));
        ctx.stroke();
      }
      ctx.restore();

      var refAngle = spin + 0.6;
      ctx.fillStyle = ORANGE;
      ctx.beginPath();
      ctx.arc(hx + Math.cos(refAngle) * (r * 0.66), hy + Math.sin(refAngle) * (r * 0.66), 2.6, 0, Math.PI * 2);
      ctx.fill();

      ctx.fillStyle = '#FFFFFF';
      ctx.beginPath(); ctx.arc(hx, hy, 2.8, 0, Math.PI * 2); ctx.fill();
    }

    var seatX = x - r * 1.25, seatY = groundY - r * 2.05;
    var crankX = x - r * 0.85, crankY = groundY - r * 0.95;
    var headTubeX = x + r * 0.12, headTubeY = groundY - r * 2.05;

    // Rantai
    ctx.strokeStyle = '#757575'; ctx.lineWidth = 1.6;
    ctx.beginPath(); ctx.moveTo(rearX, rearY + 2); ctx.lineTo(crankX, crankY + 4); ctx.stroke();

    // Rangka road bike oranye
    ctx.strokeStyle = ORANGE; ctx.lineWidth = 3.8; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
    ctx.beginPath();
    ctx.moveTo(rearX, rearY); ctx.lineTo(seatX, seatY);
    ctx.lineTo(headTubeX, headTubeY); ctx.lineTo(frontX, frontY);
    ctx.moveTo(crankX, crankY); ctx.lineTo(seatX, seatY);
    ctx.moveTo(crankX, crankY); ctx.lineTo(headTubeX, headTubeY);
    ctx.moveTo(rearX, rearY); ctx.lineTo(crankX, crankY);
    ctx.stroke();

    // Gir putih
    ctx.fillStyle = '#FFFFFF';
    ctx.beginPath(); ctx.arc(crankX, crankY, r * 0.28, 0, Math.PI * 2); ctx.fill();
    ctx.strokeStyle = '#BDBDBD'; ctx.lineWidth = 1.4;
    ctx.beginPath(); ctx.arc(crankX, crankY, r * 0.28, 0, Math.PI * 2); ctx.stroke();
    ctx.fillStyle = ORANGE;
    ctx.beginPath(); ctx.arc(crankX, crankY, 2.4, 0, Math.PI * 2); ctx.fill();

    // Dropbar
    var dropBarX = headTubeX + r * 0.18, dropBarY = headTubeY - r * 0.22;
    ctx.strokeStyle = ORANGE; ctx.lineWidth = 3;
    ctx.beginPath(); ctx.moveTo(headTubeX, headTubeY); ctx.lineTo(dropBarX, dropBarY); ctx.stroke();
    ctx.strokeStyle = BLACK; ctx.lineWidth = 3.4; ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.arc(dropBarX + r * 0.05, dropBarY + r * 0.18, r * 0.24, -Math.PI * 0.55, Math.PI * 0.60);
    ctx.stroke();

    function drawLeg(legIndex, legSkin) {
      var a = spin * 0.9 + legIndex * Math.PI;
      var fx = crankX + Math.cos(a) * r * 0.52;
      var fy = crankY + Math.sin(a) * r * 0.52;
      var hx = seatX - r * 0.15, hy = seatY - r * 0.22;
      var kx = (hx + fx) / 2 + r * 0.36;
      var ky = (hy + fy) / 2 - r * 0.18;

      ctx.strokeStyle = BLACK; ctx.lineWidth = r * 0.42; ctx.lineCap = 'round';
      ctx.beginPath(); ctx.moveTo(hx, hy); ctx.lineTo(kx, ky); ctx.stroke();

      ctx.strokeStyle = legSkin; ctx.lineWidth = r * 0.26;
      ctx.beginPath(); ctx.moveTo(kx, ky); ctx.lineTo(fx, fy); ctx.stroke();

      ctx.strokeStyle = BLACK; ctx.lineWidth = r * 0.22;
      ctx.beginPath(); ctx.moveTo(fx - r * 0.10, fy); ctx.lineTo(fx + r * 0.22, fy + r * 0.04); ctx.stroke();
    }

    drawLeg(1, SKIN_BACK);

    var hipX = seatX - r * 0.18, hipY = seatY - r * 0.26;
    ctx.fillStyle = BLACK;
    ctx.beginPath(); ctx.arc(hipX, hipY, r * 0.38, 0, Math.PI * 2); ctx.fill();

    // Jersey oranye + garis putih
    var shX = x - r * 0.08, shY = groundY - r * 3.10;
    ctx.strokeStyle = ORANGE; ctx.lineWidth = r * 0.72; ctx.lineCap = 'round';
    ctx.beginPath(); ctx.moveTo(hipX, hipY); ctx.lineTo(shX, shY); ctx.stroke();

    ctx.strokeStyle = '#FFFFFF'; ctx.lineWidth = r * 0.13;
    ctx.beginPath();
    ctx.moveTo(hipX + r * 0.04, hipY - r * 0.12);
    ctx.lineTo(shX - r * 0.10, shY - r * 0.02);
    ctx.stroke();

    drawLeg(0, SKIN);

    // Lengan
    var elX = (shX + dropBarX) / 2 - r * 0.05;
    var elY = (shY + dropBarY) / 2 + r * 0.12;
    ctx.strokeStyle = SKIN; ctx.lineWidth = r * 0.24; ctx.lineCap = 'round';
    ctx.beginPath(); ctx.moveTo(shX, shY); ctx.lineTo(elX, elY); ctx.lineTo(dropBarX + r * 0.14, dropBarY); ctx.stroke();

    ctx.strokeStyle = ORANGE; ctx.lineWidth = r * 0.34;
    ctx.beginPath();
    ctx.moveTo(shX, shY);
    ctx.lineTo(shX + (elX - shX) * 0.55, shY + (elY - shY) * 0.55);
    ctx.stroke();

    // Kepala + kacamata + helm
    var hdX = shX + r * 0.34, hdY = shY - r * 0.34;
    ctx.fillStyle = SKIN;
    ctx.beginPath(); ctx.arc(hdX, hdY, r * 0.36, 0, Math.PI * 2); ctx.fill();

    ctx.strokeStyle = BLACK; ctx.lineWidth = r * 0.14; ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.moveTo(hdX + r * 0.08, hdY - r * 0.04);
    ctx.lineTo(hdX + r * 0.38, hdY - r * 0.02);
    ctx.stroke();

    ctx.fillStyle = ORANGE;
    ctx.beginPath();
    ctx.moveTo(hdX - r * 0.04, hdY - r * 0.04);
    ctx.arc(hdX - r * 0.04, hdY - r * 0.04, r * 0.44, Math.PI * 0.92, Math.PI * 2.04);
    ctx.closePath();
    ctx.fill();

    if (exit > 0) {
      ctx.save();
      ctx.strokeStyle = ORANGE;
      ctx.globalAlpha = 0.7 * (1 - exit);
      ctx.lineWidth = 3;
      ctx.lineCap = 'round';
      for (var sl = 0; sl < 3; sl++) {
        var ly = groundY - r * (0.7 + sl * 0.8);
        ctx.beginPath();
        ctx.moveTo(rearX - r * 2.6, ly);
        ctx.lineTo(rearX - r * 1.2, ly);
        ctx.stroke();
      }
      ctx.restore();
    }
  }

  function drawLogo(ctx, cx, cy, p) {
    var t = easeOutBack(seg(p, 0.77, 0.92));
    if (t <= 0) return;
    var halfH = 56 * t;
    var halfW = halfH * 0.88;

    ctx.save();
    ctx.beginPath();
    ctx.moveTo(cx, cy - halfH);
    ctx.lineTo(cx + halfW, cy);
    ctx.lineTo(cx, cy + halfH);
    ctx.lineTo(cx - halfW, cy);
    ctx.closePath();
    ctx.fillStyle = ORANGE;
    ctx.fill();

    var inset = 6 * t;
    ctx.beginPath();
    ctx.moveTo(cx, cy - (halfH - inset));
    ctx.lineTo(cx + (halfW - inset), cy);
    ctx.lineTo(cx, cy + (halfH - inset));
    ctx.lineTo(cx - (halfW - inset), cy);
    ctx.closePath();
    ctx.strokeStyle = 'rgba(255,255,255,0.92)';
    ctx.lineWidth = 2.0 * t;
    ctx.stroke();

    // Sepeda putih di tengah logo
    var bw = halfW * 1.10;
    var bh = bw * 0.56;
    var left = cx - bw / 2, top = cy - bh / 2;
    var wr = bh * 0.34, wcy = top + bh - wr;
    var lwx = left + bw * 0.22, rwx = left + bw * 0.78;
    var seat = [left + bw * 0.38, top + bh * 0.34];
    var crank = [left + bw * 0.46, wcy];
    var head = [left + bw * 0.67, top + bh * 0.30];

    ctx.strokeStyle = '#FFFFFF';
    ctx.lineWidth = 2.6 * t;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.beginPath(); ctx.arc(lwx, wcy, wr, 0, Math.PI * 2); ctx.stroke();
    ctx.beginPath(); ctx.arc(rwx, wcy, wr, 0, Math.PI * 2); ctx.stroke();
    ctx.beginPath();
    ctx.moveTo(lwx, wcy); ctx.lineTo(seat[0], seat[1]);
    ctx.lineTo(head[0], head[1]); ctx.lineTo(rwx, wcy);
    ctx.moveTo(crank[0], crank[1]); ctx.lineTo(seat[0], seat[1]);
    ctx.moveTo(crank[0], crank[1]); ctx.lineTo(head[0], head[1]);
    ctx.moveTo(lwx, wcy); ctx.lineTo(crank[0], crank[1]);
    ctx.stroke();
    ctx.restore();
  }

  function drawProgress(ctx, W, H, p) {
    var w = Math.min(W * 0.42, 240);
    var x = (W - w) / 2;
    var y = H * 0.86;
    ctx.save();
    ctx.fillStyle = ORANGE;
    ctx.globalAlpha = 0.18;
    ctx.beginPath(); ctx.roundRect(x, y, w, 4, 2); ctx.fill();
    ctx.globalAlpha = 1;
    ctx.beginPath(); ctx.roundRect(x, y, w * p, 4, 2); ctx.fill();

    var pct = clamp(Math.round(p * 100), 0, 100);
    ctx.fillStyle = BLACK;
    ctx.font = '800 13px "Segoe UI", system-ui, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'top';
    ctx.fillText(pct + '%', W / 2, y + 10);
    ctx.restore();
  }

  window.playKayuhSplash = function (onDone) {
    var overlay = document.getElementById('splash');
    if (!overlay) { if (onDone) onDone(); return; }
    var canvas = overlay.querySelector('canvas');
    var ctx = canvas.getContext('2d');

    var W = 0, H = 0;
    function resize() {
      W = window.innerWidth || 390;
      H = window.innerHeight || 844;
      var dpr = Math.min(window.devicePixelRatio || 1, 2);
      canvas.width = W * dpr;
      canvas.height = H * dpr;
      canvas.style.width = W + 'px';
      canvas.style.height = H + 'px';
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
    resize();

    overlay.classList.remove('done');
    overlay.style.display = 'flex';

    var finished = false, start = null, raf = null;

    function finish() {
      if (finished) return;
      finished = true;
      cancelAnimationFrame(raf);
      window.removeEventListener('resize', resize);
      overlay.classList.add('done');
      setTimeout(function () { overlay.style.display = 'none'; }, 380);
      if (onDone) onDone();
    }
    overlay.onclick = finish;
    window.addEventListener('resize', resize);

    function frame(now) {
      if (finished) return;
      if (!start) start = now;
      var p = clamp((now - start) / DURATION, 0, 1);

      ctx.clearRect(0, 0, W, H);
      ctx.fillStyle = '#FFFFFF';
      ctx.fillRect(0, 0, W, H);

      var cx = W / 2, cy = H / 2;
      drawBlobs(ctx, cx, cy, W, p);
      drawLetters(ctx, cx, cy, W, H, p);
      drawCyclist(ctx, cx, cy, W, H, p);
      drawLogo(ctx, cx, cy, p);
      drawProgress(ctx, W, H, p);

      if (p >= 1) { finish(); return; }
      raf = requestAnimationFrame(frame);
    }
    raf = requestAnimationFrame(frame);
  };

  document.addEventListener('DOMContentLoaded', function () {
    var replay = document.getElementById('replay-splash');
    if (replay) replay.addEventListener('click', function () { window.playKayuhSplash(); });
    if (sessionStorage.getItem('kayuh_splash_seen')) {
      var overlay = document.getElementById('splash');
      if (overlay) overlay.style.display = 'none';
      return;
    }
    sessionStorage.setItem('kayuh_splash_seen', '1');
    window.playKayuhSplash();
  });
})();
