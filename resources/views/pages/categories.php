<?php
use App\Core\View;
use App\Helpers\Ui;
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
    <div>
        <h1 class="text-2xl font-semibold">Kategori</h1>
        <p class="mt-1 text-sm text-slate-600"><?= count($categories) ?> kategori</p>
    </div>

    <form method="post" action="/categories/save" data-once novalidate
        class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-[1fr_1.5fr_auto] sm:items-start">
        <?= CsrfMiddleware::field() ?>
        <input type="hidden" name="category_id" value="<?= $isEdit ? View::e($editing['category_id']) : '' ?>">

        <div>
            <label for="category_name" class="mb-1 block text-sm font-medium"><?= $isEdit ? 'Ubah nama kategori' : 'Nama kategori baru' ?></label>
            <input id="category_name" name="category_name" type="text" maxlength="60" required value="<?= $val('category_name') ?>"
                class="<?= $input('category_name') ?>">
            <?= $err('category_name') ?>
        </div>
        <div>
            <label for="description" class="mb-1 block text-sm font-medium">Deskripsi <span class="font-normal text-slate-500">(opsional)</span></label>
            <input id="description" name="description" type="text" maxlength="200" value="<?= $val('description') ?>"
                class="<?= $input('description') ?>">
            <?= $err('description') ?>
        </div>
        <div class="flex gap-2 sm:pt-7">
            <button type="submit" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700 disabled:opacity-50">
                <?= $isEdit ? 'Simpan' : 'Tambah' ?>
            </button>
            <?php if ($isEdit): ?>
                <a href="/categories" class="rounded-lg border border-slate-300 px-4 py-3 text-sm font-medium hover:bg-slate-50">Batal</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (!$categories): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <p class="font-medium">Belum ada kategori</p>
            <p class="mt-1 text-sm text-slate-600">Contoh: Sembako, Minuman, Makanan, Kebutuhan dapur, Kebutuhan mandi.</p>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
            <?php foreach ($categories as $c): ?>
                <li class="flex flex-wrap items-center justify-between gap-3 p-4 <?= $c['active'] ? '' : 'opacity-60' ?>">
                    <div class="min-w-0">
                        <div class="font-medium"><?= View::e($c['category_name']) ?></div>
                        <div class="text-xs text-slate-500">
                            <?= (int) $c['product_count'] ?> produk aktif<?= $c['description'] !== '' ? ' · ' . View::e($c['description']) : '' ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <?= $c['active'] ? '' : Ui::badge('Nonaktif', 'slate') ?>
                        <a href="/categories?edit=<?= View::e(rawurlencode($c['category_id'])) ?>"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">Ubah</a>
                        <form method="post" action="/categories/toggle" data-once
                            data-confirm="<?= View::e(($c['active'] ? 'Nonaktifkan' : 'Aktifkan') . ' kategori "' . $c['category_name'] . '"?') ?>">
                            <?= CsrfMiddleware::field() ?>
                            <input type="hidden" name="category_id" value="<?= View::e($c['category_id']) ?>">
                            <input type="hidden" name="active" value="<?= $c['active'] ? '0' : '1' ?>">
                            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">
                                <?= $c['active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                            </button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
