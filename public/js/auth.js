// Tampil/sembunyi kata sandi + meter kekuatan kata sandi (halaman auth).
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-password'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Sembunyi' : 'Lihat';
    });
  });

  var pw = document.getElementById('password');
  var bar = document.getElementById('strength-bar');
  var label = document.getElementById('strength-label');
  if (pw && bar && label) {
    pw.addEventListener('input', function () {
      var v = pw.value, score = 0;
      if (v.length >= 8) score++;
      if (v.length >= 12) score++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      var pct = [0, 20, 40, 60, 80, 100][score];
      var text = ['Kekuatan kata sandi', 'Lemah', 'Kurang kuat', 'Cukup', 'Kuat', 'Sangat kuat'][score];
      bar.style.width = pct + '%';
      label.textContent = v ? text : 'Minimal 8 karakter, campur huruf besar/kecil dan angka.';
    });
  }
});
