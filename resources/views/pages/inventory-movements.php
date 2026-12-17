<?php
use App\Core\View;
use App\Helpers\Format;
use App\Helpers\Ui;

$items = $result['items'];
$input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100';
$typeLabel = ['IN' => ['Masuk', 'green'], 'OUT' => ['Keluar', 'amber'], 'ADJUSTMENT' => ['Penyesuaian', 'slate']];
$refLabel = ['sale' => 'Penjualan', 'purchase' => 'Pembelian', 'manual' => 'Manual', 'cancellation' => 'Pembatalan'];
?>
<section class="space-y-5">
    <div>
        <a href="/inventory" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke inventaris</a>
        <h1 class="mt-2 text-2xl font-semibold">Riwayat Stok</h1>
        <p class="mt-1 text-sm text-slate-600"><?= (int) $result['total'] ?> catatan</p>
    </div>

    <form method="get" action="/inventory/movements" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-[2fr_1fr_auto]">
        <div>
            <label for="product_id" class="mb-1 block text-xs font-medium text-slate-600">Produk</label>
            <select id="product_id" name="product_id" class="<?= $input ?>">
                <option value="">Semua produk</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= View::e($p['product_id']) ?>" <?= $filters['product_id'] === $p['product_id'] ? 'selected' : '' ?>>
                        <?= View::e($p['product_name']) ?> (<?= View::e($p['sku']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="type" class="mb-1 block text-xs font-medium text-slate-600">Jenis</label>
            <select id="type" name="type" class="<?= $input ?>">
                <option value="">Semua</option>
                <option value="IN" <?= $filters['type'] === 'IN' ? 'selected' : '' ?>>Stok masuk</option>
                <option value="OUT" <?= $filters['type'] === 'OUT' ? 'selected' : '' ?>>Stok keluar</option>
                <option value="ADJUSTMENT" <?= $filters['type'] === 'ADJUSTMENT' ? 'selected' : '' ?>>Penyesuaian</option>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700">Terapkan</button>
        </div>
    </form>

    <?php if (!$items): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <p class="font-medium">Belum ada catatan</p>
            <p class="mt-1 text-sm text-slate-600">Setiap perubahan stok akan tercatat di sini.</p>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
            <?php foreach ($items as $m):
                [$tl, $tone] = $typeLabel[$m['movement_type']] ?? [$m['movement_type'], 'slate'];
                $qty = (float) $m['quantity'];
                $sign = $qty > 0 ? '+' : ''; ?>
                <li class="p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-medium"><?= View::e($m['product_name']) ?></div>
                            <div class="text-xs text-slate-500">
                                <?= View::e($m['created_at']) ?> · <?= View::e($m['user_name']) ?> · <?= View::e($refLabel[$m['reference_type']] ?? $m['reference_type']) ?>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-semibold <?= $qty < 0 ? 'text-red-700' : 'text-green-700' ?>">
                                <?= $sign . Format::quantity($qty) ?> <span class="text-sm font-normal text-slate-500"><?= View::e($m['unit']) ?></span>
                            </div>
                            <div class="text-xs text-slate-500"><?= Format::quantity($m['stock_before']) ?> → <?= Format::quantity($m['stock_after']) ?></div>
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <?= Ui::badge($tl, $tone) ?>
                        <?php if ($m['notes'] !== ''): ?><span class="text-sm text-slate-600"><?= View::e($m['notes']) ?></span><?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?= Ui::pagination($result['page'], $result['pages'], [
            'product_id' => $filters['product_id'], 'type' => $filters['type'],
        ], '/inventory/movements') ?>
    <?php endif; ?>
</section>
