<?php
use App\Core\View;
use App\Helpers\Format;
use App\Helpers\Ui;

$owed = array_sum(array_map(fn ($r) => $r['outstanding'], $rows));
$tone = ['unpaid' => ['Belum bayar', 'red'], 'partial' => ['Dicicil', 'amber'], 'paid' => ['Lunas', 'green'], 'cancelled' => ['Dibatalkan', 'slate']];
?>
<section class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="/customers" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke pelanggan</a>
        <h1 class="mt-2 text-2xl font-semibold"><?= View::e($customer['customer_name']) ?></h1>
        <p class="text-sm text-slate-600"><?= View::e(implode(' · ', array_filter([$customer['phone'], $customer['address'], $customer['notes']]))) ?></p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
        <div class="text-xs text-slate-600">Total sisa utang</div>
        <div class="text-2xl font-semibold <?= $owed > 0 ? 'text-red-700' : '' ?>"><?= Format::rupiah($owed) ?></div>
    </div>

    <?php if (!$rows): ?>
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">Pelanggan ini belum pernah berutang.</div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
            <?php foreach ($rows as $r): [$lbl, $t] = $tone[$r['status']] ?? [$r['status'], 'slate']; ?>
                <li>
                    <a href="/receivables/view?id=<?= View::e(rawurlencode($r['receivable_id'])) ?>" class="flex flex-wrap items-center justify-between gap-2 p-4 hover:bg-slate-50">
                        <div>
                            <div class="font-medium"><?= View::e($r['invoice']) ?></div>
                            <div class="text-xs text-slate-500"><?= View::e($r['sale_date']) ?> · total <?= Format::rupiah($r['total']) ?> · dibayar <?= Format::rupiah($r['paid']) ?></div>
                        </div>
                        <div class="flex items-center gap-2">
                            <?= $r['overdue'] ? Ui::badge('Lewat tempo', 'red') : '' ?>
                            <?= Ui::badge($lbl, $t) ?>
                            <span class="font-semibold"><?= Format::rupiah($r['outstanding']) ?></span>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
