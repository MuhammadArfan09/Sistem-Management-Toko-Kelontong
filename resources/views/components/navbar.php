<?php
use App\Core\Session;
use App\Core\View;
use App\Middleware\CsrfMiddleware;

$appName = $GLOBALS['config']['app']['name'] ?? 'Toko Fanfin';
$navUser = Session::user();
$roleLabel = ['owner' => 'Pemilik', 'cashier' => 'Kasir'];
$path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

// Hanya menu yang sudah berfungsi. Menu baru ditambahkan di tiap tahap.
$navW = !empty($wide) ? 'max-w-7xl' : 'max-w-5xl';
$menu = [];
if ($navUser !== null) {
    $menu[] = ['/dashboard', 'Dashboard'];
    $menu[] = ['/cashier', 'Kasir'];
    if ($navUser['role'] === 'owner') {
        $menu[] = ['/products', 'Produk'];
        $menu[] = ['/categories', 'Kategori'];
        $menu[] = ['/inventory', 'Inventaris'];
        $menu[] = ['/purchases', 'Pembelian'];
        $menu[] = ['/suppliers', 'Pemasok'];
        $menu[] = ['/customers', 'Pelanggan'];
        $menu[] = ['/receivables', 'Piutang'];
        $menu[] = ['/sales', 'Riwayat Transaksi'];
        $menu[] = ['/expenses', 'Pengeluaran'];
        $menu[] = ['/reports', 'Laporan'];
    } else {
        $menu[] = ['/sales', 'Riwayat Transaksi'];
        if (\App\Core\Permissions::canManageReceivables($navUser)) {
            $menu[] = ['/receivables', 'Piutang'];
        }
        $menu[] = ['/products', 'Produk dan Stok'];
    }
}
?>
<header class="border-b border-slate-200 bg-white print:hidden">
    <div class="mx-auto flex h-14 <?= $navW ?> items-center justify-between gap-3 px-4">
        <a href="/" class="text-base font-semibold text-brand-700"><?= View::e($appName) ?></a>

        <?php if ($navUser !== null): ?>
            <div class="flex items-center gap-3">
                <div class="text-right leading-tight">
                    <div class="max-w-[9rem] truncate text-sm font-medium"><?= View::e($navUser['full_name']) ?></div>
                    <div class="text-xs text-slate-500"><?= View::e($roleLabel[$navUser['role']] ?? $navUser['role']) ?></div>
                </div>
                <form method="post" action="/logout">
                    <?= CsrfMiddleware::field() ?>
                    <button type="submit"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">
                        Keluar
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($menu): ?>
        <nav class="border-t border-slate-100" aria-label="Menu utama">
            <ul class="mx-auto flex <?= $navW ?> gap-1 overflow-x-auto px-3 py-1">
                <?php foreach ($menu as [$href, $label]):
                    $active = $path === $href || ($href !== '/dashboard' && str_starts_with($path, $href)); ?>
                    <li class="shrink-0">
                        <a href="<?= View::e($href) ?>"
                            <?= $active ? 'aria-current="page"' : '' ?>
                            class="block rounded-lg px-3 py-2.5 text-sm font-medium <?= $active ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-50' ?>">
                            <?= View::e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>
</header>
