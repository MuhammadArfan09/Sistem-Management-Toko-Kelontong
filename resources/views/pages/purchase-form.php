<?php
use App\Core\View;
use App\Middleware\CsrfMiddleware;

$err = function (string $k) use ($errors): string {
    return isset($errors[$k]) ? '<p class="mt-1 text-sm text-red-700">' . View::e($errors[$k]) . '</p>' : '';
};
$input = fn (string $k) => 'w-full rounded-lg border px-3 py-3 text-base focus:outline-none focus:ring-2 focus:ring-brand-100 '
    . (isset($errors[$k]) ? 'border-red-400' : 'border-slate-300 focus:border-brand-600');
$itemErrors = [];
foreach ($errors as $k => $msg) {
    if (str_starts_with((string) $k, 'item:')) {
        $itemErrors[(int) substr((string) $k, 5)] = $msg;
    }
}
$json = fn ($v) => View::e(json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
?>
<section class="mx-auto max-w-4xl space-y-5">
    <div>
        <a href="/purchases" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke pembelian</a>
        <h1 class="mt-2 text-2xl font-semibold">Catat Pembelian</h1>
        <p class="mt-1 text-sm text-slate-600">Dianggap lunas saat dicatat. Stok dan modal rata-rata diperbarui otomatis.</p>
    </div>

    <?php if (isset($errors['_'])): ?>
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= View::e($errors['_']) ?></div>
    <?php endif; ?>

    <?php if (!$suppliers): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
            Belum ada pemasok. <a class="font-medium underline" href="/suppliers">Tambah pemasok dulu</a>.
        </div>
    <?php elseif (!$products): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
            Belum ada produk aktif. <a class="font-medium underline" href="/products/create">Tambah produk dulu</a>.
        </div>
    <?php else: ?>
    <form id="pu-form" method="post" action="/purchases" data-once novalidate
        data-products="<?= $json($products) ?>"
        data-old="<?= $json($values['items']) ?>"
        data-item-errors="<?= $json($itemErrors) ?>"
        class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <?= CsrfMiddleware::field() ?>
        <input type="hidden" name="idempotency_key" value="<?= View::e($values['idempotency_key']) ?>">

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="supplier_id" class="mb-1 block text-sm font-medium">Pemasok</label>
                <select id="supplier_id" name="supplier_id" required class="<?= $input('supplier_id') ?>">
                    <option value="">Pilih pemasok...</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= View::e($s['supplier_id']) ?>" <?= $values['supplier_id'] === $s['supplier_id'] ? 'selected' : '' ?>><?= View::e($s['supplier_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('supplier_id') ?>
            </div>
            <div>
                <label for="purchase_date" class="mb-1 block text-sm font-medium">Tanggal pembelian</label>
                <input id="purchase_date" name="purchase_date" type="date" required max="<?= View::e(date('Y-m-d')) ?>"
                    value="<?= View::e($values['purchase_date']) ?>" class="<?= $input('purchase_date') ?>">
                <?= $err('purchase_date') ?>
            </div>
            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">Catatan <span class="font-normal text-slate-500">(opsional)</span></label>
                <input id="notes" name="notes" type="text" maxlength="200" value="<?= View::e($values['notes']) ?>" class="<?= $input('notes') ?>">
                <?= $err('notes') ?>
            </div>
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between">
                <h2 class="font-medium">Barang dibeli</h2>
                <button id="pu-add" type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">+ Tambah baris</button>
            </div>
            <datalist id="pu-list"></datalist>
            <ul id="pu-rows" class="space-y-3"></ul>
        </div>

        <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="text-lg">Total: <span id="pu-total" class="font-semibold">Rp0</span></div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row">
                <a href="/purchases" class="rounded-lg border border-slate-300 px-5 py-3 text-center text-sm font-medium hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700 disabled:opacity-50">Simpan pembelian</button>
            </div>
        </div>
    </form>
    <?php endif; ?>
</section>
