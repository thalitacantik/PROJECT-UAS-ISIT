/*
 * Penilai risiko versi browser (hanya aturan indikator, tanpa model).
 * Logikanya sama dengan app/Services/RiskScorer.php dan MessageMasker.php.
 * Aturan diambil dari window.SEWA_CONFIG yang dikirim server dari config/sewa.php.
 */
(function () {
  const EMAIL = /[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/g;
  const PHONE = /(?:\+62|62|0)8[0-9][0-9\s-]{6,13}[0-9]/g;
  const ACCOUNT = /\b[0-9][0-9\s-]{8,20}[0-9]\b/g;

  function mask(text) {
    return text.replace(EMAIL, ' tokenemail ').replace(PHONE, ' tokennomor ')
      .replace(ACCOUNT, ' tokenrekening ').replace(/\s+/g, ' ').trim();
  }

  function any(patterns, text) {
    return (patterns || []).some((p) => new RegExp(p, 'u').test(text));
  }

  function score(text, cfg) {
    const lower = mask(text).toLowerCase();
    const indicators = [];
    for (const [key, rule] of Object.entries(cfg.rules)) {
      if (!any(rule.patterns, lower)) continue;
      if (rule.requires && rule.requires.length && !any(rule.requires, lower)) continue;
      indicators.push(key);
    }
    let s = Math.min(1, indicators.reduce((sum, k) => sum + cfg.rules[k].weight, 0));
    if (indicators.some((k) => cfg.rules[k].critical)) s = Math.max(s, cfg.floor);
    s = Math.round(s * 10000) / 10000;

    const level = s >= cfg.thresholds.tinggi ? 'TINGGI' : s >= cfg.thresholds.sedang ? 'SEDANG' : 'RENDAH';
    let advice = cfg.advice[level];
    if (level !== 'RENDAH') {
      indicators.forEach((k) => { if (cfg.rules[k].tip) advice += ' ' + cfg.rules[k].tip; });
    }
    return { score: s, level, indicators, reasons: indicators.map((k) => cfg.rules[k].reason), advice };
  }

  window.SewaRules = { mask, score };
})();
