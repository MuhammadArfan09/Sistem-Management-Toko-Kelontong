<?php use App\Core\View; ?>
<div class="rounded-xl border border-slate-200 bg-white p-8 text-center">
    <p class="text-4xl font-semibold text-slate-300"><?= (int) ($status ?? 500) ?></p>
    <h1 class="mt-2 text-lg font-semibold">Tidak dapat dilanjutkan</h1>
    <p class="mt-2 text-sm text-slate-600"><?= View::e($message ?? 'Terjadi kesalahan.') ?></p>
    <a href="/" class="mt-4 inline-block rounded-lg bg-brand-600 px-4 py-3 text-sm font-medium text-white hover:bg-brand-700">Kembali</a>
</div>
