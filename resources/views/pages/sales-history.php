<?php
use App\Core\View;
use App\Helpers\Format;
use App\Helpers\Ui;

$items = $result['items'];
$input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100';
$methodLabel = ['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'];
?>
<section class="space-y-5">
    <div>
        <h1 class="text-2xl font-semibold">Riwayat Transaksi</h1>
        <p class="mt-1 text-sm text-slate-600">
            <?= $isOwner ? 'Semua kasir.' : 'Transaksi Anda sendiri.' ?>
        </p>
    </div>

    <form method="get" action="/sales" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_1fr_2fr_auto]">
        <div>
            <label for="from" class="mb-1 block text-xs font-medium text-slate-600">Dari tanggal</label>
            <input id="from" name="from" type="date" value="<?= View::e($filters['from']) ?>" class="<?= $input ?>">
        </div>
        <div>
            <label for="to" class="mb-1 block text-xs font-medium text-slate-600">Sampai tanggal</label>
            <input id="to" name="to" type="date" value="<?= View::e($filters['to']) ?>" class="<?= $input ?>">
        </div>
        <div>
            <label for="q" class="mb-1 block text-xs font-medium text-slate-600">No. nota</label>
            <input id="q" name="q" type="search" value="<?= View::e($filters['q']) ?>" class="<?= $input ?>">
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700">Terapkan</button>
        </div>
    </form>

    <div class="grid grid-cols-2 gap-3">
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
            <div class="text-xs text-slate-600">Transaksi selesai</div>
            <div class="text-2xl font-semibold"><?= (int) $result['summary']['count'] ?></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
            <div class="text-xs text-slate-600">Total penjualan</div>
            <div class="text-2xl font-semibold"><?= Format::rupiah($result['summary']['revenue']) ?></div>
        </div>
    </div>

    <?php if (!$items): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <p class="font-medium">Belum ada transaksi pada rentang ini</p>
            <p class="mt-1 text-sm text-slate-600">Ubah tanggal, atau <a class="underline" href="/cashier">buka kasir</a>.</p>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
            <?php foreach ($items as $s): ?>
                <li>
                    <a href="/sales/receipt?id=<?= View::e(rawurlencode($s['sale_id'])) ?>" class="flex flex-wrap items-center justify-between gap-2 p-4 hover:bg-slate-50">
                        <div class="min-w-0">
                            <div class="font-medium"><?= View::e($s['invoice_number']) ?></div>
                            <div class="text-xs text-slate-500">
                                <?= View::e($s['created_at']) ?> · <?= View::e($s['cashier_name']) ?> · <?= $s['credit_outstanding'] !== null ? 'Bon' : View::e($methodLabel[$s['method']] ?? '-') ?><?= $s['customer_name'] !== '' ? ' · ' . View::e($s['customer_name']) : '' ?>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <?php if ($s['credit_outstanding'] !== null && $s['status'] !== 'cancelled'): ?>
                                <?= $s['credit_outstanding'] > 0 ? Ui::badge('Bon: sisa ' . Format::rupiah($s['credit_outstanding']), 'amber') : Ui::badge('Bon lunas', 'green') ?>
                            <?php endif; ?>
                            <?= $s['status'] === 'cancelled' ? Ui::badge('Dibatalkan', 'red') : '' ?>
                            <span class="text-lg font-semibold <?= $s['status'] === 'cancelled' ? 'text-slate-400 line-through' : '' ?>"><?= Format::rupiah($s['total_amount']) ?></span>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?= Ui::pagination($result['page'], $result['pages'], [
            'from' => $filters['from'], 'to' => $filters['to'], 'q' => $filters['q'],
        ], '/sales') ?>
    <?php endif; ?>
</section>
