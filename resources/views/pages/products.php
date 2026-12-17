<?php
use App\Core\View;
use App\Helpers\Format;
use App\Helpers\Ui;
use App\Middleware\CsrfMiddleware;

$items = $result['items'];
$self = $_SERVER['REQUEST_URI'] ?? '/products';
$input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100';

/** Form kecil untuk aktifkan/nonaktifkan produk. */
$toggleForm = function (array $p) use ($self): string {
    $to = $p['active'] ? '0' : '1';
    $label = $p['active'] ? 'Nonaktifkan' : 'Aktifkan';
    $msg = $p['active']
        ? 'Nonaktifkan "' . $p['product_name'] . '"? Produk tidak bisa dijual, riwayat tetap tersimpan.'
        : 'Aktifkan kembali "' . $p['product_name'] . '"?';
    return '<form method="post" action="/products/toggle" data-confirm="' . View::e($msg) . '" data-once class="inline">'
        . CsrfMiddleware::field()
        . '<input type="hidden" name="product_id" value="' . View::e($p['product_id']) . '">'
        . '<input type="hidden" name="active" value="' . $to . '">'
        . '<input type="hidden" name="back" value="' . View::e($self) . '">'
        . '<button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">'
        . $label . '</button></form>';
};
?>
<section class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold"><?= View::e($title) ?></h1>
            <p class="mt-1 text-sm text-slate-600"><?= (int) $result['total'] ?> produk ditemukan</p>
        </div>
        <?php if ($isOwner): ?>
            <a href="/products/create"
                class="rounded-lg bg-brand-600 px-4 py-3 text-sm font-medium text-white hover:bg-brand-700">+ Tambah produk</a>
        <?php endif; ?>
    </div>

    <form method="get" action="/products" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="lg:col-span-2">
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
        <div>
            <label for="stock" class="mb-1 block text-xs font-medium text-slate-600">Stok</label>
            <select id="stock" name="stock" class="<?= $input ?>">
                <option value="">Semua</option>
                <option value="low" <?= $filters['stock'] === 'low' ? 'selected' : '' ?>>Stok rendah</option>
                <option value="out" <?= $filters['stock'] === 'out' ? 'selected' : '' ?>>Habis</option>
            </select>
        </div>
        <?php if ($isOwner): ?>
            <div>
                <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                <select id="status" name="status" class="<?= $input ?>">
                    <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                    <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                    <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>>Semua</option>
                </select>
            </div>
        <?php endif; ?>
        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
            <button type="submit" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700">Terapkan</button>
            <a href="/products" class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-medium hover:bg-slate-50">Atur ulang</a>
        </div>
    </form>

    <?php if (!$items): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <p class="font-medium">Belum ada produk yang cocok</p>
            <p class="mt-1 text-sm text-slate-600">
                <?= $isOwner ? 'Ubah filter, atau tambahkan produk baru.' : 'Ubah filter pencarian.' ?>
            </p>
        </div>
    <?php else: ?>

        <!-- Tampilan HP: kartu -->
        <ul class="space-y-3 md:hidden">
            <?php foreach ($items as $p): ?>
                <li class="rounded-xl border border-slate-200 bg-white p-4 <?= $p['active'] ? '' : 'opacity-60' ?>">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-medium"><?= View::e($p['product_name']) ?></div>
                            <div class="text-xs text-slate-500"><?= View::e($p['sku']) ?> · <?= View::e($p['category_name']) ?></div>
                        </div>
                        <?= $p['active'] ? Ui::stockBadge($p['stock_status']) : Ui::badge('Nonaktif', 'slate') ?>
                    </div>
                    <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                        <div><dt class="text-xs text-slate-500">Harga jual</dt><dd class="font-medium"><?= Format::rupiah($p['selling_price']) ?></dd></div>
                        <div><dt class="text-xs text-slate-500">Stok</dt><dd class="font-medium"><?= Format::quantity($p['stock']) ?> <?= View::e($p['unit']) ?></dd></div>
                        <?php if ($isOwner): ?>
                            <div><dt class="text-xs text-slate-500">Modal rata-rata</dt><dd><?= Format::rupiah($p['average_cost']) ?></dd></div>
                            <div><dt class="text-xs text-slate-500">Stok minimum</dt><dd><?= Format::quantity($p['minimum_stock']) ?></dd></div>
                        <?php endif; ?>
                    </dl>
                    <?php if ($isOwner): ?>
                        <div class="mt-3 flex gap-2">
                            <a href="/products/edit?id=<?= View::e(rawurlencode($p['product_id'])) ?>"
                                class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">Ubah</a>
                            <?= $toggleForm($p) ?>
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <!-- Tampilan laptop: tabel -->
        <div class="hidden overflow-x-auto rounded-xl border border-slate-200 bg-white md:block">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Produk</th>
                        <th class="px-4 py-3 font-medium">Kategori</th>
                        <?php if ($isOwner): ?><th class="px-4 py-3 text-right font-medium">Modal</th><?php endif; ?>
                        <th class="px-4 py-3 text-right font-medium">Harga jual</th>
                        <th class="px-4 py-3 text-right font-medium">Stok</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <?php if ($isOwner): ?><th class="px-4 py-3 font-medium"><span class="sr-only">Aksi</span></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($items as $p): ?>
                        <tr class="<?= $p['active'] ? '' : 'opacity-60' ?>">
                            <td class="px-4 py-3">
                                <div class="font-medium"><?= View::e($p['product_name']) ?></div>
                                <div class="text-xs text-slate-500"><?= View::e($p['sku']) ?><?= $p['barcode'] !== '' ? ' · ' . View::e($p['barcode']) : '' ?></div>
                            </td>
                            <td class="px-4 py-3"><?= View::e($p['category_name']) ?></td>
                            <?php if ($isOwner): ?><td class="px-4 py-3 text-right"><?= Format::rupiah($p['average_cost']) ?></td><?php endif; ?>
                            <td class="px-4 py-3 text-right font-medium"><?= Format::rupiah($p['selling_price']) ?></td>
                            <td class="px-4 py-3 text-right"><?= Format::quantity($p['stock']) ?> <?= View::e($p['unit']) ?></td>
                            <td class="px-4 py-3"><?= $p['active'] ? Ui::stockBadge($p['stock_status']) : Ui::badge('Nonaktif', 'slate') ?></td>
                            <?php if ($isOwner): ?>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="/products/edit?id=<?= View::e(rawurlencode($p['product_id'])) ?>"
                                        class="mr-1 inline-block rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">Ubah</a>
                                    <?= $toggleForm($p) ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?= Ui::pagination($result['page'], $result['pages'], [
            'q' => $filters['q'], 'category_id' => $filters['category_id'],
            'stock' => $filters['stock'], 'status' => $filters['status'],
        ], '/products') ?>
    <?php endif; ?>
</section>
