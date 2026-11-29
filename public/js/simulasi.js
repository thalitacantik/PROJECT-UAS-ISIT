/* Simulasi di landing page: semua dihitung di browser, tidak ada yang dikirim ke server. */
(function () {
  const input = document.getElementById('sim-input');
  const out = document.getElementById('sim-result');
  const cfg = window.SEWA_CONFIG;

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
  }

  function render() {
    const text = input.value.trim();
    if (!text) {
      out.innerHTML = '<p>Tempel pesan dulu, atau pilih salah satu contoh.</p>';
      input.focus();
      return;
    }
    const r = window.SewaRules.score(text, cfg);
    const reasons = r.reasons.length
      ? '<p><strong>Yang perlu diwaspadai</strong></p><ul>' + r.reasons.map((x) => '<li>' + esc(x) + '</li>').join('') + '</ul>'
      : '<p class="muted">Tidak ditemukan pola penipuan yang umum pada pesan ini.</p>';
    out.innerHTML =
      '<span class="badge ' + r.level + '">Tingkat risiko</span>' +
      '<div class="level">' + r.level + '</div>' + reasons +
      '<p><strong>Saran</strong><br>' + esc(r.advice) + '</p>' +
      '<p class="small muted"><em>Hasil berupa perkiraan otomatis dan dapat keliru. Keputusan akhir ada pada Anda.</em></p>';
  }

  document.getElementById('sim-check').addEventListener('click', render);
  document.querySelectorAll('[data-example]').forEach((b) =>
    b.addEventListener('click', () => { input.value = b.dataset.example; render(); }));
  input.addEventListener('keydown', (e) => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) render(); });
})();
