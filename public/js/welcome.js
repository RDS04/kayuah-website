    (function () {
      "use strict";
      var reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      var $ = function (s, c) { return (c || document).querySelector(s); };
      var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

      /* ---------- Toast ---------- */
      var toastTimer;
      function toast(msg) {
        var t = $("#toast"); t.textContent = msg; t.classList.add("show");
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { t.classList.remove("show"); }, 3400);
      }

      /* ---------- Mobile menu ---------- */
      var burger = $("#burger"), mobileMenu = $("#mobileMenu");
      burger.addEventListener("click", function () {
        var open = mobileMenu.classList.toggle("open");
        burger.setAttribute("aria-expanded", open ? "true" : "false");
        burger.textContent = open ? "✕" : "☰";
      });
      $$("a", mobileMenu).forEach(function (a) {
        a.addEventListener("click", function () {
          mobileMenu.classList.remove("open");
          burger.setAttribute("aria-expanded", "false"); burger.textContent = "☰";
        });
      });

      /* ---------- Reveal + counters ---------- */
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
          if (e.isIntersecting) { e.target.classList.add("in"); io.unobserve(e.target); }
        });
      }, { threshold: .12 });
      $$(".reveal").forEach(function (el) { io.observe(el); });

      $$(".count").forEach(function (el) {
        var to = parseInt(el.getAttribute("data-to"), 10);
        if (reduced) { el.textContent = to.toLocaleString("id-ID"); return; }
        var start = null;
        function tick(ts) {
          if (!start) start = ts;
          var p = Math.min((ts - start) / 1400, 1);
          el.textContent = Math.round(to * (1 - Math.pow(1 - p, 3))).toLocaleString("id-ID");
          if (p < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
      });

      /* ---------- Phone screens ---------- */
      var screens = $("#screens"), cur = 0;
      var tabs = $$(".phone-tabs button");
      function showScreen(i) {
        cur = Math.max(0, Math.min(2, i));
        screens.style.transform = "translateX(" + (-cur * 100) + "%)";
        tabs.forEach(function (t, j) { t.classList.toggle("on", j === cur); });
      }
      tabs.forEach(function (t) {
        t.addEventListener("click", function () { showScreen(parseInt(t.getAttribute("data-screen"), 10)); });
      });
      var startX = null;
      var phone = $("#phone");
      phone.addEventListener("pointerdown", function (e) { startX = e.clientX; });
      phone.addEventListener("pointerup", function (e) {
        if (startX === null) return;
        var dx = e.clientX - startX; startX = null;
        if (Math.abs(dx) > 42) showScreen(cur + (dx < 0 ? 1 : -1));
      });

      /* Mode picker */
      $$("#modes .mode").forEach(function (m) {
        m.addEventListener("click", function () {
          $$("#modes .mode").forEach(function (x) { x.classList.remove("on"); });
          m.classList.add("on");
          toast("Mode " + m.textContent.trim() + " dipilih (contoh tampilan).");
        });
      });
      $("#startBtn").addEventListener("click", function () {
        showScreen(1);
        toast("Mulai merekam — ini tampilan Rekam Rute contoh.");
      });

      /* Recording simulation */
      var recording = true, recSec = 38 * 60 + 12, recKm = 12.47;
      var recTime = $("#recTime"), recKmEl = $("#recKm"), recSpeed = $("#recSpeed");
      setInterval(function () {
        if (!recording || cur !== 1) return;
        recSec += 1; recKm += 0.0054;
        var m = Math.floor(recSec / 60), s = recSec % 60;
        recTime.textContent = m + ":" + (s < 10 ? "0" : "") + s;
        recKmEl.textContent = recKm.toFixed(2).replace(".", ",");
        recSpeed.textContent = (19 + Math.random() * 1.6).toFixed(1).replace(".", ",");
      }, 1000);
      var pauseBtn = $("#pauseBtn");
      pauseBtn.addEventListener("click", function () {
        recording = !recording;
        pauseBtn.textContent = recording ? "❚❚ Jeda" : "▶ Lanjut";
        toast(recording ? "Rekaman dilanjutkan (simulasi)." : "Rekaman dijeda — auto-pause bekerja seperti ini.");
      });
      $("#finishBtn").addEventListener("click", function () {
        showScreen(2);
        toast("Aktivitas tersimpan. Ini ringkasan statistik contohmu.");
      });

      /* Mini rings on Statistik screen */
      function miniRing(pct, color, label, value) {
        var r = 30, c = 2 * Math.PI * r, off = c * (1 - pct);
        return '<div class="ring-mini"><svg width="76" height="76" viewBox="0 0 76 76">' +
          '<circle cx="38" cy="38" r="' + r + '" fill="none" stroke="#E3E8E3" stroke-width="8"/>' +
          '<circle cx="38" cy="38" r="' + r + '" fill="none" stroke="' + color + '" stroke-width="8" stroke-dasharray="' + c.toFixed(0) + '" stroke-dashoffset="' + off.toFixed(0) + '" transform="rotate(-90 38 38)"/></svg>' +
          '<b>' + value + '</b><span>' + label + '</span></div>';
      }
      $("#miniRings").innerHTML =
        miniRing(.69, "#FF4D2D", "Kalori", "412 kcal") +
        miniRing(.72, "#8CE02C", "Langkah", "7.156") +
        miniRing(.53, "#25B5F5", "Waktu aktif", "64 mnt");

      /* ---------- Features ---------- */
      var ICONS = {
        route: '<path d="M6 19c6 0 4-6 8-8s4-5 4-6" stroke-linecap="round"/><circle cx="6" cy="19" r="2.4"/><circle cx="18" cy="5" r="2.4"/>',
        map: '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2ZM9 4v14M15 6v14" stroke-linejoin="round"/>',
        pause: '<circle cx="12" cy="12" r="9"/><path d="M10 8.5v7M14.5 8.5v7" stroke-linecap="round"/>',
        target: '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.4" fill="currentColor"/>',
        share: '<circle cx="6" cy="12" r="2.6"/><circle cx="17.5" cy="5.5" r="2.6"/><circle cx="17.5" cy="18.5" r="2.6"/><path d="m8.3 10.8 6.8-4M8.3 13.2l6.8 4"/>',
        chip: '<rect x="7" y="7" width="10" height="10"/><path d="M10 7V4M14 7V4M10 20v-3M14 20v-3M7 10H4M7 14H4M20 10h-3M20 14h-3" stroke-linecap="round"/>',
        modes: '<circle cx="5.5" cy="17" r="3.4"/><circle cx="18.5" cy="17" r="3.4"/><path d="M5.5 17 9 9h6l3.5 8M9 9 8 6H6.2"/>',
        dash: '<rect x="3" y="4" width="18" height="13"/><path d="M3 20h18M7 13v-3M11 13V8M15 13v-4" stroke-linecap="round"/>'
      };
      var FEATURES = [
        {
          icon: "route", color: "var(--orange)", title: "Rekam Rute Offline",
          short: "GPS merekam titik demi titik walau tanpa sinyal dan layar mati.",
          detail: "KAYUAH memakai layanan latar depan Android agar rekaman tidak terputus saat layar mati atau aplikasi lain dibuka. Titik GPS disimpan langsung di HP dan baru disinkronkan saat ada koneksi.",
          points: ["Rekaman berjalan di latar belakang dengan notifikasi aktif", "Titik akurasi rendah tetap dicatat, tidak membuat rute melompat lurus", "Data aman di penyimpanan lokal sampai kamu siap sinkron"]
        },
        {
          icon: "map", color: "var(--green)", title: "Peta Offline",
          short: "Unduh peta Padang sekali, tampilkan rute tanpa kuota.",
          detail: "Tile peta disimpan sebagai basis data lokal di HP. Jalan utama tampil oranye khas KAYUAH, air biru lembut, taman hijau — mudah dibaca sambil bergerak.",
          points: ["Area Padang dan sekitarnya siap diunduh", "Gaya peta tegas: jalan utama oranye #D94F1E", "Tidak ada biaya per tampilan peta"]
        },
        {
          icon: "pause", color: "var(--blue)", title: "Auto-Pause",
          short: "Berhenti di warung kopi? Waktu dan jarak ikut berhenti.",
          detail: "Saat kecepatan turun di bawah ambang, KAYUAH menjeda hitungan secara otomatis dan melanjutkannya begitu kamu bergerak lagi — titik rute tetap dicatat agar garis tidak terputus.",
          points: ["Kecepatan rata-rata tetap jujur", "Tidak ada garis lurus menyambung celah berhenti", "Bisa dimatikan untuk mode kendaraan"]
        },
        {
          icon: "target", color: "var(--orange)", title: "Statistik & Target Kalori",
          short: "Cincin kalori, langkah, dan waktu aktif — plus animasi pencapaian.",
          detail: "Tetapkan target kalori harianmu. Saat tercapai, layar diambil alih perayaan full-screen: konfeti, kembang api, lencana belah ketupat KAYUAH menghentak, dan angka kalori naik sampai target.",
          points: ["Tiga cincin: kalori, langkah, waktu aktif", "Animasi pencapaian ekstrem sekali per hari", "Riwayat mingguan dan bulanan yang jelas"]
        },
        {
          icon: "share", color: "var(--yellow)", title: "Bagikan Rute",
          short: "Ubah rute jadi gambar rapi untuk grup komunitasmu.",
          detail: "Selesai gowes, KAYUAH menyusun gambar berisi peta rute, jarak, waktu, dan kalori dengan identitas oranye KAYUAH — siap dibagikan ke WhatsApp atau media sosial.",
          points: ["Template gambar tegas dan profesional", "Peta rute, jarak, kecepatan, kalori dalam satu gambar", "Bagikan langsung dari layar detail aktivitas"]
        },
        {
          icon: "chip", color: "var(--green)", title: "JEJAK by Kayuah",
          short: "Perekam rute khusus di setang, sinkron via Bluetooth.",
          detail: "KAYUAH terhubung langsung dengan perangkat JEJAK by Kayuah: GPS dan microSD di perangkat, layar besar di setang, lalu data disinkronkan ke aplikasi lewat Bluetooth Low Energy.",
          points: ["Rekam tanpa menguras baterai HP", "Sinkronisasi BLE setelah perjalanan", "Peta offline di perangkat untuk navigasi"]
        },
        {
          icon: "modes", color: "var(--blue)", title: "Mode Kendaraan",
          short: "Sepeda, Lari, Jalan, Motor, dan Mobil dalam satu aplikasi.",
          detail: "Setiap mode punya ambang auto-pause dan perhitungan kalori yang sesuai. Satu aplikasi untuk gowes pagi, lari sore, sampai perjalanan motor akhir pekan.",
          points: ["Lima mode aktivitas", "Kalori dihitung per jenis aktivitas", "Ikon dan warna mode yang konsisten"]
        },
        {
          icon: "dash", color: "var(--orange)", title: "Dashboard Admin",
          short: "Pantau pengguna dan aktivitas dari web admin.",
          detail: "Admin dapat melihat ringkasan pengguna, aktivitas, dan data rute melalui dashboard web yang terhubung ke basis data yang sama dengan aplikasi.",
          points: ["Ringkasan pengguna dan aktivitas harian", "Kelola data rute dan akun", "Basis data bersama aplikasi dan web"]
        }
      ];
      var featGrid = $("#featGrid");
      FEATURES.forEach(function (f, i) {
        var b = document.createElement("button");
        b.className = "feat reveal";
        b.innerHTML =
          '<span class="feat-ic" style="background:' + f.color + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">' + ICONS[f.icon] + '</svg></span>' +
          '<h3>' + f.title + '</h3><p>' + f.short + '</p><span class="more">Lihat detail →</span>';
        b.addEventListener("click", function () { openFeature(i); });
        featGrid.appendChild(b);
        io.observe(b);
      });

      /* ---------- Modal ---------- */
      var modalBack = $("#modalBack"), modalBody = $("#modalBody");
      function openModal(html) {
        modalBody.innerHTML = html;
        modalBack.classList.add("open");
        var x = $("#modalX"); if (x) x.focus();
      }
      function closeModal() { modalBack.classList.remove("open"); }
      $("#modalX").addEventListener("click", closeModal);
      modalBack.addEventListener("click", function (e) { if (e.target === modalBack) closeModal(); });
      document.addEventListener("keydown", function (e) { if (e.key === "Escape") closeModal(); });

      function openFeature(i) {
        var f = FEATURES[i];
        openModal(
          '<span class="feat-ic" style="background:' + f.color + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">' + ICONS[f.icon] + '</svg></span>' +
          '<h3 id="modalTitle">' + f.title + '</h3><p>' + f.detail + '</p>' +
          '<ul>' + f.points.map(function (p) { return "<li>" + p + "</li>"; }).join("") + '</ul>' +
          '<a class="btn btn-orange" href="/unduh-apk" download="kayuah.apk">Unduh KAYUAH Gratis</a>'
        );
        bindOpenButtons(modalBody);
      }

      var MODALS = {
        unduh:
          '<span class="tag">Unduh aplikasi</span>' +
          '<h3 id="modalTitle">KAYUAH untuk Android</h3>' +
          '<p>Versi Android siap dipasang: rekam rute offline, peta Padang, dan target kalori harian. Ukuran unduhan ± 55 MB, Android 8.0 ke atas.</p>' +
          '<ul><li>Gratis, tanpa kartu kredit</li><li>Terhubung langsung ke akun web KAYUAH</li><li>Peta offline diunduh terpisah sesuai area</li></ul>' +
          '<a class="btn btn-orange" id="dlAppBtn" href="/unduh-apk" download="kayuah.apk">Unduh APK Sekarang</a>' +
          '<p style="margin-top:12px;font-size:.9rem">Izinkan pemasangan dari sumber tepercaya di Android bila diminta.</p>',
        premium:
          '<span class="tag">Premium · contoh</span>' +
          '<h3 id="modalTitle">KAYUAH Premium</h3>' +
          '<p>Paket Premium contoh seharga Rp19 ribu per bulan membuka peta seluruh Sumatera Barat, analisis lanjutan, sinkronisasi perangkat JEJAK by Kayuah, dan dashboard admin web.</p>' +
          '<ul><li>Batalkan kapan saja</li><li>Fitur inti tetap gratis selamanya</li><li>Harga masih contoh untuk preview</li></ul>' +
          '<button class="btn btn-orange" id="premiumBtn">Mulai Premium (Simulasi)</button>',
        login:
          '<span class="tag">Masuk</span>' +
          '<h3 id="modalTitle">Masuk ke KAYUAH</h3>' +
          '<p>Masuk untuk menyinkronkan rute dan statistikmu antarperangkat.</p>' +
          '<form id="loginForm">' +
          '<div class="field"><label for="loginEmail">Email</label><input id="loginEmail" type="email" placeholder="nama@@email.com" autocomplete="email" required></div>' +
          '<div class="field"><label for="loginPass">Kata sandi</label><input id="loginPass" type="password" placeholder="••••••••" autocomplete="current-password" required></div>' +
          '<button class="btn btn-orange" type="submit" style="margin-top:20px">Masuk (Simulasi)</button>' +
          '</form>' +
          '<p style="margin-top:12px;font-size:.9rem">Preview saja — data yang kamu ketik tidak dikirim ke mana pun.</p>'
      };
      function bindOpenButtons(scope) {
        $$("[data-open]", scope).forEach(function (b) {
          b.addEventListener("click", function () {
            var key = b.getAttribute("data-open");
            if (key === "unduh") {
              var a = document.createElement("a");
              a.href = "/unduh-apk";
              a.download = "kayuah.apk";
              document.body.appendChild(a);
              a.click();
              a.remove();
              toast("Mengunduh KAYUAH Android (kayuah.apk)…");
              return;
            }
            openModal(MODALS[key]);
            var dl = $("#dlAppBtn");
            if (dl) dl.addEventListener("click", function () {
              closeModal();
              toast("Mengunduh KAYUAH Android (kayuah.apk)…");
            });
            var pr = $("#premiumBtn");
            if (pr) pr.addEventListener("click", function () {
              closeModal();
              toast("Simulasi: Premium aktif. Selamat mengejar target, Bang!");
            });
            var form = $("#loginForm");
            if (form) form.addEventListener("submit", function (e) {
              e.preventDefault();
              closeModal();
              toast("Simulasi masuk berhasil. Selamat datang kembali di KAYUAH!");
            });
          });
        });
      }
      bindOpenButtons(document);

      // Tumpukan foto galeri landing page: geser manual / otomatis bergantian dari tumpukan
      var mapStack = $("#mapStack");
      if (mapStack) {
        var stackSlides = $$(".map-slide", mapStack);
        var stackBadge = $("#mapStackBadge");
        if (stackSlides.length > 1) {
          var currentTop = 0;
          var isAnimating = false;
          var autoTimer = null;

          function layoutStack() {
            var n = stackSlides.length;
            stackSlides.forEach(function (el, idx) {
              var rel = (idx - currentTop + n) % n;
              el.setAttribute("data-pos", rel === 0 ? "0" : rel === 1 ? "1" : "2");
            });
            if (stackBadge) stackBadge.textContent = (currentTop + 1) + " / " + n + " · Geser";
          }

          function advanceStack(dir) {
            if (isAnimating) return;
            isAnimating = true;
            var front = stackSlides[currentTop];
            var cls = dir < 0 ? "is-leaving-left" : "is-leaving-right";
            front.classList.add(cls);
            setTimeout(function () {
              front.classList.remove(cls);
              currentTop = (currentTop + 1) % stackSlides.length;
              layoutStack();
              isAnimating = false;
            }, 340);
          }

          function startAuto() {
            clearInterval(autoTimer);
            autoTimer = setInterval(function () { advanceStack(-1); }, 4500);
          }

          var dragStartX = null;
          mapStack.addEventListener("pointerdown", function (e) {
            dragStartX = e.clientX;
            clearInterval(autoTimer);
          });
          mapStack.addEventListener("pointerup", function (e) {
            if (dragStartX === null) return;
            var dx = e.clientX - dragStartX;
            dragStartX = null;
            if (Math.abs(dx) > 36) advanceStack(dx < 0 ? -1 : 1);
            else advanceStack(-1);
            startAuto();
          });
          mapStack.addEventListener("pointercancel", function () {
            dragStartX = null;
            startAuto();
          });

          layoutStack();
          startAuto();
        } else if (stackSlides.length === 1) {
          stackSlides[0].setAttribute("data-pos", "0");
        }
      }

      /* ---------- Map download simulation ---------- */
      var AREAS = [
        { name: "Kota Padang", desc: "Pantai Padang, Khatib Sulaiman, Tunggul Hitam, Lubuk Begalung", size: 48 },
        { name: "Padang – Bukittinggi", desc: "Jalur Lembah Anai sampai Bukittinggi", size: 126 },
        { name: "Sumatera Barat", desc: "Seluruh provinsi, termasuk Solok, Payakumbuh, Pesisir Selatan", size: 342 }
      ];
      var areaList = $("#areaList"), selArea = 0;
      AREAS.forEach(function (a, i) {
        var b = document.createElement("button");
        b.className = "area" + (i === 0 ? " on" : "");
        b.setAttribute("role", "radio");
        b.setAttribute("aria-checked", i === 0 ? "true" : "false");
        b.innerHTML = '<span class="radio"></span><span><b>' + a.name + '</b><span>' + a.desc + ' <span class="contoh">contoh</span></span></span><span class="size">' + a.size + ' MB</span>';
        b.addEventListener("click", function () {
          selArea = i;
          $$(".area", areaList).forEach(function (x, j) {
            x.classList.toggle("on", j === i);
            x.setAttribute("aria-checked", j === i ? "true" : "false");
          });
          resetDownload();
        });
        areaList.appendChild(b);
      });
      var dlBtn = $("#dlBtn"), dlBtnText = $("#dlBtnText"),
        progressWrap = $("#progressWrap"), progressBar = $("#progressBar"),
        progressText = $("#progressText"), progressPct = $("#progressPct"),
        dlStatus = $("#dlStatus"), dlTimer = null, dlDone = false;
      function resetDownload() {
        clearInterval(dlTimer); dlTimer = null; dlDone = false;
        progressWrap.classList.remove("show");
        progressBar.style.width = "0%";
        dlStatus.textContent = "";
        dlBtnText.textContent = "Unduh Peta " + AREAS[selArea].name + " (Simulasi)";
      }
      resetDownload();
      dlBtn.addEventListener("click", function () {
        if (dlTimer) { /* cancel */
          clearInterval(dlTimer); dlTimer = null;
          dlStatus.textContent = "Unduhan dibatalkan. Kamu bisa mulai lagi kapan saja.";
          dlStatus.style.color = "var(--orange)";
          dlBtnText.textContent = "Unduh Peta " + AREAS[selArea].name + " (Simulasi)";
          return;
        }
        if (dlDone) {
          toast("Peta " + AREAS[selArea].name + " sudah terunduh (simulasi) dan siap dipakai offline.");
          return;
        }
        var total = AREAS[selArea].size, done = 0;
        progressWrap.classList.add("show");
        dlStatus.textContent = "";
        dlBtnText.textContent = "Batalkan Unduhan";
        dlTimer = setInterval(function () {
          done = Math.min(total, done + total / 26 + Math.random() * total / 40);
          var pct = Math.round(done / total * 100);
          progressBar.style.width = pct + "%";
          progressText.textContent = done.toFixed(0) + " MB dari " + total + " MB";
          progressPct.textContent = pct + "%";
          if (done >= total) {
            clearInterval(dlTimer); dlTimer = null; dlDone = true;
            dlStatus.style.color = "var(--green)";
            dlStatus.textContent = "✓ Peta " + AREAS[selArea].name + " tersimpan. Sekarang rute di area ini tampil dan terekam tanpa sinyal.";
            dlBtnText.textContent = "Peta Terunduh ✓";
            toast("Simulasi selesai: peta " + AREAS[selArea].name + " siap offline.");
          }
        }, 130);
      });

      /* ---------- Kartu Kesehatan + animasi pencapaian ---------- */
      var TARGET = 600, STEP_TARGET = 10000, TIME_TARGET = 120;
      var calRing = $("#calRing"), stepRing = $("#stepRing"), timeRing = $("#timeRing"),
        calNum = $("#calNum"), stepNum = $("#stepNum"), timeNum = $("#timeNum"),
        snackCount = $("#snackCount"), jedaLabel = $("#jedaLabel"),
        calPct = $("#calPct"), slider = $("#calSlider"), sliderVal = $("#calSliderVal"),
        banner = $("#targetBanner");
      var celebrated = false;

      /* Cincin mini tujuh hari (Senin–Minggu, contoh); hari ini mengikuti slider */
      var DAY_DATA = [
        { dow: "Sen", num: "22", f: [.82, .74, .61] },
        { dow: "Sel", num: "23", f: [.69, .72, .53], today: true },
        { dow: "Rab", num: "24", f: [.45, .58, .40] },
        { dow: "Kam", num: "25", f: [1, .91, .83] },
        { dow: "Jum", num: "26", f: [.63, .69, .57] },
        { dow: "Sab", num: "27", f: [.94, .88, .76] },
        { dow: "Min", num: "28", f: [.38, .44, .31] }
      ];
      var RING_COLORS = ["#FF4D2D", "#8CE02C", "#25B5F5"];
      function dayRingSVG(f) {
        var radii = [15.5, 10.8, 6.1], out = '<svg viewBox="0 0 38 38" aria-hidden="true">';
        for (var i = 0; i < 3; i++) {
          var c = 2 * Math.PI * radii[i];
          out += '<circle cx="19" cy="19" r="' + radii[i] + '" fill="none" stroke="#E9EDEA" stroke-width="3.6"/>' +
            '<circle class="day-prog" cx="19" cy="19" r="' + radii[i] + '" fill="none" stroke="' + RING_COLORS[i] +
            '" stroke-width="3.6" stroke-linecap="round" stroke-dasharray="' + c.toFixed(1) +
            '" stroke-dashoffset="' + (c * (1 - Math.min(f[i], 1))).toFixed(1) + '" transform="rotate(-90 19 19)"/>';
        }
        return out + "</svg>";
      }
      var dayRingsEl = $("#dayRings");
      dayRingsEl.innerHTML = DAY_DATA.map(function (d) {
        return '<div class="day-ring' + (d.today ? " today" : "") + '"><span class="dow">' + d.dow + "</span>" +
          dayRingSVG(d.f) + '<span class="dnum">' + d.num + "</span></div>";
      }).join("");
      var todayProgs = $$(".day-ring.today .day-prog", dayRingsEl);
      function setTodayRings(fracs) {
        var radii = [15.5, 10.8, 6.1];
        todayProgs.forEach(function (el, i) {
          var c = 2 * Math.PI * radii[i];
          el.setAttribute("stroke-dashoffset", (c * (1 - Math.min(fracs[i], 1))).toFixed(1));
        });
      }

      function setCalorie(v, fromSlider) {
        v = Math.max(0, Math.min(800, v));
        var steps = Math.min(STEP_TARGET, Math.round(1800 + v * 13));
        var minutes = Math.min(TIME_TARGET, Math.round(10 + v * 0.13));
        var fracs = [v / TARGET, steps / STEP_TARGET, minutes / TIME_TARGET];
        calRing.style.strokeDashoffset = (100 * (1 - Math.min(fracs[0], 1))).toFixed(1);
        stepRing.style.strokeDashoffset = (100 * (1 - Math.min(fracs[1], 1))).toFixed(1);
        timeRing.style.strokeDashoffset = (100 * (1 - Math.min(fracs[2], 1))).toFixed(1);
        calNum.textContent = Math.round(v).toLocaleString("id-ID");
        stepNum.textContent = steps.toLocaleString("id-ID");
        timeNum.textContent = minutes;
        snackCount.textContent = "x" + Math.floor(v / 150);
        jedaLabel.textContent = "Jeda aktif (" + Math.floor(minutes / 60) + " jam)";
        calPct.textContent = "· " + Math.round(v / TARGET * 100) + "% target";
        sliderVal.textContent = Math.round(v) + " kcal";
        if (!fromSlider) slider.value = v;
        setTodayRings(fracs);
        if (v >= TARGET) {
          banner.classList.add("show");
          if (!celebrated) { celebrated = true; celebrate(); }
        } else {
          banner.classList.remove("show");
          celebrated = false;
        }
      }

      /* --- Overlay pencapaian ekstrem --- */
      var achieve = $("#achieve"), achieveCanvas = $("#achieveCanvas"),
        achieveCount = $("#achieveCount"), mantapBtn = $("#mantapBtn");
      var achieveTitle = $("#achieveTitle");
      achieveTitle.innerHTML = achieveTitle.textContent.split("").map(function (ch, i) {
        if (ch === " ") return "<br aria-hidden=\"true\">";
        var color = i < 6 ? "#FFFFFF" : (i < 14 ? "#F2B705" : "#FF6B2E");
        return '<span class="lt" style="--i:' + i + ';color:' + color + '" aria-hidden="true">' + ch + "</span>";
      }).join("");

      var fxCtx = achieveCanvas.getContext("2d");
      var fxParts = [], fxRaf = null, fxStart = 0, fxTimers = [];
      var FX_COLORS = ["#D94F1E", "#FF4D2D", "#F2B705", "#1E7A4C", "#8CE02C", "#1668B4", "#25B5F5", "#FFFFFF"];
      function fxResize() {
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        achieveCanvas.width = window.innerWidth * dpr;
        achieveCanvas.height = window.innerHeight * dpr;
        fxCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
      }
      function fxConfetti(x, y, count, power, spread, baseAngle) {
        for (var i = 0; i < count; i++) {
          var a = baseAngle + (Math.random() - 0.5) * spread;
          var sp = power * (0.35 + Math.random() * 0.85);
          fxParts.push({
            kind: "confetti", x: x, y: y,
            vx: Math.cos(a) * sp, vy: Math.sin(a) * sp,
            w: 5 + Math.random() * 7, h: 8 + Math.random() * 9,
            rot: Math.random() * Math.PI * 2, vr: (Math.random() - 0.5) * 0.35,
            color: FX_COLORS[(Math.random() * FX_COLORS.length) | 0],
            circle: Math.random() < 0.3, life: 1, decay: 0.0035 + Math.random() * 0.003
          });
        }
      }
      function fxRain(count) {
        var W = window.innerWidth;
        for (var i = 0; i < count; i++) {
          fxParts.push({
            kind: "confetti", x: Math.random() * W, y: -20 - Math.random() * 140,
            vx: (Math.random() - 0.5) * 1.6, vy: 2 + Math.random() * 2.6,
            w: 5 + Math.random() * 7, h: 8 + Math.random() * 9,
            rot: Math.random() * Math.PI * 2, vr: (Math.random() - 0.5) * 0.3,
            color: FX_COLORS[(Math.random() * FX_COLORS.length) | 0],
            circle: Math.random() < 0.3, life: 1, decay: 0.0016 + Math.random() * 0.0016
          });
        }
      }
      function fxFirework(x, y) {
        var color = FX_COLORS[(Math.random() * FX_COLORS.length) | 0];
        for (var i = 0; i < 64; i++) {
          var a = (i / 64) * Math.PI * 2 + Math.random() * 0.12;
          var sp = 2.2 + Math.random() * 4.6;
          fxParts.push({
            kind: "spark", x: x, y: y, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp,
            color: Math.random() < 0.35 ? "#FFFFFF" : color,
            life: 1, decay: 0.011 + Math.random() * 0.01
          });
        }
      }
      function fxRocket(x) {
        fxParts.push({
          kind: "rocket", x: x, y: window.innerHeight + 10,
          vx: (Math.random() - 0.5) * 1.4, vy: -(11 + Math.random() * 3.5),
          targetY: window.innerHeight * (0.16 + Math.random() * 0.3),
          color: FX_COLORS[(Math.random() * FX_COLORS.length) | 0], life: 1, decay: 0
        });
      }
      function fxTick(now) {
        var W = window.innerWidth, H = window.innerHeight;
        fxCtx.clearRect(0, 0, W, H);
        /* hujan konfeti selama 4,4 detik pertama */
        if (now - fxStart < 4400 && Math.random() < 0.8) fxRain(3);
        fxParts = fxParts.filter(function (p) { return p.life > 0 && p.y < H + 40; });
        fxParts.forEach(function (p) {
          if (p.kind === "rocket") {
            p.x += p.vx; p.y += p.vy; p.vy += 0.16;
            fxCtx.globalAlpha = 1; fxCtx.fillStyle = "#FFD97A";
            fxCtx.beginPath(); fxCtx.arc(p.x, p.y, 3, 0, Math.PI * 2); fxCtx.fill();
            if (p.vy > -2.2 || p.y <= p.targetY) { p.life = 0; fxFirework(p.x, p.y); }
            return;
          }
          if (p.kind === "spark") {
            p.vx *= 0.985; p.vy = p.vy * 0.985 + 0.045;
            p.x += p.vx; p.y += p.vy; p.life -= p.decay;
            fxCtx.globalAlpha = Math.max(p.life, 0);
            fxCtx.fillStyle = p.color;
            fxCtx.beginPath(); fxCtx.arc(p.x, p.y, 2.4, 0, Math.PI * 2); fxCtx.fill();
            return;
          }
          p.vx *= 0.99; p.vy = Math.min(p.vy + 0.14, 5.2);
          p.x += p.vx + Math.sin((now / 280) + p.rot) * 0.7;
          p.y += p.vy; p.rot += p.vr; p.life -= p.decay;
          fxCtx.save();
          fxCtx.translate(p.x, p.y); fxCtx.rotate(p.rot);
          fxCtx.globalAlpha = Math.max(Math.min(p.life, 1), 0);
          fxCtx.fillStyle = p.color;
          if (p.circle) { fxCtx.beginPath(); fxCtx.arc(0, 0, p.w / 2, 0, Math.PI * 2); fxCtx.fill(); }
          else fxCtx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
          fxCtx.restore();
        });
        fxCtx.globalAlpha = 1;
        if (achieve.classList.contains("open") && now - fxStart < 9000) {
          fxRaf = requestAnimationFrame(fxTick);
        } else {
          fxRaf = null; fxCtx.clearRect(0, 0, W, H);
        }
      }
      function celebrate() {
        if (reduced) return; /* kurangi gerak: banner saja */
        fxResize();
        fxParts = [];
        fxTimers.forEach(clearTimeout); fxTimers = [];
        achieve.classList.add("open");
        achieve.setAttribute("aria-hidden", "false");
        document.body.style.overflow = "hidden";
        var W = window.innerWidth, H = window.innerHeight;
        /* ledakan tengah + meriam kiri-kanan + kembang api beruntun */
        fxConfetti(W / 2, H * 0.4, 190, 13, Math.PI * 2, 0);
        fxTimers.push(setTimeout(function () { fxConfetti(10, H * 0.92, 110, 15, 1.15, -Math.PI / 3.4); }, 220));
        fxTimers.push(setTimeout(function () { fxConfetti(W - 10, H * 0.92, 110, 15, 1.15, -Math.PI + Math.PI / 3.4); }, 420));
        fxTimers.push(setTimeout(function () { fxConfetti(W / 2, H * 0.4, 120, 10, Math.PI * 2, 0); }, 950));
        [350, 850, 1400, 2000, 2700, 3500, 4400, 5400].forEach(function (t, i) {
          fxTimers.push(setTimeout(function () {
            fxRocket(W * (0.16 + 0.68 * ((i * 37) % 10) / 10));
          }, t));
        });
        fxStart = performance.now();
        if (fxRaf) cancelAnimationFrame(fxRaf);
        fxRaf = requestAnimationFrame(fxTick);
        /* angka kalori menghitung naik sampai target */
        var t0 = null;
        function countStep(ts) {
          if (!t0) t0 = ts;
          var p = Math.min((ts - t0) / 1500, 1);
          achieveCount.textContent = Math.round(TARGET * (1 - Math.pow(1 - p, 3))).toLocaleString("id-ID");
          if (p < 1 && achieve.classList.contains("open")) requestAnimationFrame(countStep);
        }
        achieveCount.textContent = "0";
        requestAnimationFrame(countStep);
        fxTimers.push(setTimeout(function () {
          if (achieve.classList.contains("open")) mantapBtn.focus();
        }, 2050));
      }
      function closeAchieve() {
        achieve.classList.remove("open");
        achieve.setAttribute("aria-hidden", "true");
        document.body.style.overflow = "";
        fxTimers.forEach(clearTimeout); fxTimers = [];
        fxParts = [];
        if (fxRaf) { cancelAnimationFrame(fxRaf); fxRaf = null; }
        $("#reachBtn").focus();
      }
      mantapBtn.addEventListener("click", closeAchieve);
      document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && achieve.classList.contains("open")) closeAchieve();
      });
      window.addEventListener("resize", function () {
        if (achieve.classList.contains("open")) fxResize();
      });

      slider.addEventListener("input", function () { setCalorie(parseInt(slider.value, 10), true); });
      $("#reachBtn").addEventListener("click", function () {
        var from = parseInt(slider.value, 10);
        if (reduced) { setCalorie(TARGET); return; }
        if (from >= TARGET) { setCalorie(412); from = 412; }
        var t0 = null;
        function step(ts) {
          if (!t0) t0 = ts;
          var p = Math.min((ts - t0) / 900, 1);
          setCalorie(from + (TARGET - from) * (1 - Math.pow(1 - p, 3)));
          if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
      });
      $("#resetCalBtn").addEventListener("click", function () { setCalorie(412); });
      $("#hcPlusBtn").addEventListener("click", function () {
        document.getElementById("atas").scrollIntoView({ behavior: reduced ? "auto" : "smooth" });
        showScreen(1);
        toast("Mulai Rekam Rute — ini tampilan contohnya di mockup HP.");
      });
      $("#jedaBtn").addEventListener("click", function () {
        toast("Di aplikasi, baris ini membuka pengaturan target waktu aktif.");
      });
      setCalorie(412);

      /* ---------- Perangkat Kayuah ---------- */
      var devSec = $("#perangkat"), devStage = $("#deviceStage"), devInner = $("#deviceInner");
      var devAngle = 0, devSide = "front";
      var frontBtn = $("#devFrontBtn"), backBtn = $("#devBackBtn");
      function applyAngle() {
        devInner.style.transform = "rotateY(" + devAngle + "deg)";
        var norm = ((devAngle % 360) + 360) % 360;
        devSide = (norm > 90 && norm < 270) ? "back" : "front";
        frontBtn.classList.toggle("on", devSide === "front");
        backBtn.classList.toggle("on", devSide === "back");
        $$(".hotspot", devStage).forEach(function (h) {
          var side = HOTSPOTS[h.getAttribute("data-hot")].side;
          h.classList.toggle("hide", side !== "both" && side !== devSide);
        });
      }
      function spinTo(side) {
        var base = Math.round(devAngle / 360) * 360;
        devAngle = base + (side === "back" ? 180 : 0);
        if (Math.abs(devAngle - (base + (devSide === "back" ? 180 : 0))) > 180) devAngle += (side === "back" ? -360 : 360);
        applyAngle();
      }
      frontBtn.addEventListener("click", function () { spinTo("front"); });
      backBtn.addEventListener("click", function () { spinTo("back"); });

      var dragStartX = null, dragStartAngle = 0, dragMoved = false;
      devStage.addEventListener("pointerdown", function (e) {
        if (e.target.closest(".hotspot, .stage-controls, .dev-btn")) return;
        dragStartX = e.clientX; dragStartAngle = devAngle; dragMoved = false;
        devStage.classList.add("dragging");
        devStage.setPointerCapture(e.pointerId);
      });
      devStage.addEventListener("pointermove", function (e) {
        if (dragStartX === null) return;
        var dx = e.clientX - dragStartX;
        if (Math.abs(dx) > 4) dragMoved = true;
        devAngle = dragStartAngle + dx * 0.55;
        applyAngle();
      });
      function endDrag() {
        if (dragStartX === null) return;
        dragStartX = null;
        devStage.classList.remove("dragging");
        devAngle = Math.round(devAngle / 180) * 180;
        applyAngle();
      }
      devStage.addEventListener("pointerup", endDrag);
      devStage.addEventListener("pointercancel", endDrag);

      var HOTSPOTS = {
        layar: {
          side: "front", title: "Layar peta offline",
          desc: "Layar portrait 3,5 inci menampilkan peta offline area Padang dengan rute oranye, panah arah, dan petunjuk belokan seperti \u201CKemudian, belok ke Gg. Mangga\u201D. Jarak, kecepatan, dan waktu tampil besar di bawahnya \u2014 terbaca sekilas sambil gowes."
        },
        gps: {
          side: "front", title: "GPS NEO-M8N",
          desc: "Modul GPS NEO-M8N di dalam casing mengunci posisi dari satelit, jadi rute tetap terekam titik demi titik walau sinyal seluler hilang. LED hijau menyala saat posisi sudah terkunci."
        },
        microsd: {
          side: "back", title: "microSD penyimpan rute",
          desc: "Setiap perjalanan disimpan sebagai berkas rute di kartu microSD di dalam perangkat. Peta offline area Padang juga disimpan di sini, siap ditampilkan tanpa kuota."
        },
        bluetooth: {
          side: "back", title: "Bluetooth sync ke aplikasi",
          desc: "Selesai gowes, perangkat menyinkronkan rute ke aplikasi KAYUAH lewat Bluetooth Low Energy. Statistik, target kalori, dan gambar bagikan rute muncul di HP tanpa kabel."
        },
        baterai: {
          side: "back", title: "Baterai 18650",
          desc: "Sel baterai 18650 yang bisa diganti memberi daya untuk perekaman berjam-jam, jadi baterai HP tetap utuh untuk keperluan lain selama perjalanan."
        },
        bracket: {
          side: "both", title: "Bracket setang",
          desc: "Bracket lurus mengunci perangkat tepat di tengah setang, sejajar pandangan mata. Casing oranye dengan sisi bersih tanpa lubang dan tanpa kabel warna-warni \u2014 rapi seperti logo KAYUAH."
        }
      };
      var hotTitle = $("#hotTitle"), hotDesc = $("#hotDesc");
      function selectHotspot(key, flip) {
        var h = HOTSPOTS[key];
        if (!h) return;
        hotTitle.textContent = h.title;
        hotDesc.textContent = h.desc;
        $$(".hotspot", devStage).forEach(function (el) {
          el.classList.toggle("on", el.getAttribute("data-hot") === key);
        });
        $$("#hotChips button").forEach(function (el) {
          el.classList.toggle("on", el.getAttribute("data-hot") === key);
        });
        if (flip && h.side !== "both" && h.side !== devSide) spinTo(h.side);
      }
      $$(".hotspot", devStage).forEach(function (el) {
        el.addEventListener("click", function () { selectHotspot(el.getAttribute("data-hot"), false); });
      });
      $$("#hotChips button").forEach(function (el) {
        el.addEventListener("click", function () { selectHotspot(el.getAttribute("data-hot"), true); });
      });
      applyAngle();

      /* Tombol fisik perangkat */
      var devRecording = false;
      var devBtnRec = $("#devBtnRec"), devBtnPage = $("#devBtnPage"), devBtnMenu = $("#devBtnMenu");
      if (devBtnRec) {
        devBtnRec.addEventListener("click", function () {
          devRecording = !devRecording;
          devSec.classList.toggle("recording", devRecording);
          if ($("#devRecChip")) $("#devRecChip").textContent = devRecording ? "\u25CF MEREKAM" : "\u25CF SIAP";
          this.innerHTML = devRecording ? "\u25A0 STOP" : "\u25CF REKAM";
          toast(devRecording ? "Perangkat mulai merekam rute (simulasi)." : "Rekaman berhenti dan tersimpan di microSD (simulasi).");
        });
      }
      if (devBtnPage) {
        devBtnPage.addEventListener("click", function () {
          toast("Tombol HALAMAN: berganti tampilan peta, data, dan statistik (simulasi).");
        });
      }
      if (devBtnMenu) {
        devBtnMenu.addEventListener("click", function () {
          toast("Tombol MENU: pengaturan perangkat dan sinkronisasi (simulasi).");
        });
      }

      /* Simulasi hubungkan */
      var connectBtn = $("#connectBtn"), connectStatus = $("#connectStatus"), connectInfo = $("#connectInfo");
      var jejakTitle = $("#jejakTitle"), jejakSub = $("#jejakSub"), jejakIcon = $("#jejakIcon");
      var connectState = "off", connectTimer = null;
      connectBtn.addEventListener("click", function () {
        if (connectState === "off") {
          connectState = "searching";
          devSec.classList.remove("jejak-ready", "connected");
          devSec.classList.add("connecting");
          if (jejakTitle) jejakTitle.textContent = "MENCARI...";
          if (jejakSub) jejakSub.textContent = "Bluetooth BLE";
          if (jejakIcon) jejakIcon.innerHTML = '<path d="m7 7 10 10-5 5V2l5 5L7 17"/>';
          connectStatus.textContent = "Mencari perangkat JEJAK by Kayuah via Bluetooth\u2026";
          connectBtn.textContent = "Mencari\u2026";
          connectBtn.disabled = true;
          connectTimer = setTimeout(function () {
            devSec.classList.remove("connecting");
            devSec.classList.add("jejak-ready");
            if (jejakTitle) jejakTitle.textContent = "READY";
            if (jejakSub) jejakSub.textContent = "Terhubung BLE";
            if (jejakIcon) jejakIcon.innerHTML = '<polyline points="20 6 9 17 4 12"/>';
            setTimeout(function () {
              connectState = "on";
              devSec.classList.remove("jejak-ready");
              devSec.classList.add("connected");
              connectStatus.textContent = "Terhubung ke JEJAK by Kayuah (simulasi)";
              connectInfo.classList.add("show");
              connectBtn.textContent = "Putuskan Koneksi";
              connectBtn.disabled = false;
              toast("JEJAK by Kayuah terhubung (simulasi). LED Bluetooth menyala biru.");
            }, reduced ? 100 : 850);
          }, reduced ? 150 : 1050);
        } else if (connectState === "on") {
          connectState = "off";
          devSec.classList.remove("connected", "jejak-ready", "connecting");
          if (jejakTitle) jejakTitle.textContent = "TERPUTUS";
          if (jejakSub) jejakSub.textContent = "BT Tidak Terhubung";
          if (jejakIcon) jejakIcon.innerHTML = '<path d="m7 7 10 10-5 5V2l5 5L7 17"/><line x1="4" y1="4" x2="20" y2="20"/>';
          connectStatus.textContent = "Perangkat belum terhubung (simulasi)";
          connectInfo.classList.remove("show");
          connectBtn.textContent = "Hubungkan (Simulasi)";
          toast("Koneksi JEJAK by Kayuah diputus (simulasi).");
        }
      });

      /* Form Rating & Masukan APK */
      var fbForm = $("#apkFeedbackForm");
      if (fbForm) {
        var fbStars = $$("#fbStars [data-star]");
        var fbRatingInput = $("#fbRating");
        var fbRatingText = $("#fbRatingText");
        var fbStatus = $("#fbStatus");
        var fbSubmit = $("#fbSubmit");

        function paintStars(val, commit) {
          if (commit !== false) {
            fbRatingInput.value = String(val);
          }
          if (fbRatingText) fbRatingText.textContent = val + " / 5 Rating";
          fbStars.forEach(function (btn) {
            var n = Number(btn.getAttribute("data-star"));
            var active = n <= val;
            btn.style.color = active ? "#D94F1E" : "#C6CBC7";
            btn.style.background = "transparent";
            btn.style.border = "0";
            btn.textContent = "★";
          });
        }
        paintStars(5, true);
        fbStars.forEach(function (btn) {
          btn.addEventListener("click", function () {
            paintStars(Number(btn.getAttribute("data-star")), true);
          });
          btn.addEventListener("mouseenter", function () {
            paintStars(Number(btn.getAttribute("data-star")), false);
          });
        });
        var fbStarsWrap = $("#fbStars");
        if (fbStarsWrap) {
          fbStarsWrap.addEventListener("mouseleave", function () {
            paintStars(Number(fbRatingInput.value || 5), false);
          });
        }

        fbForm.addEventListener("submit", function (e) {
          e.preventDefault();
          fbSubmit.disabled = true;
          fbStatus.textContent = "Mengirim…";
          fbStatus.style.color = "var(--muted)";
          var fd = new FormData(fbForm);
          fetch("/feedback-apk", {
            method: "POST",
            headers: { "Accept": "application/json" },
            body: fd
          }).then(function (r) {
            return r.json().then(function (d) { return { ok: r.ok, data: d }; });
          }).then(function (res) {
            fbSubmit.disabled = false;
            if (!res.ok) {
              fbStatus.textContent = res.data.message || "Gagal mengirim ulasan.";
              fbStatus.style.color = "#B3261E";
              return;
            }
            fbForm.reset();
            paintStars(5, true);
            fbStatus.textContent = res.data.message || "Terima kasih atas ratingnya!";
            fbStatus.style.color = "var(--green)";
            var grid = $("#testiGrid");
            if (grid && res.data.feedback) {
              $$("[data-example-testi]", grid).forEach(function (ex) { ex.remove(); });
              var f = res.data.feedback;
              var parts = String(f.name || "K").trim().split(/\s+/);
              var initials = ((parts[0] || "K").charAt(0) + (parts[1] ? parts[1].charAt(0) : "")).toUpperCase();
              var stars = "★".repeat(Number(f.rating || 5)) + "☆".repeat(Math.max(0, 5 - Number(f.rating || 5)));
              var card = document.createElement("article");
              card.className = "testi reveal in";
              card.innerHTML =
                '<div class="stars"></div><p></p>' +
                '<div class="testi-who"><span class="avatar" style="background:var(--orange)"></span>' +
                '<div><b></b><span></span></div></div>';
              card.querySelector(".stars").textContent = stars;
              card.querySelector("p").textContent = "“" + f.message + "”";
              card.querySelector(".avatar").textContent = initials;
              card.querySelector("b").textContent = f.name;
              card.querySelector(".testi-who span:last-child").textContent = f.city || "Pengguna KAYUAH";
              grid.insertBefore(card, grid.firstChild);
            }
            toast("Rating & masukanmu untuk KAYUAH sudah terkirim!");
          }).catch(function () {
            fbSubmit.disabled = false;
            fbStatus.textContent = "Gagal terhubung ke server.";
            fbStatus.style.color = "#B3261E";
          });
        });
      }

      /* ---------- FAQ ---------- */
      var FAQS = [
        {
          q: "Apakah KAYUAH benar-benar bisa merekam tanpa sinyal?",
          a: "Bisa. GPS bekerja dari satelit, bukan jaringan seluler. Selama peta area sudah diunduh, rute tampil dan terekam penuh secara offline, lalu disinkronkan saat koneksi kembali."
        },
        {
          q: "Apakah merekam rute menguras baterai?",
          a: "KAYUAH merekam di latar belakang dengan titik GPS yang efisien dan tetap berjalan saat layar mati. Untuk gowes beberapa jam, konsumsi baterainya dirancang tetap wajar di HP Android kelas menengah."
        },
        {
          q: "Kenapa rute saya dulu jadi garis lurus saat offline?",
          a: "Itu masalah klasik: titik GPS yang jarang masuk, titik akurasi buruk yang dibuang, dan auto-pause yang tidak mencatat titik. KAYUAH menangani ketiganya — titik tetap dicatat dan disambung apa adanya."
        },
        {
          q: "Aktivitas apa saja yang bisa direkam?",
          a: "Sepeda, Lari, Jalan, Motor, dan Mobil. Setiap mode punya ambang auto-pause dan perhitungan kalori sendiri, jadi data kecepatan dan energimu tetap masuk akal."
        },
        {
          q: "Apa itu perangkat JEJAK by Kayuah?",
          a: "Perekam rute khusus JEJAK by Kayuah dengan GPS dan microSD yang dipasang di setang, lengkap dengan peta offline. Setelah perjalanan, datanya disinkronkan ke KAYUAH lewat Bluetooth."
        },
        {
          q: "Apakah KAYUAH gratis?",
          a: "Fitur inti — rekam rute offline, peta Padang, statistik, dan target kalori — gratis. Paket Premium contoh di halaman ini membuka peta yang lebih luas dan analisis lanjutan."
        }
      ];
      var faqList = $("#faqList");
      FAQS.forEach(function (f) {
        var item = document.createElement("div");
        item.className = "faq-item reveal";
        item.innerHTML =
          '<button class="faq-q" aria-expanded="false"><span>' + f.q + '</span><span class="chev">+</span></button>' +
          '<div class="faq-a"><p>' + f.a + '</p></div>';
        var btn = $(".faq-q", item), ans = $(".faq-a", item);
        btn.addEventListener("click", function () {
          var open = item.classList.contains("open");
          $$(".faq-item", faqList).forEach(function (x) {
            x.classList.remove("open");
            $(".faq-a", x).style.maxHeight = "0px";
            $(".faq-q", x).setAttribute("aria-expanded", "false");
          });
          if (!open) {
            item.classList.add("open");
            ans.style.maxHeight = ans.scrollHeight + "px";
            btn.setAttribute("aria-expanded", "true");
          }
        });
        faqList.appendChild(item);
        io.observe(item);
      });
    })();
