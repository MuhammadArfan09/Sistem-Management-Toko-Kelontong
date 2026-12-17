<?php
use App\Core\View;
use App\Helpers\Format;
use App\Helpers\Ui;

$items = $result['items'];
$input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100';
?>
<section class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Pembelian</h1>
            <p class="mt-1 text-sm text-slate-600">Barang masuk dari pemasok.</p>
        </div>
        <a href="/purchases/create" class="rounded-lg bg-brand-600 px-4 py-3 text-sm font-medium text-white hover:bg-brand-700">+ Catat pembelian</a>
    </div>

    <form method="get" action="/purchases" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_1fr_2fr_auto]">
        <div>
            <label for="from" class="mb-1 block text-xs font-medium text-slate-600">Dari tanggal</label>
            <input id="from" name="from" type="date" value="<?= View::e($filters['from']) ?>" class="<?= $input ?>">
        </div>
        <div>
            <label for="to" class="mb-1 block text-xs font-medium text-slate-600">Sampai tanggal</label>
            <input id="to" name="to" type="date" value="<?= View::e($filters['to']) ?>" class="<?= $input ?>">
        </div>
        <div>
            <label for="supplier_id" class="mb-1 block text-xs font-medium text-slate-600">Pemasok</label>
            <select id="supplier_id" name="supplier_id" class="<?= $input ?>">
                <option value="">Semua pemasok</option>
                <?php foreach ($suppliers as $s): ?>
                    <option value="<?= View::e($s['supplier_id']) ?>" <?= $filters['supplier_id'] === $s['supplier_id'] ? 'selected' : '' ?>><?= View::e($s['supplier_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700">Terapkan</button>
        </div>
    </form>

    <div class="grid grid-cols-2 gap-3">
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
            <div class="text-xs text-slate-600">Jumlah pembelian</div>
            <div class="text-2xl font-semibold"><?= (int) $result['summary']['count'] ?></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
            <div class="text-xs text-slate-600">Total pembelian</div>
            <div class="text-2xl font-semibold"><?= Format::rupiah($result['summary']['amount']) ?></div>
        </div>
    </div>

    <?php if (!$items): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <p class="font-medium">Belum ada pembelian pada rentang ini</p>
            <p class="mt-1 text-sm text-slate-600">Ubah tanggal, atau <a class="underline" href="/purchases/create">catat pembelian baru</a>.</p>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
            <?php foreach ($items as $p): ?>
                <li>
                    <a href="/purchases/view?id=<?= View::e(rawurlencode($p['purchase_id'])) ?>" class="flex flex-wrap items-center justify-between gap-2 p-4 hover:bg-slate-50">
                        <div class="min-w-0">
                            <div class="font-medium"><?= View::e($p['purchase_number']) ?> · <?= View::e($p['supplier_name']) ?></div>
                            <div class="text-xs text-slate-500"><?= View::e($p['purchase_date']) ?><?= $p['notes'] !== '' ? ' · ' . View::e($p['notes']) : '' ?></div>
                        </div>
                        <div class="flex items-center gap-3">
                            <?= $p['status'] === 'cancelled' ? Ui::badge('Dibatalkan', 'red') : '' ?>
                            <span class="text-lg font-semibold"><?= Format::rupiah($p['total_amount']) ?></span>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?= Ui::pagination($result['page'], $result['pages'], [
            'from' => $filters['from'], 'to' => $filters['to'], 'supplier_id' => $filters['supplier_id'],
        ], '/purchases') ?>
    <?php endif; ?>
</section>
