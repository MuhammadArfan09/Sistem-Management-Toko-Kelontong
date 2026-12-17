<?php
use App\Core\View;
use App\Helpers\Format;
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
            <h1 class="text-2xl font-semibold">Pelanggan</h1>
            <p class="mt-1 text-sm text-slate-600"><?= count($customers) ?> pelanggan<?= $q !== '' ? ' (hasil pencarian)' : '' ?></p>
        </div>
        <a href="/receivables" class="rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-medium hover:bg-slate-50">Lihat piutang</a>
    </div>

    <form method="post" action="/customers/save" data-once novalidate
        class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
        <?= CsrfMiddleware::field() ?>
        <input type="hidden" name="customer_id" value="<?= $isEdit ? View::e($editing['customer_id']) : '' ?>">
        <div>
            <label for="customer_name" class="mb-1 block text-sm font-medium"><?= $isEdit ? 'Ubah nama pelanggan' : 'Nama pelanggan baru' ?></label>
            <input id="customer_name" name="customer_name" type="text" maxlength="100" required value="<?= $val('customer_name') ?>" class="<?= $input('customer_name') ?>">
            <?= $err('customer_name') ?>
        </div>
        <div>
            <label for="phone" class="mb-1 block text-sm font-medium">No. HP <span class="font-normal text-slate-500">(opsional)</span></label>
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
            <button type="submit" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700 disabled:opacity-50"><?= $isEdit ? 'Simpan' : 'Tambah pelanggan' ?></button>
            <?php if ($isEdit): ?><a href="/customers" class="rounded-lg border border-slate-300 px-4 py-3 text-sm font-medium hover:bg-slate-50">Batal</a><?php endif; ?>
        </div>
    </form>

    <form method="get" action="/customers" class="flex gap-2">
        <label for="q" class="sr-only">Cari pelanggan</label>
        <input id="q" name="q" type="search" value="<?= View::e($q) ?>" placeholder="Cari nama atau nomor HP"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100">
        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-medium hover:bg-slate-50">Cari</button>
    </form>

    <?php if (!$customers): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <p class="font-medium"><?= $q !== '' ? 'Pelanggan tidak ditemukan' : 'Belum ada pelanggan' ?></p>
            <p class="mt-1 text-sm text-slate-600">Pelanggan juga bisa ditambahkan langsung dari layar kasir saat transaksi bon.</p>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
            <?php foreach ($customers as $c): $o = $owed[$c['customer_id']] ?? 0; ?>
                <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <div class="font-medium"><?= View::e($c['customer_name']) ?></div>
                        <div class="text-xs text-slate-500"><?= View::e(implode(' · ', array_filter([$c['phone'], $c['address'], $c['notes']]))) ?></div>
                    </div>
                    <div class="flex items-center gap-2">
                        <?php if ($o > 0): ?><span class="text-sm font-semibold text-red-700">Utang <?= Format::rupiah($o) ?></span><?php endif; ?>
                        <a href="/customers/view?id=<?= View::e(rawurlencode($c['customer_id'])) ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">Rincian</a>
                        <a href="/customers?edit=<?= View::e(rawurlencode($c['customer_id'])) ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">Ubah</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
