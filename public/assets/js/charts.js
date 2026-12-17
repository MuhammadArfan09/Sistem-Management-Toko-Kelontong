/* Grafik (Chart.js). Setiap <canvas data-chart='{...}'> digambar dari JSON di atribut.
   Jika Chart.js tidak termuat, tabel angka di halaman tetap lengkap; grafik hanya pelengkap. */
(function () {
  'use strict';
  var nodes = document.querySelectorAll('canvas[data-chart]');
  if (!nodes.length) return;

  function fallback(canvas, text) {
    var p = document.createElement('p');
    p.className = 'text-sm text-slate-500';
    p.textContent = text;
    canvas.replaceWith(p);
  }
  if (typeof window.Chart === 'undefined') {
    nodes.forEach(function (c) { fallback(c, 'Grafik tidak dapat dimuat. Angka lengkap ada di tabel.'); });
    return;
  }

  var rp = function (n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); };
  var short = function (n) {
    var a = Math.abs(n);
    if (a >= 1e6) return (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
    if (a >= 1e3) return (n / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
    return String(n);
  };

  nodes.forEach(function (canvas) {
    var cfg;
    try { cfg = JSON.parse(canvas.getAttribute('data-chart')); } catch (e) { return fallback(canvas, 'Data grafik tidak valid.'); }
    var horizontal = cfg.horizontal === true;
    new window.Chart(canvas, {
      type: cfg.type === 'line' ? 'line' : 'bar',
      data: {
        labels: cfg.labels,
        datasets: cfg.datasets.map(function (d) {
          return {
            label: d.label, data: d.data, backgroundColor: d.color, borderColor: d.color,
            borderWidth: cfg.type === 'line' ? 2 : 0, pointRadius: cfg.labels.length > 40 ? 0 : 3,
            tension: 0.25, borderRadius: cfg.type === 'line' ? 0 : 3
          };
        })
      },
      options: {
        indexAxis: horizontal ? 'y' : 'x',
        responsive: true, maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: cfg.datasets.length > 1, position: 'bottom' },
          tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + rp(horizontal ? c.parsed.x : c.parsed.y); } } }
        },
        scales: horizontal
          ? { x: { beginAtZero: true, ticks: { callback: short } } }
          : { y: { beginAtZero: true, ticks: { callback: short } }, x: { ticks: { maxRotation: 0, autoSkip: true } } }
      }
    });
  });
})();
