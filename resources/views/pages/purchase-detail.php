<?php
use App\Core\View;
use App\Helpers\Format;
?>
<section class="mx-auto max-w-2xl space-y-5">
    <div>
        <a href="/purchases" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke pembelian</a>
        <h1 class="mt-2 text-2xl font-semibold"><?= View::e($purchase['purchase_number']) ?></h1>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <dl class="grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-slate-500">Pemasok</dt><dd class="font-medium"><?= View::e($supplier_name) ?></dd></div>
            <div><dt class="text-xs text-slate-500">Tanggal pembelian</dt><dd class="font-medium"><?= View::e($purchase['purchase_date']) ?></dd></div>
            <div><dt class="text-xs text-slate-500">Dicatat oleh</dt><dd><?= View::e($user_name) ?></dd></div>
            <div><dt class="text-xs text-slate-500">Status</dt><dd><?= $purchase['status'] === 'cancelled' ? 'Dibatalkan' : 'Selesai (dibayar)' ?></dd></div>
            <?php if ($purchase['notes'] !== ''): ?>
                <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Catatan</dt><dd><?= View::e($purchase['notes']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <ul class="divide-y divide-slate-100">
            <?php foreach ($items as $it): ?>
                <li class="flex items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <div class="font-medium"><?= View::e($it['product_name_snapshot']) ?></div>
                        <div class="text-xs text-slate-500"><?= Format::quantity($it['quantity']) ?> <?= View::e($it['unit_snapshot']) ?> × <?= Format::rupiah($it['purchase_price']) ?></div>
                    </div>
                    <div class="font-semibold"><?= Format::rupiah($it['subtotal']) ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-4 py-3">
            <span class="font-medium">Total</span>
            <span class="text-xl font-semibold"><?= Format::rupiah($purchase['total_amount']) ?></span>
        </div>
    </div>

    <p class="text-sm text-slate-600">
        Stok dan modal rata-rata produk sudah diperbarui. Lihat <a class="underline" href="/inventory/movements">Riwayat Stok</a>.
    </p>
</section>
