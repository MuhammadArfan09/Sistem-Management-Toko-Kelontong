<?php
use App\Core\View;
use App\Helpers\Format;
use App\Middleware\CsrfMiddleware;

$isEdit = $product !== null;
$v = fn (string $k, string $d = '') => View::e((string) ($values[$k] ?? $d));
$err = function (string $k) use ($errors): string {
    return isset($errors[$k]) ? '<p class="mt-1 text-sm text-red-700">' . View::e($errors[$k]) . '</p>' : '';
};
$input = fn (string $k) => 'w-full rounded-lg border px-3 py-3 text-base focus:outline-none focus:ring-2 focus:ring-brand-100 '
    . (isset($errors[$k]) ? 'border-red-400 focus:border-red-500' : 'border-slate-300 focus:border-brand-600');
$label = 'mb-1 block text-sm font-medium';
$units = ['pcs', 'dus', 'kg', 'liter', 'pak', 'botol', 'bungkus', 'sachet', 'karung', 'gram', 'lusin', 'renceng'];
?>
<section class="mx-auto max-w-2xl space-y-5">
    <div>
        <a href="/products" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke daftar produk</a>
        <h1 class="mt-2 text-2xl font-semibold"><?= View::e($title) ?></h1>
    </div>

    <form method="post" action="<?= $isEdit ? '/products/update' : '/products' ?>" data-once novalidate
        class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <?= CsrfMiddleware::field() ?>
        <?php if ($isEdit): ?>
            <input type="hidden" name="product_id" value="<?= View::e($product['product_id']) ?>">
        <?php endif; ?>

        <div>
            <label for="product_name" class="<?= $label ?>">Nama produk</label>
            <input id="product_name" name="product_name" type="text" maxlength="100" required value="<?= $v('product_name') ?>"
                class="<?= $input('product_name') ?>">
            <?= $err('product_name') ?>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="category_id" class="<?= $label ?>">Kategori</label>
                <select id="category_id" name="category_id" required class="<?= $input('category_id') ?>">
                    <option value="">Pilih kategori...</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= View::e($c['category_id']) ?>" <?= ($values['category_id'] ?? '') === $c['category_id'] ? 'selected' : '' ?>>
                            <?= View::e($c['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $err('category_id') ?>
                <?php if (!$categories): ?>
                    <p class="mt-1 text-sm text-amber-700">Belum ada kategori aktif. <a class="underline" href="/categories">Buat kategori dulu</a>.</p>
                <?php endif; ?>
            </div>
            <div>
                <label for="unit" class="<?= $label ?>">Satuan</label>
                <input id="unit" name="unit" type="text" list="unit-list" maxlength="15" required autocomplete="off"
                    value="<?= $v('unit') ?>" class="<?= $input('unit') ?>">
                <datalist id="unit-list">
                    <?php foreach ($units as $u): ?><option value="<?= View::e($u) ?>"><?php endforeach; ?>
                </datalist>
                <?= $err('unit') ?>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="sku" class="<?= $label ?>">SKU (kode produk)</label>
                <input id="sku" name="sku" type="text" maxlength="30" required autocapitalize="characters" autocomplete="off"
                    value="<?= $v('sku') ?>" class="<?= $input('sku') ?>">
                <?= $err('sku') ?>
            </div>
            <div>
                <label for="barcode" class="<?= $label ?>">Barcode <span class="font-normal text-slate-500">(opsional)</span></label>
                <input id="barcode" name="barcode" type="text" maxlength="30" autocomplete="off"
                    value="<?= $v('barcode') ?>" class="<?= $input('barcode') ?>">
                <?= $err('barcode') ?>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="average_cost" class="<?= $label ?>">Modal per satuan (Rp)</label>
                <input id="average_cost" name="average_cost" type="text" inputmode="numeric" required
                    value="<?= $v('average_cost', '0') ?>" class="<?= $input('average_cost') ?>">
                <?= $err('average_cost') ?>
                <p class="mt-1 text-xs text-slate-500">Setelah ada pembelian, modal dihitung otomatis (rata-rata tertimbang).</p>
            </div>
            <div>
                <label for="selling_price" class="<?= $label ?>">Harga jual (Rp)</label>
                <input id="selling_price" name="selling_price" type="text" inputmode="numeric" required
                    value="<?= $v('selling_price', '0') ?>" class="<?= $input('selling_price') ?>">
                <?= $err('selling_price') ?>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="minimum_stock" class="<?= $label ?>">Stok minimum</label>
                <input id="minimum_stock" name="minimum_stock" type="text" inputmode="decimal"
                    value="<?= $v('minimum_stock', '0') ?>" class="<?= $input('minimum_stock') ?>">
                <?= $err('minimum_stock') ?>
                <p class="mt-1 text-xs text-slate-500">Stok rendah jika stok sama dengan atau di bawah angka ini.</p>
            </div>
            <div class="flex items-start pt-7">
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" name="allow_decimal_quantity" value="1"
                        <?= ($values['allow_decimal_quantity'] ?? 'FALSE') === 'TRUE' ? 'checked' : '' ?>
                        class="mt-0.5 h-5 w-5 rounded border-slate-300">
                    <span>
                        <span class="font-medium">Boleh jumlah desimal</span><br>
                        <span class="text-xs text-slate-500">Untuk barang timbangan, mis. 2,5 kg.</span>
                    </span>
                </label>
            </div>
        </div>
        <?= $err('allow_decimal_quantity') ?>

        <?php if ($isEdit): ?>
            <div class="rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">
                Stok saat ini: <strong><?= Format::quantity($product['stock']) ?> <?= View::e($product['unit']) ?></strong>.
                Stok tidak diubah dari sini.
                <a class="underline" href="/inventory/adjust?id=<?= View::e(rawurlencode($product['product_id'])) ?>">Sesuaikan stok</a>.
            </div>
        <?php else: ?>
            <div class="rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">
                Stok awal produk baru adalah 0. Setelah disimpan, isi stok awal di menu Inventaris → Sesuaikan.
            </div>
        <?php endif; ?>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="/products" class="rounded-lg border border-slate-300 px-5 py-3 text-center text-sm font-medium hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700 disabled:opacity-50">
                Simpan
            </button>
        </div>
    </form>
</section>
