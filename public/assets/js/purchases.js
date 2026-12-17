(function () {
  'use strict';

  const form = document.getElementById('pu-form');
  if (!form) return;

  const products = JSON.parse(form.dataset.products || '[]');
  const oldItems = JSON.parse(form.dataset.old || '[]');
  const itemErrors = JSON.parse(form.dataset.itemErrors || '{}');

  const rowsEl = document.getElementById('pu-rows');
  const totalEl = document.getElementById('pu-total');
  const listEl = document.getElementById('pu-list');

  const byId = new Map(products.map(function (p) { return [p.id, p]; }));
  const labelOf = function (p) { return p.name + ' [' + p.sku + ']'; };
  const byLabel = new Map(products.map(function (p) { return [labelOf(p).toLowerCase(), p]; }));

  products.forEach(function (p) {
    const o = document.createElement('option');
    o.value = labelOf(p);
    listEl.appendChild(o);
  });

  function rp(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); }
  function fmtQty(n) { return (Math.round(n * 1000) / 1000).toLocaleString('id-ID', { maximumFractionDigits: 3 }); }
  function parseQty(t) { const n = Number(String(t).trim().replace(',', '.')); return isFinite(n) && n > 0 ? n : 0; }
  function parsePrice(t) {
    const s = String(t || '').replace(/^\s*Rp\.?\s*/i, '').replace(/[.\s]/g, '');
    return /^\d{1,12}$/.test(s) ? parseInt(s, 10) : 0;
  }
  function lineTotal(q, price) { return Math.floor((Math.round(q * 1000) * price + 500) / 1000); }
  function el(tag, cls, text) {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text;
    return e;
  }
  const fieldCls = 'w-full rounded-lg border border-slate-300 px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100';

  const rows = [];

  function addRow(init) {
    init = init || {};
    const li = el('li', 'rounded-xl border border-slate-200 p-3');
    const grid = el('div', 'grid gap-3 sm:grid-cols-[2fr_1fr_1fr_auto] sm:items-start');

    const pWrap = el('div');
    const pInput = el('input', fieldCls);
    pInput.type = 'text';
    pInput.setAttribute('list', 'pu-list');
    pInput.placeholder = 'Ketik nama / SKU produk';
    pInput.autocomplete = 'off';
    pInput.setAttribute('aria-label', 'Produk');
    const pid = el('input'); pid.type = 'hidden';
    const info = el('p', 'mt-1 text-xs text-slate-500');
    pWrap.appendChild(pInput); pWrap.appendChild(pid); pWrap.appendChild(info);

    const qWrap = el('div');
    const qInput = el('input', fieldCls);
    qInput.type = 'text'; qInput.inputMode = 'decimal'; qInput.placeholder = 'Jumlah'; qInput.autocomplete = 'off';
    qInput.setAttribute('aria-label', 'Jumlah');
    const unit = el('p', 'mt-1 text-xs text-slate-500');
    qWrap.appendChild(qInput); qWrap.appendChild(unit);

    const prWrap = el('div');
    const prInput = el('input', fieldCls);
    prInput.type = 'text'; prInput.inputMode = 'numeric'; prInput.placeholder = 'Harga beli / satuan'; prInput.autocomplete = 'off';
    prInput.setAttribute('aria-label', 'Harga beli per satuan');
    const sub = el('p', 'mt-1 text-xs font-medium text-slate-700', 'Subtotal Rp0');
    prWrap.appendChild(prInput); prWrap.appendChild(sub);

    const del = el('button', 'rounded-lg px-3 py-3 text-sm text-red-700 hover:bg-red-50', 'Hapus');
    del.type = 'button';

    grid.appendChild(pWrap); grid.appendChild(qWrap); grid.appendChild(prWrap); grid.appendChild(del);
    li.appendChild(grid);
    const errEl = el('p', 'mt-2 hidden text-sm text-red-700');
    li.appendChild(errEl);
    rowsEl.appendChild(li);

    const row = { li: li, pInput: pInput, pid: pid, qInput: qInput, prInput: prInput, errEl: errEl };
    rows.push(row);

    function selectedProduct() { return byId.get(pid.value) || null; }

    function refresh() {
      const p = selectedProduct();
      info.textContent = p ? ('Stok sekarang ' + fmtQty(p.stock) + ' ' + p.unit + ' · harga beli terakhir ' + rp(p.last)) : '';
      unit.textContent = p ? p.unit + (p.decimal ? ' (boleh desimal)' : '') : '';
      const q = parseQty(qInput.value);
      sub.textContent = 'Subtotal ' + rp(lineTotal(q, parsePrice(prInput.value)));
      updateTotal();
    }

    pInput.addEventListener('input', function () {
      const p = byLabel.get(pInput.value.trim().toLowerCase());
      pid.value = p ? p.id : '';
      if (p && prInput.value.trim() === '' && p.last > 0) prInput.value = String(p.last);
      refresh();
    });
    qInput.addEventListener('input', refresh);
    prInput.addEventListener('input', refresh);
    del.addEventListener('click', function () {
      rows.splice(rows.indexOf(row), 1);
      li.remove();
      if (rows.length === 0) addRow();
      updateTotal();
    });

    if (init.product_id && byId.has(init.product_id)) {
      pInput.value = labelOf(byId.get(init.product_id));
      pid.value = init.product_id;
    }
    if (init.quantity !== undefined) qInput.value = String(init.quantity);
    if (init.price !== undefined) prInput.value = String(init.price);
    refresh();
    return row;
  }

  function updateTotal() {
    let total = 0;
    rows.forEach(function (r) { total += lineTotal(parseQty(r.qInput.value), parsePrice(r.prInput.value)); });
    totalEl.textContent = rp(total);
  }

  document.getElementById('pu-add').addEventListener('click', function () {
    const r = addRow();
    r.pInput.focus();
  });

  // Baris awal: dari isian sebelumnya (setelah error) atau satu baris kosong
  if (oldItems.length) {
    oldItems.forEach(function (it, i) {
      const r = addRow(it);
      if (itemErrors[i]) {
        r.errEl.textContent = itemErrors[i];
        r.errEl.classList.remove('hidden');
        r.li.classList.add('border-red-300');
      }
    });
  } else {
    addRow();
  }

  // Saat kirim: buang baris yang benar-benar kosong, lalu beri nama berurutan
  form.addEventListener('submit', function () {
    let n = 0;
    rows.slice().forEach(function (r) {
      const blank = r.pInput.value.trim() === '' && r.qInput.value.trim() === '' && r.prInput.value.trim() === '';
      if (blank && rows.length > 1) {
        rows.splice(rows.indexOf(r), 1);
        r.li.remove();
      }
    });
    rows.forEach(function (r) {
      r.pid.name = 'items[' + n + '][product_id]';
      r.qInput.name = 'items[' + n + '][quantity]';
      r.prInput.name = 'items[' + n + '][price]';
      n++;
    });
  });
})();
