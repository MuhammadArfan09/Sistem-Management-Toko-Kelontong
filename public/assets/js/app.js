(function () {
  'use strict';

  // Konfirmasi (data-confirm) dan cegah kirim ganda (data-once) untuk semua form.
  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;

    const msg = form.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
      e.preventDefault();
      return;
    }

    if (form.hasAttribute('data-once')) {
      if (form.dataset.sent === '1') {
        e.preventDefault();
        return;
      }
      form.dataset.sent = '1';
      const btn = form.querySelector('button[type="submit"]');
      if (btn) {
        // ditunda agar form tetap terkirim sebelum tombol dinonaktifkan
        setTimeout(function () { btn.disabled = true; btn.textContent = 'Memproses...'; }, 0);
      }
    }
  });

  // Tombol "Kembali" di browser memulihkan halaman dari cache: aktifkan lagi tombolnya.
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    document.querySelectorAll('form[data-once]').forEach(function (f) { f.dataset.sent = ''; });
    document.querySelectorAll('form[data-once] button[disabled]').forEach(function (b) { b.disabled = false; });
  });

  // ---- Halaman uji koneksi ----
  const resultBox = document.getElementById('result');
  const btnPing = document.getElementById('btn-ping');
  const btnWrite = document.getElementById('btn-write');
  if (!resultBox || !btnPing || !btnWrite) return;

  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

  function show(ok, html) {
    resultBox.className = 'mt-4 rounded-lg border p-4 text-sm ' +
      (ok ? 'border-green-200 bg-green-50 text-green-800'
          : 'border-red-200 bg-red-50 text-red-800');
    resultBox.innerHTML = html;
  }

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = String(s);
    return d.innerHTML;
  }

  async function run(url, method) {
    btnPing.disabled = btnWrite.disabled = true;
    show(true, 'Memproses...');
    try {
      const res = await fetch(url, {
        method: method,
        headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
        credentials: 'same-origin'
      });
      const json = await res.json();
      let html = '<strong>' + esc(json.message) + '</strong>';
      if (json.data) {
        html += '<pre class="mt-2 overflow-x-auto text-xs">' + esc(JSON.stringify(json.data, null, 2)) + '</pre>';
      }
      show(json.ok === true, html);
      if (res.status === 401) { window.location.href = '/login'; }
    } catch (e) {
      show(false, 'Tidak dapat menghubungi server. Periksa koneksi internet Anda.');
    } finally {
      btnPing.disabled = btnWrite.disabled = false;
    }
  }

  btnPing.addEventListener('click', function () { run('/api/sheets/ping', 'GET'); });
  btnWrite.addEventListener('click', function () { run('/api/sheets/write-test', 'POST'); });
})();
