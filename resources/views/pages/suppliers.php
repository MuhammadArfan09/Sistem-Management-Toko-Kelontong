<?php
use App\Core\View;
use App\Middleware\CsrfMiddleware;

$isEdit = $editing !== null;
$val = fn (string $k) => View::e((string) ($values[$k] ?? ''));
$err = function (string $k) use ($errors): string {
    return isset($errors[$k]) ? '<p class="mt-1 text-sm text-red-700">' . View::e($errors[$k]) . '</p>' : '';
};
$input = fn (string $k) => 'w-full rounded-lg border px-3 py-3 text-base focus:outline-none focus:ring-2 focus:ring-brand-100 '
    . (isset($errors[$k]) ? 'border-red-400' : 'border-slate-300 focus:border-brand-600');
?>
<section class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Pemasok</h1>
            <p class="mt-1 text-sm text-slate-600"><?= count($suppliers) ?> pemasok</p>
        </div>
        <a href="/purchases/create" class="rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-medium hover:bg-slate-50">Catat pembelian</a>
    </div>

    <form method="post" action="/suppliers/save" data-once novalidate
        class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
        <?= CsrfMiddleware::field() ?>
        <input type="hidden" name="supplier_id" value="<?= $isEdit ? View::e($editing['supplier_id']) : '' ?>">

        <div>
            <label for="supplier_name" class="mb-1 block text-sm font-medium"><?= $isEdit ? 'Ubah nama pemasok' : 'Nama pemasok baru' ?></label>
            <input id="supplier_name" name="supplier_name" type="text" maxlength="100" required value="<?= $val('supplier_name') ?>" class="<?= $input('supplier_name') ?>">
            <?= $err('supplier_name') ?>
        </div>
        <div>
            <label for="phone" class="mb-1 block text-sm font-medium">Telepon <span class="font-normal text-slate-500">(opsional)</span></label>
            <input id="phone" name="phone" type="tel" maxlength="20" value="<?= $val('phone') ?>" class="<?= $input('phone') ?>">
            <?= $err('phone') ?>
        </div>
        <div>
            <label for="address" class="mb-1 block text-sm font-medium">Alamat <span class="font-normal text-slate-500">(opsional)</span></label>
            <input id="address" name="address" type="text" maxlength="200" value="<?= $val('address') ?>" class="<?= $input('address') ?>">
            <?= $err('address') ?>
        </div>
        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">Catatan <span class="font-normal text-slate-500">(opsional)</span></label>
            <input id="notes" name="notes" type="text" maxlength="200" value="<?= $val('notes') ?>" class="<?= $input('notes') ?>">
            <?= $err('notes') ?>
        </div>
        <div class="flex gap-2 sm:col-span-2">
            <button type="submit" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700 disabled:opacity-50"><?= $isEdit ? 'Simpan' : 'Tambah pemasok' ?></button>
            <?php if ($isEdit): ?>
                <a href="/suppliers" class="rounded-lg border border-slate-300 px-4 py-3 text-sm font-medium hover:bg-slate-50">Batal</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (!$suppliers): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <p class="font-medium">Belum ada pemasok</p>
            <p class="mt-1 text-sm text-slate-600">Tambahkan pemasok dulu sebelum mencatat pembelian.</p>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
            <?php foreach ($suppliers as $s): ?>
                <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <div class="font-medium"><?= View::e($s['supplier_name']) ?></div>
                        <div class="text-xs text-slate-500">
                            <?= View::e(implode(' · ', array_filter([$s['phone'], $s['address'], $s['notes']]))) ?>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <a href="/purchases?supplier_id=<?= View::e(rawurlencode($s['supplier_id'])) ?>&from=2000-01-01"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">Pembelian</a>
                        <a href="/suppliers?edit=<?= View::e(rawurlencode($s['supplier_id'])) ?>"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">Ubah</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
