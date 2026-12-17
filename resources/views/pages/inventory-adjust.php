<?php
use App\Core\View;
use App\Helpers\Format;
use App\Helpers\Ui;
use App\Middleware\CsrfMiddleware;
use App\Services\ProductService;

$v = fn (string $k) => View::e((string) ($values[$k] ?? ''));
$err = function (string $k) use ($errors): string {
    return isset($errors[$k]) ? '<p class="mt-1 text-sm text-red-700">' . View::e($errors[$k]) . '</p>' : '';
};
$input = fn (string $k) => 'w-full rounded-lg border px-3 py-3 text-base focus:outline-none focus:ring-2 focus:ring-brand-100 '
    . (isset($errors[$k]) ? 'border-red-400' : 'border-slate-300 focus:border-brand-600');
$decimal = strtoupper($product['allow_decimal_quantity']) === 'TRUE';
?>
<section class="mx-auto max-w-xl space-y-5">
    <div>
        <a href="/inventory" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke inventaris</a>
        <h1 class="mt-2 text-2xl font-semibold">Sesuaikan Stok</h1>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="font-medium"><?= View::e($product['product_name']) ?></div>
        <div class="text-xs text-slate-500"><?= View::e($product['sku']) ?></div>
        <div class="mt-3 flex items-center gap-3">
            <div class="text-3xl font-semibold"><?= Format::quantity($product['stock']) ?> <span class="text-base font-normal text-slate-500"><?= View::e($product['unit']) ?></span></div>
            <?= Ui::stockBadge(ProductService::stockStatus($product)) ?>
        </div>
        <?php if (strtoupper($product['is_active']) !== 'TRUE'): ?>
            <p class="mt-2 text-sm text-amber-700">Produk ini nonaktif. Stok tetap bisa disesuaikan.</p>
        <?php endif; ?>
    </div>

    <form method="post" action="/inventory/adjust" data-once novalidate
        class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <?= CsrfMiddleware::field() ?>
        <input type="hidden" name="product_id" value="<?= View::e($product['product_id']) ?>">
        <input type="hidden" name="once" value="<?= View::e($once) ?>">

        <div>
            <label for="new_stock" class="mb-1 block text-sm font-medium">Stok sebenarnya (hasil hitung)</label>
            <div class="flex items-center gap-2">
                <input id="new_stock" name="new_stock" type="text" inputmode="<?= $decimal ? 'decimal' : 'numeric' ?>" required autofocus autocomplete="off"
                    value="<?= $v('new_stock') ?>" class="<?= $input('new_stock') ?>">
                <span class="text-sm text-slate-600"><?= View::e($product['unit']) ?></span>
            </div>
            <?= $err('new_stock') ?>
            <p class="mt-1 text-xs text-slate-500">
                Isi jumlah total yang ada di rak/gudang, bukan selisihnya.
                <?= $decimal ? 'Boleh desimal, mis. 2,5.' : 'Hanya bilangan bulat.' ?>
            </p>
        </div>

        <div>
            <label for="reason" class="mb-1 block text-sm font-medium">Alasan</label>
            <select id="reason" name="reason" required class="<?= $input('reason') ?>">
                <option value="">Pilih alasan...</option>
                <?php foreach ($reasons as $k => $label): ?>
                    <option value="<?= View::e($k) ?>" <?= ($values['reason'] ?? '') === $k ? 'selected' : '' ?>><?= View::e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('reason') ?>
        </div>

        <div>
            <label for="note" class="mb-1 block text-sm font-medium">Catatan <span class="font-normal text-slate-500">(wajib jika "Lainnya")</span></label>
            <input id="note" name="note" type="text" maxlength="200" value="<?= $v('note') ?>" class="<?= $input('note') ?>">
            <?= $err('note') ?>
        </div>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="/inventory" class="rounded-lg border border-slate-300 px-5 py-3 text-center text-sm font-medium hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700 disabled:opacity-50">
                Simpan penyesuaian
            </button>
        </div>
    </form>
</section>
