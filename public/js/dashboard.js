/* Dashboard: slider ambang yang hidup + menu sidebar aktif sesuai bagian yang terlihat. */
(function () {
  const fmt = (v) => Number(v).toFixed(2).replace('.', ',');
  const sedang = document.getElementById('threshold_sedang');
  const tinggi = document.getElementById('threshold_tinggi');
  const weight = document.getElementById('model_weight');
  const warn = document.getElementById('slider-warning');
  const save = document.getElementById('save-config');

  function paint(r) {
    const pct = ((r.value - r.min) / (r.max - r.min)) * 100;
    r.style.setProperty('--fill', pct + '%');
    document.querySelector('output[data-for="' + r.id + '"]').textContent = fmt(r.value);
  }

  function update() {
    [sedang, tinggi, weight].forEach(paint);
    document.getElementById('weight-a').textContent = fmt(1 - weight.value);
    const bad = Number(tinggi.value) <= Number(sedang.value);
    warn.style.display = bad ? 'block' : 'none';
    save.disabled = bad;
    save.style.opacity = bad ? 0.5 : 1;
  }

  [sedang, tinggi, weight].forEach((r) => r.addEventListener('input', update));
  update();

  // Sorot menu sesuai bagian yang sedang dilihat
  const links = document.querySelectorAll('#side-nav a');
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      if (e.isIntersecting) {
        links.forEach((a) => a.classList.toggle('active', a.getAttribute('href') === '#' + e.target.id));
      }
    });
  }, { rootMargin: '-30% 0px -60% 0px' });
  document.querySelectorAll('section.block').forEach((s) => io.observe(s));
})();
