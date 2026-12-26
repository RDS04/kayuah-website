/*
 * Animasi loading KAYUAH — sama seperti splash aplikasi Flutter:
 * huruf KAYUAH rebah tidur ber-"z", pesepeda menggiling huruf sampai
 * berdiri (Y & H oranye), burnout berasap, ngebut keluar kanan,
 * teks memudar, logo belah ketupat membesar dari tengah.
 * Durasi ±3,6 detik, klik untuk melewati.
 */
(function () {
  var DURATION = 3600;
  var ORANGE = '#D94F1E', BLACK = '#23201D', PALE_ORANGE = '#F3B08C', PALE_BLACK = '#B9B2A6';

  function easeOut(x) { return 1 - Math.pow(1 - x, 3); }
  function clamp(x, a, b) { return Math.max(a, Math.min(b, x)); }

  function drawBlob(ctx, cx, cy, r, t, alpha, flip) {
    ctx.save();
    ctx.globalAlpha = alpha;
    ctx.fillStyle = '#FBE3D7';
    ctx.beginPath();
    for (var i = 0; i <= 40; i++) {
      var a = (i / 40) * Math.PI * 2;
      var wob = 1 + 0.10 * Math.sin(a * 3 + t * 0.9 * flip) + 0.06 * Math.sin(a * 5 - t * 0.6 * flip);
      var x = cx + Math.cos(a) * r * wob * 1.25;
      var y = cy + Math.sin(a) * r * wob * 0.72;
      if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
    }
    ctx.closePath(); ctx.fill(); ctx.restore();
  }

  function drawCyclist(ctx, x, y, t, speedLines) {
    ctx.save();
    ctx.translate(x, y);
    ctx.strokeStyle = BLACK; ctx.lineWidth = 4; ctx.lineCap = 'round';
    var wheelR = 17, rear = [-24, 0], front = [24, 0];
    // roda
    [rear, front].forEach(function (w) {
      ctx.beginPath(); ctx.arc(w[0], w[1], wheelR, 0, Math.PI * 2); ctx.stroke();
      for (var i = 0; i < 3; i++) {
        var a = t * 14 + i * Math.PI * 2 / 3;
        ctx.beginPath();
        ctx.moveTo(w[0], w[1]);
        ctx.lineTo(w[0] + Math.cos(a) * wheelR, w[1] + Math.sin(a) * wheelR);
        ctx.stroke();
      }
    });
    // rangka oranye
    ctx.strokeStyle = ORANGE; ctx.lineWidth = 4.5;
    ctx.beginPath();
    ctx.moveTo(rear[0], rear[1]); ctx.lineTo(-6, -24); ctx.lineTo(16, -22);
    ctx.lineTo(front[0], front[1]); ctx.moveTo(-6, -24); ctx.lineTo(2, -2);
    ctx.lineTo(rear[0], rear[1]); ctx.moveTo(2, -2); ctx.lineTo(16, -22);
    ctx.stroke();
    // pengendara
    ctx.strokeStyle = BLACK; ctx.lineWidth = 5;
    var pedal = t * 14;
    ctx.beginPath(); // badan condong
    ctx.moveTo(-8, -40); ctx.lineTo(8, -34); ctx.lineTo(17, -24);
    ctx.stroke();
    ctx.beginPath(); // kaki mengayuh
    ctx.moveTo(-8, -40); ctx.lineTo(2 + Math.cos(pedal) * 9, -12 + Math.sin(pedal) * 7);
    ctx.moveTo(-8, -40); ctx.lineTo(2 - Math.cos(pedal) * 9, -12 - Math.sin(pedal) * 7);
    ctx.stroke();
    ctx.fillStyle = BLACK;
    ctx.beginPath(); ctx.arc(2, -48, 8, 0, Math.PI * 2); ctx.fill(); // kepala
    ctx.fillStyle = ORANGE; // helm
    ctx.beginPath(); ctx.arc(2, -50, 8.5, Math.PI, Math.PI * 2); ctx.fill();
    if (speedLines) {
      ctx.strokeStyle = ORANGE; ctx.lineWidth = 3.5;
      for (var s = 0; s < 4; s++) {
        var ly = -44 + s * 13, len = 34 + (s % 2) * 22;
        ctx.beginPath(); ctx.moveTo(-52 - len, ly); ctx.lineTo(-52, ly); ctx.stroke();
      }
    }
    ctx.restore();
  }

  function drawDiamond(ctx, cx, cy, size, alpha) {
    ctx.save();
    ctx.globalAlpha = alpha;
    ctx.translate(cx, cy); ctx.rotate(Math.PI / 4);
    ctx.fillStyle = ORANGE;
    var r = size * 0.14;
    ctx.beginPath();
    ctx.roundRect(-size / 2, -size / 2, size, size, r);
    ctx.fill();
    ctx.rotate(-Math.PI / 4);
    // sepeda putih sederhana
    ctx.strokeStyle = '#fff'; ctx.lineWidth = size * 0.055; ctx.lineCap = 'round';
    var wr = size * 0.16, wy = size * 0.14;
    [-size * 0.22, size * 0.22].forEach(function (wx) {
      ctx.beginPath(); ctx.arc(wx, wy, wr, 0, Math.PI * 2); ctx.stroke();
    });
    ctx.beginPath();
    ctx.moveTo(-size * 0.22, wy); ctx.lineTo(-size * 0.05, -size * 0.12);
    ctx.lineTo(size * 0.15, -size * 0.10); ctx.lineTo(size * 0.22, wy);
    ctx.moveTo(-size * 0.05, -size * 0.12); ctx.lineTo(0, wy);
    ctx.stroke();
    ctx.restore();
  }

  window.playKayuhSplash = function (onDone) {
    var overlay = document.getElementById('splash');
    if (!overlay) { if (onDone) onDone(); return; }
    var canvas = overlay.querySelector('canvas');
    var ctx = canvas.getContext('2d');
    var W = 960, H = 540;
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = W * dpr; canvas.height = H * dpr;
    canvas.style.width = W + 'px'; canvas.style.height = H + 'px';
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    overlay.classList.remove('done');
    overlay.style.display = 'flex';

    var letters = 'KAYUAH'.split('');
    var letterW = 74, totalW = letterW * letters.length;
    var startX = (W - totalW) / 2, baseY = H / 2 + 46;
    var smoke = [];
    var finished = false, start = null, raf = null;

    function finish() {
      if (finished) return;
      finished = true;
      cancelAnimationFrame(raf);
      overlay.classList.add('done');
      setTimeout(function () { overlay.style.display = 'none'; }, 380);
      if (onDone) onDone();
    }
    overlay.onclick = finish;

    function frame(now) {
      if (finished) return;
      if (!start) start = now;
      var t = (now - start) / 1000;
      if (t >= DURATION / 1000) { finish(); return; }

      ctx.clearRect(0, 0, W, H);
      ctx.fillStyle = '#FFFFFF'; ctx.fillRect(0, 0, W, H);

      // blob oranye pucat dua lapis bergerak berlawanan
      drawBlob(ctx, W / 2 + Math.sin(t * 0.7) * 26, H / 2 - 6, 190, t, 0.85, 1);
      drawBlob(ctx, W / 2 - Math.sin(t * 0.55) * 34, H / 2 + 16, 150, t, 0.55, -1);
      // percikan kecil melayang
      ctx.fillStyle = '#F3B08C';
      for (var i = 0; i < 7; i++) {
        var sx = W / 2 + Math.sin(i * 2.4 + t * 0.8) * (230 + i * 14);
        var sy = H / 2 + Math.cos(i * 1.9 + t * 0.6) * 120;
        ctx.beginPath(); ctx.arc(sx, sy, 3 + (i % 3), 0, Math.PI * 2); ctx.fill();
      }

      // posisi pesepeda
      var rideStart = 0.35, rideEnd = 2.05, burnoutEnd = 2.4, exitEnd = 2.75;
      var endX = startX + totalW + 30;
      var cyclistX, showCyclist = true, speedLines = false, shake = 0;
      if (t < rideStart) cyclistX = startX - 170;
      else if (t < rideEnd) cyclistX = startX - 170 + easeOut((t - rideStart) / (rideEnd - rideStart)) * (endX - (startX - 170));
      else if (t < burnoutEnd) { cyclistX = endX; shake = Math.sin(t * 90) * 2.2; }
      else if (t < exitEnd) {
        var p = (t - burnoutEnd) / (exitEnd - burnoutEnd);
        cyclistX = endX + p * p * (W - endX + 220);
        speedLines = true;
      } else showCyclist = false;

      // asap burnout (tetap tertinggal lalu memudar)
      if (t >= rideEnd - 0.05 && t < exitEnd + 0.5 && smoke.length < 90) {
        for (var s2 = 0; s2 < 3; s2++) {
          smoke.push({ x: endX - 26 + Math.random() * 10, y: baseY + 8, r: 5 + Math.random() * 8, life: 1 });
        }
      }
      smoke = smoke.filter(function (p) { return p.life > 0; });
      smoke.forEach(function (p) {
        p.x -= 1.6; p.y -= 0.9; p.r += 0.55; p.life -= 0.016;
        ctx.save();
        ctx.globalAlpha = Math.max(0, p.life) * 0.4;
        ctx.fillStyle = '#9A938A';
        ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2); ctx.fill();
        ctx.restore();
      });

      // huruf KAYUAH: rebah tidur -> berdiri saat digiling
      var textAlpha = t < 2.5 ? 1 : clamp(1 - (t - 2.5) / 0.4, 0, 1);
      if (textAlpha > 0) {
        ctx.save();
        ctx.globalAlpha = textAlpha;
        ctx.font = '800 84px "Segoe UI", system-ui, sans-serif';
        ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic';
        letters.forEach(function (ch, idx) {
          var lx = startX + letterW * idx + letterW / 2;
          var stand = clamp((cyclistX + 24 - (lx - letterW / 2)) / letterW, 0, 1);
          stand = easeOut(stand);
          var isOrange = (ch === 'Y' || ch === 'H');
          ctx.save();
          ctx.translate(lx, baseY);
          ctx.rotate((1 - stand) * -1.25);              // rebah
          ctx.scale(1, 0.55 + 0.45 * stand);            // gepeng saat tidur
          ctx.fillStyle = stand > 0.5 ? (isOrange ? ORANGE : BLACK)
                                      : (isOrange ? PALE_ORANGE : PALE_BLACK);
          ctx.fillText(ch, 0, 0);
          ctx.restore();
          if (stand < 0.4 && t > 0.15) {                // zzz
            ctx.save();
            ctx.globalAlpha = textAlpha * (0.5 + 0.5 * Math.sin(t * 3 + idx));
            ctx.font = '700 20px "Segoe UI", sans-serif';
            ctx.fillStyle = '#B9B2A6';
            ctx.fillText('z', lx + 26, baseY - 74 - Math.sin(t * 2.4 + idx * 1.3) * 5);
            ctx.restore();
          }
        });
        ctx.restore();
      }

      if (showCyclist) drawCyclist(ctx, cyclistX, baseY + 16 + shake, t, speedLines);

      // logo belah ketupat membesar dari tengah
      if (t > 2.65) {
        var lp = easeOut(clamp((t - 2.65) / 0.65, 0, 1));
        drawDiamond(ctx, W / 2, H / 2 - 18, 30 + lp * 120, lp);
        ctx.save();
        ctx.globalAlpha = lp;
        ctx.font = '800 34px "Segoe UI", system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillStyle = BLACK;
        ctx.fillText('KAYUAH', W / 2, H / 2 + 108);
        ctx.restore();
      }

      // bar progres + persen
      var pct = Math.min(100, Math.round(t / (DURATION / 1000) * 100));
      var barW = 280, barX = (W - barW) / 2, barY = H - 64;
      ctx.fillStyle = '#EFE9E0';
      ctx.beginPath(); ctx.roundRect(barX, barY, barW, 6, 3); ctx.fill();
      ctx.fillStyle = ORANGE;
      ctx.beginPath(); ctx.roundRect(barX, barY, barW * pct / 100, 6, 3); ctx.fill();
      ctx.font = '600 14px "Segoe UI", sans-serif';
      ctx.textAlign = 'center'; ctx.fillStyle = '#6F6A63';
      ctx.fillText(pct + '%', W / 2, barY + 26);

      raf = requestAnimationFrame(frame);
    }
    raf = requestAnimationFrame(frame);
  };

  document.addEventListener('DOMContentLoaded', function () {
    if (document.getElementById('splash')) window.playKayuhSplash();
    var replay = document.getElementById('replay-splash');
    if (replay) replay.addEventListener('click', function () { window.playKayuhSplash(); });
  });
})();
