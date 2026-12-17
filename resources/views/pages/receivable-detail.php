<?php
use App\Core\View;
use App\Helpers\Format;
use App\Helpers\Ui;
use App\Middleware\CsrfMiddleware;

$methodLabel = ['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'];
$tone = ['unpaid' => ['Belum bayar', 'red'], 'partial' => ['Dicicil', 'amber'], 'paid' => ['Lunas', 'green'], 'cancelled' => ['Dibatalkan', 'slate']];
[$lbl, $t] = $tone[$ledger['status']] ?? [$ledger['status'], 'slate'];
$val = fn (string $k, string $d = '') => View::e((string) ($values[$k] ?? $d));
$err = fn (string $k) => isset($errors[$k]) ? '<p class="mt-1 text-sm text-red-700">' . View::e($errors[$k]) . '</p>' : '';
$field = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100';
$canPay = $ledger['outstanding'] > 0 && $ledger['status'] !== 'cancelled';
?>
<section class="mx-auto max-w-2xl space-y-5">
    <div>
        <a href="/receivables" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke piutang</a>
        <h1 class="mt-2 flex flex-wrap items-center gap-2 text-2xl font-semibold"><?= View::e($sale['invoice_number']) ?> <?= Ui::badge($lbl, $t) ?><?= $ledger['overdue'] ? Ui::badge('Lewat tempo', 'red') : '' ?></h1>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <dl class="grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-slate-500">Pelanggan</dt><dd class="font-medium"><?= View::e($customer['customer_name'] ?? '-') ?><?= !empty($customer['phone']) ? ' · ' . View::e($customer['phone']) : '' ?></dd></div>
            <div><dt class="text-xs text-slate-500">Tanggal transaksi</dt><dd><?= View::e($sale['created_at']) ?> · <?= View::e($cashier_name) ?></dd></div>
            <div><dt class="text-xs text-slate-500">Jatuh tempo</dt><dd><?= $ledger['due_date'] !== '' ? View::e($ledger['due_date']) : 'Tidak ditentukan' ?><?= $ledger['overdue'] ? ' (lewat ' . (int) $ledger['days_overdue'] . ' hari)' : '' ?></dd></div>
            <div><dt class="text-xs text-slate-500">Nota</dt><dd><a class="underline" href="/sales/receipt?id=<?= View::e(rawurlencode($sale['sale_id'])) ?>">Lihat nota</a></dd></div>
        </dl>
    </div>

    <div class="grid grid-cols-3 gap-3 text-center">
        <div class="rounded-xl border border-slate-200 bg-white px-3 py-3"><div class="text-xs text-slate-600">Total</div><div class="font-semibold"><?= Format::rupiah($ledger['total']) ?></div></div>
        <div class="rounded-xl border border-slate-200 bg-white px-3 py-3"><div class="text-xs text-slate-600">Sudah dibayar</div><div class="font-semibold"><?= Format::rupiah($ledger['paid']) ?></div></div>
        <div class="rounded-xl border <?= $ledger['outstanding'] > 0 ? 'border-red-300 bg-red-50' : 'border-green-300 bg-green-50' ?> px-3 py-3"><div class="text-xs text-slate-600">Sisa utang</div><div class="text-lg font-semibold"><?= Format::rupiah($ledger['outstanding']) ?></div></div>
    </div>

    <?php if ($canPay): ?>
        <form method="post" action="/receivables/pay" data-once novalidate class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <?= CsrfMiddleware::field() ?>
            <input type="hidden" name="receivable_id" value="<?= View::e($receivable['receivable_id']) ?>">
            <input type="hidden" name="idempotency_key" value="<?= View::e($payKey) ?>">
            <h2 class="font-medium">Catat pembayaran</h2>
            <div>
                <label for="amount" class="mb-1 block text-sm font-medium">Jumlah dibayar (Rp)</label>
                <input id="amount" name="amount" type="text" inputmode="numeric" autocomplete="off" required value="<?= $val('amount') ?>" class="<?= $field ?>">
                <?= $err('amount') ?>
                <button type="button" id="pay-all" data-amount="<?= (int) $ledger['outstanding'] ?>" class="mt-2 rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">Lunasi semua (<?= Format::rupiah($ledger['outstanding']) ?>)</button>
            </div>
            <div>
                <label for="method" class="mb-1 block text-sm font-medium">Metode</label>
                <select id="method" name="method" class="<?= $field ?>">
                    <?php foreach ($methodLabel as $k => $l): ?><option value="<?= $k ?>" <?= ($values['method'] ?? 'cash') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
                </select>
                <?= $err('method') ?>
            </div>
            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">Catatan <span class="font-normal text-slate-500">(opsional)</span></label>
                <input id="notes" name="notes" type="text" maxlength="100" value="<?= $val('notes') ?>" class="<?= $field ?>">
                <?= $err('notes') ?>
            </div>
            <button type="submit" class="w-full rounded-lg bg-brand-600 px-5 py-3 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">Simpan pembayaran</button>
        </form>
        <script>
        (function () {
            var b = document.getElementById('pay-all');
            if (b) b.addEventListener('click', function () { document.getElementById('amount').value = b.dataset.amount; });
        })();
        </script>
    <?php endif; ?>

    <div class="rounded-xl border border-slate-200 bg-white">
        <h2 class="border-b border-slate-100 px-4 py-3 font-medium">Riwayat pembayaran</h2>
        <?php if (!$history): ?>
            <p class="px-4 py-6 text-center text-sm text-slate-500">Belum ada pembayaran.</p>
        <?php else: ?>
            <ul class="divide-y divide-slate-100">
                <?php foreach ($history as $h): ?>
                    <li class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                        <div>
                            <div class="font-medium"><?= $h['type'] === 'refund' ? 'Pengembalian' : 'Pembayaran' ?> · <?= View::e($methodLabel[$h['method']] ?? $h['method']) ?></div>
                            <div class="text-xs text-slate-500"><?= View::e($h['at']) ?> · <?= View::e($h['by']) ?><?= $h['note'] !== '' ? ' · ' . View::e($h['note']) : '' ?></div>
                        </div>
                        <div class="font-semibold"><?= $h['type'] === 'refund' ? '-' : '' ?><?= Format::rupiah($h['amount']) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <h2 class="border-b border-slate-100 px-4 py-3 font-medium">Barang</h2>
        <ul class="divide-y divide-slate-100">
            <?php foreach ($items as $it): ?>
                <li class="flex justify-between gap-3 px-4 py-3 text-sm">
                    <span><?= View::e($it['product_name_snapshot']) ?> <span class="text-slate-500">· <?= Format::quantity($it['quantity']) ?> <?= View::e($it['unit_snapshot']) ?> × <?= Format::rupiah($it['selling_price']) ?></span></span>
                    <span class="font-medium"><?= Format::rupiah($it['subtotal']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
