<?php
use App\Core\View;
use App\Helpers\Format;
use App\Helpers\Ui;

$tabs = ['open' => 'Belum lunas', 'overdue' => 'Lewat tempo', 'unpaid' => 'Belum bayar', 'partial' => 'Dicicil', 'paid' => 'Lunas', 'all' => 'Semua'];
$tone = ['unpaid' => ['Belum bayar', 'red'], 'partial' => ['Dicicil', 'amber'], 'paid' => ['Lunas', 'green'], 'cancelled' => ['Dibatalkan', 'slate']];
?>
<section class="space-y-5">
    <div>
        <h1 class="text-2xl font-semibold">Piutang (Bon)</h1>
        <p class="mt-1 text-sm text-slate-600">Sisa utang dihitung dari total transaksi dikurangi pembayaran yang tercatat.</p>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3"><div class="text-xs text-slate-600">Total piutang</div><div class="text-xl font-semibold"><?= Format::rupiah($sum['outstanding']) ?></div></div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3"><div class="text-xs text-slate-600">Bon belum lunas</div><div class="text-xl font-semibold"><?= (int) $sum['open'] ?></div></div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3"><div class="text-xs text-slate-600">Pelanggan berutang</div><div class="text-xl font-semibold"><?= (int) $sum['customers'] ?></div></div>
        <div class="rounded-xl border <?= $sum['overdue'] ? 'border-red-300 bg-red-50' : 'border-slate-200 bg-white' ?> px-4 py-3"><div class="text-xs text-slate-600">Lewat tempo</div><div class="text-xl font-semibold"><?= (int) $sum['overdue'] ?> bon · <?= Format::rupiah($sum['overdue_amount']) ?></div></div>
    </div>

    <form method="get" action="/receivables" class="flex flex-wrap gap-2">
        <input type="hidden" name="status" value="<?= View::e($status) ?>">
        <label for="q" class="sr-only">Cari</label>
        <input id="q" name="q" type="search" value="<?= View::e($q) ?>" placeholder="Cari nama, no. HP, atau no. nota"
            class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100">
        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-medium hover:bg-slate-50">Cari</button>
    </form>

    <nav class="flex gap-1 overflow-x-auto" aria-label="Filter status">
        <?php foreach ($tabs as $k => $label): ?>
            <a href="/receivables?status=<?= $k ?>&q=<?= View::e(rawurlencode($q)) ?>" <?= $status === $k ? 'aria-current="page"' : '' ?>
                class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium <?= $status === $k ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$rows): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <p class="font-medium">Tidak ada bon pada filter ini</p>
            <p class="mt-1 text-sm text-slate-600">Bon dibuat dari layar kasir dengan memilih "Jual sebagai bon".</p>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
            <?php foreach ($rows as $r): [$lbl, $t] = $tone[$r['status']] ?? [$r['status'], 'slate']; ?>
                <li>
                    <a href="/receivables/view?id=<?= View::e(rawurlencode($r['receivable_id'])) ?>" class="flex flex-wrap items-center justify-between gap-2 p-4 hover:bg-slate-50">
                        <div class="min-w-0">
                            <div class="font-medium"><?= View::e($r['customer_name']) ?> <span class="text-sm font-normal text-slate-500">· <?= View::e($r['invoice']) ?></span></div>
                            <div class="text-xs text-slate-500">
                                <?= View::e($r['sale_date']) ?> · total <?= Format::rupiah($r['total']) ?> · dibayar <?= Format::rupiah($r['paid']) ?>
                                <?php if ($r['due_date'] !== ''): ?> · tempo <?= View::e($r['due_date']) ?><?php endif; ?>
                                <?php if ($r['overdue']): ?> (lewat <?= (int) $r['days_overdue'] ?> hari)<?php endif; ?>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <?= $r['overdue'] ? Ui::badge('Lewat tempo', 'red') : '' ?>
                            <?= Ui::badge($lbl, $t) ?>
                            <span class="text-lg font-semibold"><?= Format::rupiah($r['outstanding']) ?></span>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
