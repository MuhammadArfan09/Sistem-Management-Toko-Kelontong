<?php
use App\Core\View;
use App\Helpers\Format;

$card = fn (string $label, string $value, string $note = '', string $cls = '') =>
    '<div class="rounded-xl border border-slate-200 bg-white px-4 py-3"><div class="text-xs text-slate-600">' . View::e($label)
    . '</div><div class="text-xl font-semibold ' . $cls . '">' . $value . '</div>'
    . ($note !== '' ? '<div class="text-xs text-slate-500">' . View::e($note) . '</div>' : '') . '</div>';
?>
<section class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Halo, <?= View::e($user['full_name']) ?></h1>
            <p class="mt-1 text-sm text-slate-600"><?= View::e(date('d-m-Y')) ?> · <?= $isOwner ? 'Pemilik' : 'Kasir' ?></p>
        </div>
        <a href="/cashier" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-medium text-white hover:bg-brand-700">Buka Kasir</a>
    </div>

    <?php if ($loadError): ?>
        <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Ringkasan belum bisa dimuat (koneksi ke Google Sheets bermasalah). Muat ulang halaman. Kasir dan menu lain tetap bisa dicoba.
        </div>
    <?php elseif ($dash !== null && !$isOwner): ?>
        <div class="grid grid-cols-2 gap-3">
            <?= $card('Transaksi Anda hari ini', (string) $dash['count']) ?>
            <?= $card('Total penjualan Anda hari ini', Format::rupiah($dash['total'])) ?>
        </div>
    <?php elseif ($dash !== null): $t = $dash['today']; $w = $dash['week']; $s = $dash['snapshot']; ?>
        <div>
            <h2 class="mb-2 font-medium">Hari ini</h2>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <?= $card('Omzet', Format::rupiah($t['revenue']), $t['count'] . ' transaksi') ?>
                <?= $card('Laba kotor', Format::rupiah($t['gross'])) ?>
                <?= $card('Uang masuk', Format::rupiah($t['cash'])) ?>
                <?= $card('Pengeluaran', Format::rupiah($t['expenses'])) ?>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="mb-2 font-medium">7 hari terakhir</h2>
            <div class="h-56"><canvas role="img" aria-label="Grafik omzet dan laba kotor 7 hari terakhir" data-chart="<?= View::e(json_encode([
                'type' => 'bar', 'labels' => array_map(fn ($d) => substr($d, 8, 2) . '/' . substr($d, 5, 2), array_keys($w['daily'])),
                'datasets' => [
                    ['label' => 'Omzet', 'data' => array_column($w['daily'], 'revenue'), 'color' => '#0d9488'],
                    ['label' => 'Laba kotor', 'data' => array_column($w['daily'], 'gross'), 'color' => '#2563eb'],
                ],
            ], JSON_UNESCAPED_UNICODE)) ?>"></canvas></div>
            <p class="mt-2 text-xs text-slate-500">Total 7 hari: omzet <?= Format::rupiah($w['revenue']) ?>, laba kotor <?= Format::rupiah($w['gross']) ?>, laba bersih <?= Format::rupiah($w['net']) ?>. <a class="underline" href="/reports">Laporan lengkap</a></p>
        </div>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <a href="/receivables" class="block"><?= $card('Total piutang', Format::rupiah($s['receivable']['outstanding']), $s['receivable']['open'] . ' bon belum lunas') ?></a>
            <a href="/receivables?status=overdue" class="block"><?= $card('Piutang lewat tempo', Format::rupiah($s['receivable']['overdue_amount']), $s['receivable']['overdue'] . ' bon', $s['receivable']['overdue'] ? 'text-red-700' : '') ?></a>
            <a href="/inventory" class="block"><?= $card('Stok menipis / habis', $s['low_count'] . ' / ' . $s['out'], '', $s['low_count'] ? 'text-amber-700' : '') ?></a>
            <?= $card('Nilai stok (modal)', Format::rupiah($s['stock_value'])) ?>
        </div>

        <?php if ($s['low']): ?>
            <div class="rounded-xl border border-slate-200 bg-white">
                <h2 class="border-b border-slate-100 px-4 py-3 font-medium">Perlu dibeli</h2>
                <ul class="divide-y divide-slate-100 text-sm">
                    <?php foreach (array_slice($s['low'], 0, 5) as $p): ?>
                        <li class="flex justify-between px-4 py-2"><span><?= View::e($p['name']) ?></span><span class="<?= $p['stock'] <= 0 ? 'font-semibold text-red-700' : 'text-amber-700' ?>"><?= Format::quantity($p['stock']) ?> <?= View::e($p['unit']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="flex flex-wrap gap-2 text-sm">
            <a href="/setup-check" class="rounded-lg border border-slate-300 px-4 py-3 font-medium hover:bg-slate-50">Uji koneksi Google Sheets</a>
        </div>
    <?php endif; ?>
</section>
