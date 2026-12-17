<?php
use App\Core\View;
use App\Helpers\Format;

$methodLabel = ['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'];
$cancelled = $sale['status'] === 'cancelled';
$shopName = $shop['shop_name'] ?? ($GLOBALS['config']['app']['name'] ?? 'Toko');
$discount = (int) round((float) $sale['discount_amount']);
?>
<section class="mx-auto max-w-sm space-y-4">
    <?php if ($justDone): ?>
        <div role="status" class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 print:hidden">
            Transaksi berhasil disimpan.
        </div>
    <?php endif; ?>

    <article class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm print:border-0 print:p-0 print:shadow-none">
        <header class="text-center">
            <h1 class="text-base font-semibold"><?= View::e($shopName) ?></h1>
            <?php if (!empty($shop['shop_address'])): ?><p class="text-xs text-slate-600"><?= View::e($shop['shop_address']) ?></p><?php endif; ?>
            <?php if (!empty($shop['shop_phone'])): ?><p class="text-xs text-slate-600"><?= View::e($shop['shop_phone']) ?></p><?php endif; ?>
        </header>

        <?php if ($cancelled): ?>
            <p class="mt-3 rounded bg-red-50 px-2 py-1 text-center text-xs font-semibold text-red-800">TRANSAKSI DIBATALKAN</p>
        <?php endif; ?>

        <dl class="mt-4 space-y-0.5 border-y border-dashed border-slate-300 py-3 text-xs">
            <div class="flex justify-between"><dt>No. nota</dt><dd class="font-medium"><?= View::e($sale['invoice_number']) ?></dd></div>
            <div class="flex justify-between"><dt>Tanggal</dt><dd><?= View::e($sale['created_at']) ?></dd></div>
            <div class="flex justify-between"><dt>Kasir</dt><dd><?= View::e($cashier_name) ?></dd></div>
            <?php if (!empty($customer)): ?>
                <div class="flex justify-between"><dt>Pelanggan</dt><dd class="font-medium"><?= View::e($customer['customer_name']) ?></dd></div>
            <?php endif; ?>
        </dl>

        <ul class="mt-3 space-y-2">
            <?php foreach ($items as $it): ?>
                <li>
                    <div class="font-medium"><?= View::e($it['product_name_snapshot']) ?></div>
                    <div class="flex justify-between text-xs text-slate-600">
                        <span><?= Format::quantity($it['quantity']) ?> <?= View::e($it['unit_snapshot']) ?> × <?= Format::rupiah($it['selling_price']) ?></span>
                        <span class="text-slate-800"><?= Format::rupiah($it['subtotal']) ?></span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <dl class="mt-3 space-y-1 border-t border-dashed border-slate-300 pt-3">
            <div class="flex justify-between"><dt>Subtotal</dt><dd><?= Format::rupiah($sale['subtotal']) ?></dd></div>
            <?php if ($discount > 0): ?>
                <div class="flex justify-between"><dt>Diskon</dt><dd>-<?= Format::rupiah($discount) ?></dd></div>
            <?php endif; ?>
            <div class="flex justify-between text-base font-semibold"><dt>Total</dt><dd><?= Format::rupiah($sale['total_amount']) ?></dd></div>
            <?php if ($ledger === null): ?>
                <div class="flex justify-between text-xs text-slate-600"><dt>Pembayaran (<?= View::e($methodLabel[$payment['method']] ?? $payment['method']) ?>)</dt>
                    <dd><?= Format::rupiah($payment['method'] === 'cash' ? $payment['received'] : $payment['paid']) ?></dd></div>
                <?php if ($payment['method'] === 'cash'): ?>
                    <div class="flex justify-between text-xs text-slate-600"><dt>Kembalian</dt><dd><?= Format::rupiah($payment['change']) ?></dd></div>
                <?php endif; ?>
            <?php else: ?>
                <div class="rounded bg-slate-100 px-2 py-1 text-center text-xs font-semibold">BON / UTANG</div>
                <?php foreach ($payments as $p): ?>
                    <div class="flex justify-between text-xs text-slate-600"><dt><?= $p['type'] === 'refund' ? 'Pengembalian' : 'Dibayar' ?> (<?= View::e($methodLabel[$p['method']] ?? $p['method']) ?>) <?= View::e(substr($p['at'], 0, 10)) ?></dt>
                        <dd><?= $p['type'] === 'refund' ? '-' : '' ?><?= Format::rupiah($p['amount']) ?></dd></div>
                <?php endforeach; ?>
                <div class="flex justify-between font-semibold"><dt>Sisa utang</dt><dd><?= Format::rupiah($ledger['outstanding']) ?></dd></div>
                <?php if ($ledger['due_date'] !== '' && $ledger['outstanding'] > 0): ?>
                    <div class="flex justify-between text-xs text-slate-600"><dt>Jatuh tempo</dt><dd><?= View::e($ledger['due_date']) ?></dd></div>
                <?php endif; ?>
            <?php endif; ?>
        </dl>

        <?php if (!empty($shop['receipt_footer'])): ?>
            <p class="mt-4 text-center text-xs text-slate-600"><?= View::e($shop['receipt_footer']) ?></p>
        <?php endif; ?>
    </article>

    <div class="flex flex-col gap-2 sm:flex-row print:hidden">
        <button type="button" onclick="window.print()"
            class="flex-1 rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-medium hover:bg-slate-50">Cetak nota</button>
        <a href="/cashier" class="flex-1 rounded-lg bg-brand-600 px-4 py-3 text-center text-sm font-medium text-white hover:bg-brand-700">Transaksi baru</a>
    </div>
 <?php if ($receivable !== null && \App\Core\Permissions::canManageReceivables($user)): ?>
        <p class="text-center print:hidden"><a href="/receivables/view?id=<?= View::e(rawurlencode($receivable['receivable_id'])) ?>" class="text-sm font-medium text-brand-700 hover:underline">Catat pembayaran bon</a></p>
    <?php endif; ?>
    <p class="text-center print:hidden"><a href="/sales" class="text-sm text-slate-600 hover:underline">Lihat riwayat transaksi</a></p>
</section>
