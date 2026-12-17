<?php
use App\Core\View;
use App\Helpers\Format;
use App\Helpers\Ui;

$items = $result['items'];
$input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100';
$tab = $filters['stock'];
$tabLink = function (string $key, string $label, int $count) use ($tab, $filters): string {
    $on = $tab === $key;
    $q = array_filter(['q' => $filters['q'], 'category_id' => $filters['category_id'], 'stock' => $key]);
    $cls = $on ? 'border-brand-600 bg-brand-50 text-brand-700' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50';
    return '<a href="/inventory' . ($q ? '?' . View::e(http_build_query($q)) : '') . '" class="rounded-xl border px-4 py-3 ' . $cls . '"'
        . ($on ? ' aria-current="true"' : '') . '><div class="text-xs">' . View::e($label) . '</div>'
        . '<div class="text-2xl font-semibold">' . $count . '</div></a>';
};
?>
<section class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Inventaris</h1>
            <p class="mt-1 text-sm text-slate-600">Stok produk aktif.</p>
        </div>
        <a href="/inventory/movements" class="rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-medium hover:bg-slate-50">Riwayat stok</a>
    </div>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        <?= $tabLink('', 'Semua produk', $summary['types']) ?>
        <?= $tabLink('low', 'Stok rendah', $summary['low']) ?>
        <?= $tabLink('out', 'Habis', $summary['out']) ?>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
            <div class="text-xs text-slate-700">Tersedia</div>
            <div class="text-2xl font-semibold"><?= (int) $summary['available'] ?></div>
        </div>
    </div>

    <form method="get" action="/inventory" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-[2fr_1fr_auto]">
        <input type="hidden" name="stock" value="<?= View::e($filters['stock']) ?>">
        <div>
            <label for="q" class="mb-1 block text-xs font-medium text-slate-600">Cari nama / SKU / barcode</label>
            <input id="q" name="q" type="search" value="<?= View::e($filters['q']) ?>" class="<?= $input ?>">
        </div>
        <div>
            <label for="category_id" class="mb-1 block text-xs font-medium text-slate-600">Kategori</label>
            <select id="category_id" name="category_id" class="<?= $input ?>">
                <option value="">Semua</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= View::e($c['category_id']) ?>" <?= $filters['category_id'] === $c['category_id'] ? 'selected' : '' ?>>
                        <?= View::e($c['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700">Terapkan</button>
        </div>
    </form>

    <?php if (!$items): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <p class="font-medium">Tidak ada produk yang cocok</p>
            <p class="mt-1 text-sm text-slate-600">Belum ada produk? <a class="underline" href="/products/create">Tambah produk</a> lalu atur stok awalnya di sini.</p>
        </div>
    <?php else: ?>
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <ul class="divide-y divide-slate-100">
                <?php foreach ($items as $p): ?>
                    <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div class="min-w-0 flex-1">
                            <div class="font-medium"><?= View::e($p['product_name']) ?></div>
                            <div class="text-xs text-slate-500"><?= View::e($p['sku']) ?> · <?= View::e($p['category_name']) ?> · minimum <?= Format::quantity($p['minimum_stock']) ?></div>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-semibold"><?= Format::quantity($p['stock']) ?> <span class="text-sm font-normal text-slate-500"><?= View::e($p['unit']) ?></span></div>
                            <?= Ui::stockBadge($p['stock_status']) ?>
                        </div>
                        <div class="flex gap-2">
                            <a href="/inventory/adjust?id=<?= View::e(rawurlencode($p['product_id'])) ?>"
                                class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700">Sesuaikan</a>
                            <a href="/inventory/movements?product_id=<?= View::e(rawurlencode($p['product_id'])) ?>"
                                class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-medium hover:bg-slate-50">Riwayat</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?= Ui::pagination($result['page'], $result['pages'], [
            'q' => $filters['q'], 'category_id' => $filters['category_id'], 'stock' => $filters['stock'],
        ], '/inventory') ?>
    <?php endif; ?>
</section>
