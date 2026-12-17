<?php
use App\Core\View;
use App\Helpers\Format;
use App\Services\ExpenseService;

$plain = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100';
$cats = ExpenseService::CATEGORIES;
$ml = ['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'];
$today = date('Y-m-d');
$presets = [
    'Hari ini'  => [$today, $today],
    '7 hari'    => [date('Y-m-d', strtotime('-6 days')), $today],
    'Bulan ini' => [date('Y-m-01'), $today],
    'Bulan lalu' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month'))],
];
$card = fn (string $label, string $value, string $note = '', string $cls = '') =>
    '<div class="rounded-xl border border-slate-200 bg-white px-4 py-3"><div class="text-xs text-slate-600">' . View::e($label)
    . '</div><div class="text-xl font-semibold ' . $cls . '">' . $value . '</div>'
    . ($note !== '' ? '<div class="text-xs text-slate-500">' . View::e($note) . '</div>' : '') . '</div>';
?>
<section class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">Laporan</h1>
        <p class="mt-1 text-sm text-slate-600">Dihitung ulang dari data transaksi. Menurut tanggal transaksi (penjualan) dan tanggal catat (pengeluaran).</p>
    </div>

    <form method="get" action="/reports" class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
        <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
            <div><label for="from" class="mb-1 block text-xs font-medium text-slate-600">Dari tanggal</label><input id="from" name="from" type="date" value="<?= View::e($from) ?>" class="<?= $plain ?>"></div>
            <div><label for="to" class="mb-1 block text-xs font-medium text-slate-600">Sampai tanggal</label><input id="to" name="to" type="date" value="<?= View::e($to) ?>" class="<?= $plain ?>"></div>
            <div class="flex items-end"><button type="submit" class="w-full rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700">Tampilkan</button></div>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($presets as $label => [$a, $b]): ?>
                <a href="/reports?from=<?= $a ?>&to=<?= $b ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50"><?= View::e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </form>

    <?php if ($error): ?>
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= View::e($error) ?></div>
    <?php else: ?>
        <p class="text-sm text-slate-600">Periode <strong><?= View::e($r['from']) ?></strong> s/d <strong><?= View::e($r['to']) ?></strong> (<?= (int) $r['days'] ?> hari)</p>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <?= $card('Omzet', Format::rupiah($r['revenue']), $r['count'] . ' transaksi, rata-rata ' . Format::rupiah($r['avg_basket'])) ?>
            <?= $card('Modal barang terjual (HPP)', Format::rupiah($r['cogs'])) ?>
            <?= $card('Laba kotor', Format::rupiah($r['gross']), 'Margin ' . str_replace('.', ',', (string) $r['margin']) . '%', $r['gross'] < 0 ? 'text-red-700' : '') ?>
            <?= $card('Pengeluaran', Format::rupiah($r['expenses'])) ?>
            <?= $card('Laba bersih', Format::rupiah($r['net']), 'Laba kotor - pengeluaran', $r['net'] < 0 ? 'text-red-700' : 'text-green-700') ?>
            <?= $card('Uang masuk', Format::rupiah($r['cash_in']), 'Pembayaran diterima (bon dihitung saat dibayar)') ?>
            <?= $card('Belanja barang', Format::rupiah($r['purchases']), 'Pembelian; tidak mengurangi laba') ?>
            <?= $card('Diskon diberikan', Format::rupiah($r['discount'])) ?>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="mb-2 font-medium">Per hari</h2>
            <div class="h-64"><canvas aria-label="Grafik omzet, laba kotor, dan pengeluaran per hari" role="img" data-chart="<?= View::e(json_encode([
                'type' => 'line', 'labels' => array_map(fn ($d) => substr($d, 8, 2) . '/' . substr($d, 5, 2), array_keys($r['daily'])),
                'datasets' => [
                    ['label' => 'Omzet', 'data' => array_column($r['daily'], 'revenue'), 'color' => '#0d9488'],
                    ['label' => 'Laba kotor', 'data' => array_column($r['daily'], 'gross'), 'color' => '#2563eb'],
                    ['label' => 'Pengeluaran', 'data' => array_column($r['daily'], 'expenses'), 'color' => '#d97706'],
                ],
            ], JSON_UNESCAPED_UNICODE)) ?>"></canvas></div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white">
                <h2 class="border-b border-slate-100 px-4 py-3 font-medium">Produk terlaris (berdasarkan omzet)</h2>
                <?php if (!$r['top']): ?><p class="px-4 py-6 text-center text-sm text-slate-500">Belum ada penjualan.</p><?php else: ?>
                    <div class="overflow-x-auto"><table class="w-full text-sm">
                        <thead class="text-left text-xs text-slate-500"><tr><th class="px-4 py-2">Produk</th><th class="px-2 py-2 text-right">Terjual</th><th class="px-2 py-2 text-right">Omzet</th><th class="px-4 py-2 text-right">Laba</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                        <?php foreach ($r['top'] as $t): ?>
                            <tr><td class="px-4 py-2"><?= View::e($t['name']) ?></td>
                                <td class="px-2 py-2 text-right"><?= Format::quantity($t['qty']) ?> <?= View::e($t['unit']) ?></td>
                                <td class="px-2 py-2 text-right"><?= Format::rupiah($t['revenue']) ?></td>
                                <td class="px-4 py-2 text-right"><?= Format::rupiah($t['revenue'] - $t['cogs']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody></table></div>
                <?php endif; ?>
            </div>

            <div class="space-y-6">
                <div class="rounded-xl border border-slate-200 bg-white">
                    <h2 class="border-b border-slate-100 px-4 py-3 font-medium">Pengeluaran per kategori</h2>
                    <?php if (!$r['by_category']): ?><p class="px-4 py-6 text-center text-sm text-slate-500">Tidak ada pengeluaran.</p><?php else: ?>
                        <div class="p-4"><div class="h-48"><canvas aria-label="Grafik pengeluaran per kategori" role="img" data-chart="<?= View::e(json_encode([
                            'type' => 'bar', 'horizontal' => true,
                            'labels' => array_map(fn ($k) => $cats[$k] ?? $k, array_keys($r['by_category'])),
                            'datasets' => [['label' => 'Pengeluaran', 'data' => array_values($r['by_category']), 'color' => '#d97706']],
                        ], JSON_UNESCAPED_UNICODE)) ?>"></canvas></div></div>
                        <ul class="divide-y divide-slate-100 border-t border-slate-100 text-sm">
                            <?php foreach ($r['by_category'] as $k => $v): ?><li class="flex justify-between px-4 py-2"><span><?= View::e($cats[$k] ?? $k) ?></span><span class="font-medium"><?= Format::rupiah($v) ?></span></li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white">
                    <h2 class="border-b border-slate-100 px-4 py-3 font-medium">Uang masuk per metode</h2>
                    <?php if (!$r['by_method']): ?><p class="px-4 py-6 text-center text-sm text-slate-500">Belum ada pembayaran.</p><?php else: ?>
                        <ul class="divide-y divide-slate-100 text-sm">
                            <?php foreach ($r['by_method'] as $k => $v): ?><li class="flex justify-between px-4 py-2"><span><?= View::e($ml[$k] ?? $k) ?></span><span class="font-medium"><?= Format::rupiah($v) ?></span></li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <h2 class="border-b border-slate-100 px-4 py-3 font-medium">Rincian per hari</h2>
            <div class="max-h-96 overflow-auto"><table class="w-full text-sm">
                <thead class="sticky top-0 bg-slate-50 text-left text-xs text-slate-500"><tr><th class="px-4 py-2">Tanggal</th><th class="px-2 py-2 text-right">Transaksi</th><th class="px-2 py-2 text-right">Omzet</th><th class="px-2 py-2 text-right">Laba kotor</th><th class="px-2 py-2 text-right">Pengeluaran</th><th class="px-4 py-2 text-right">Uang masuk</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach (array_reverse($r['daily'], true) as $d => $x): ?>
                    <tr><td class="px-4 py-2"><?= View::e($d) ?></td><td class="px-2 py-2 text-right"><?= (int) $x['count'] ?></td>
                        <td class="px-2 py-2 text-right"><?= Format::rupiah($x['revenue']) ?></td><td class="px-2 py-2 text-right"><?= Format::rupiah($x['gross']) ?></td>
                        <td class="px-2 py-2 text-right"><?= Format::rupiah($x['expenses']) ?></td><td class="px-4 py-2 text-right"><?= Format::rupiah($x['cash']) ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
        </div>
    <?php endif; ?>

    <?php if ($snapshot): ?>
        <div>
            <h2 class="mb-2 font-medium">Kondisi saat ini <span class="text-sm font-normal text-slate-500">(tidak tergantung periode)</span></h2>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <?= $card('Nilai stok (modal)', Format::rupiah($snapshot['stock_value']), $snapshot['products'] . ' produk aktif') ?>
                <?= $card('Stok menipis / habis', $snapshot['low_count'] . ' / ' . $snapshot['out'], '', $snapshot['low_count'] ? 'text-amber-700' : '') ?>
                <?= $card('Total piutang', Format::rupiah($snapshot['receivable']['outstanding']), $snapshot['receivable']['open'] . ' bon, ' . $snapshot['receivable']['customers'] . ' pelanggan') ?>
                <?= $card('Piutang lewat tempo', Format::rupiah($snapshot['receivable']['overdue_amount']), $snapshot['receivable']['overdue'] . ' bon', $snapshot['receivable']['overdue'] ? 'text-red-700' : '') ?>
            </div>
            <?php if ($snapshot['low']): ?>
                <ul class="mt-3 divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white text-sm">
                    <?php foreach ($snapshot['low'] as $p): ?><li class="flex justify-between px-4 py-2"><span><?= View::e($p['name']) ?></span><span class="<?= $p['stock'] <= 0 ? 'font-semibold text-red-700' : 'text-amber-700' ?>"><?= Format::quantity($p['stock']) ?> <?= View::e($p['unit']) ?> (min. <?= Format::quantity($p['min']) ?>)</span></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
