<?php
use App\Core\View;
use App\Helpers\Format;
use App\Middleware\CsrfMiddleware;
use App\Services\ExpenseService;

$isEdit = $editing !== null;
$cats = ExpenseService::CATEGORIES;
$val = fn (string $k) => View::e((string) ($values[$k] ?? ''));
$err = fn (string $k) => isset($errors[$k]) ? '<p class="mt-1 text-sm text-red-700">' . View::e($errors[$k]) . '</p>' : '';
$input = fn (string $k) => 'w-full rounded-lg border px-3 py-3 text-base focus:outline-none focus:ring-2 focus:ring-brand-100 '
    . (isset($errors[$k]) ? 'border-red-400' : 'border-slate-300 focus:border-brand-600');
$plain = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100';
?>
<section class="space-y-5">
    <div>
        <h1 class="text-2xl font-semibold">Pengeluaran</h1>
        <p class="mt-1 text-sm text-slate-600">Biaya operasional toko (listrik, gaji, sewa, dll). Belanja barang dagangan dicatat di menu <a class="underline" href="/purchases">Pembelian</a>, bukan di sini.</p>
    </div>

    <form method="post" action="/expenses/save" data-once novalidate class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
        <?= CsrfMiddleware::field() ?>
        <input type="hidden" name="once" value="<?= View::e($once) ?>">
        <input type="hidden" name="expense_id" value="<?= $isEdit ? View::e($editing['expense_id']) : '' ?>">
        <div>
            <label for="expense_date" class="mb-1 block text-sm font-medium">Tanggal</label>
            <input id="expense_date" name="expense_date" type="date" max="<?= date('Y-m-d') ?>" required value="<?= $val('expense_date') ?>" class="<?= $input('expense_date') ?>">
            <?= $err('expense_date') ?>
        </div>
        <div>
            <label for="expense_category" class="mb-1 block text-sm font-medium">Kategori</label>
            <select id="expense_category" name="expense_category" required class="<?= $input('expense_category') ?>">
                <option value="">Pilih kategori</option>
                <?php foreach ($cats as $k => $l): ?><option value="<?= $k ?>" <?= ($values['expense_category'] ?? '') === $k ? 'selected' : '' ?>><?= View::e($l) ?></option><?php endforeach; ?>
            </select>
            <?= $err('expense_category') ?>
        </div>
        <div>
            <label for="amount" class="mb-1 block text-sm font-medium">Jumlah (Rp)</label>
            <input id="amount" name="amount" type="text" inputmode="numeric" autocomplete="off" required value="<?= $val('amount') ?>" class="<?= $input('amount') ?>">
            <?= $err('amount') ?>
        </div>
        <div>
            <label for="description" class="mb-1 block text-sm font-medium">Keterangan</label>
            <input id="description" name="description" type="text" maxlength="200" required value="<?= $val('description') ?>" class="<?= $input('description') ?>">
            <?= $err('description') ?>
        </div>
        <div class="flex gap-2 sm:col-span-2">
            <button type="submit" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700 disabled:opacity-50"><?= $isEdit ? 'Simpan perubahan' : 'Catat pengeluaran' ?></button>
            <?php if ($isEdit): ?><a href="/expenses" class="rounded-lg border border-slate-300 px-4 py-3 text-sm font-medium hover:bg-slate-50">Batal</a><?php endif; ?>
        </div>
    </form>

    <form method="get" action="/expenses" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_1fr_1fr_auto]">
        <div><label for="from" class="mb-1 block text-xs font-medium text-slate-600">Dari tanggal</label><input id="from" name="from" type="date" value="<?= View::e($filters['from']) ?>" class="<?= $plain ?>"></div>
        <div><label for="to" class="mb-1 block text-xs font-medium text-slate-600">Sampai tanggal</label><input id="to" name="to" type="date" value="<?= View::e($filters['to']) ?>" class="<?= $plain ?>"></div>
        <div><label for="category" class="mb-1 block text-xs font-medium text-slate-600">Kategori</label>
            <select id="category" name="category" class="<?= $plain ?>"><option value="">Semua</option>
                <?php foreach ($cats as $k => $l): ?><option value="<?= $k ?>" <?= $filters['category'] === $k ? 'selected' : '' ?>><?= View::e($l) ?></option><?php endforeach; ?>
            </select></div>
        <div class="flex items-end"><button type="submit" class="w-full rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700">Terapkan</button></div>
    </form>

    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
        <div class="text-xs text-slate-600">Total pengeluaran pada rentang ini</div>
        <div class="text-2xl font-semibold"><?= Format::rupiah($list['total']) ?></div>
        <?php if ($list['by_category']): ?>
            <div class="mt-1 text-xs text-slate-500"><?= View::e(implode(' · ', array_map(fn ($k, $v) => ($cats[$k] ?? $k) . ' ' . Format::rupiah($v), array_keys($list['by_category']), $list['by_category']))) ?></div>
        <?php endif; ?>
    </div>

    <?php if (!$list['items']): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">Belum ada pengeluaran pada rentang ini.</div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
            <?php foreach ($list['items'] as $e): ?>
                <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <div class="font-medium"><?= View::e($e['description']) ?></div>
                        <div class="text-xs text-slate-500"><?= View::e($e['expense_date']) ?> · <?= View::e($cats[$e['expense_category']] ?? $e['expense_category']) ?></div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-lg font-semibold"><?= Format::rupiah($e['amount']) ?></span>
                        <a href="/expenses?edit=<?= View::e(rawurlencode($e['expense_id'])) ?>&from=<?= View::e($filters['from']) ?>&to=<?= View::e($filters['to']) ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">Ubah</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
