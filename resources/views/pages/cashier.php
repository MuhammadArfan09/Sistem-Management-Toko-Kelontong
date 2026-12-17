<?php
use App\Core\View;
use App\Middleware\CsrfMiddleware;

$field = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100';
?>
<section id="pos" data-owner="<?= $isOwner ? '1' : '0' ?>" data-csrf="<?= View::e(CsrfMiddleware::token()) ?>"
    class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_26rem]">

    <!-- Kiri: pencarian dan produk -->
    <div class="space-y-3">
        <div class="grid gap-3 sm:grid-cols-[1fr_14rem]">
            <div>
                <label for="pos-search" class="sr-only">Cari produk</label>
                <input id="pos-search" type="search" autocomplete="off" autofocus
                    placeholder="Cari nama, SKU, atau scan barcode lalu Enter"
                    class="<?= $field ?>">
            </div>
            <div>
                <label for="pos-category" class="sr-only">Kategori</label>
                <select id="pos-category" class="<?= $field ?>"><option value="">Semua kategori</option></select>
            </div>
        </div>

        <div id="pos-status" class="text-sm text-slate-600" role="status" aria-live="polite">Memuat produk...</div>
        <div id="pos-products" class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-4"></div>
    </div>

    <!-- Kanan: keranjang dan pembayaran -->
    <aside class="space-y-3 lg:sticky lg:top-4 lg:self-start">
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <h2 class="font-medium">Keranjang</h2>
                <button id="clear-btn" type="button" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Kosongkan</button>
            </div>

            <p id="cart-empty" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada produk. Pilih produk di sebelah kiri.</p>
            <ul id="cart-items" class="max-h-[40vh] divide-y divide-slate-100 overflow-y-auto"></ul>

            <div class="space-y-2 border-t border-slate-100 px-4 py-3 text-sm">
                <div class="flex justify-between"><span class="text-slate-600">Subtotal</span><span id="cart-subtotal">Rp0</span></div>
                <?php if ($isOwner): ?>
                    <div class="flex items-center justify-between gap-3">
                        <label for="discount-input" class="text-slate-600">Diskon (Rp)</label>
                        <input id="discount-input" type="text" inputmode="numeric" autocomplete="off" placeholder="0"
                            class="w-32 rounded-lg border border-slate-300 px-3 py-2 text-right focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    </div>
                <?php endif; ?>
                <div class="flex items-baseline justify-between border-t border-slate-100 pt-2">
                    <span class="font-medium">Total</span>
                    <span id="cart-total" class="text-2xl font-semibold">Rp0</span>
                </div>
            </div>
        </div>

        <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-3 py-3 text-sm font-medium hover:bg-slate-50">
                <input id="credit-toggle" type="checkbox" class="h-5 w-5 rounded border-slate-300">
                Jual sebagai bon (utang)
            </label>

            <div id="credit-box" class="hidden space-y-3 rounded-lg border border-amber-200 bg-amber-50 p-3">
                <div>
                    <label for="cust-search" class="mb-1 block text-sm font-medium">Pelanggan</label>
                    <input id="cust-search" type="search" autocomplete="off" placeholder="Cari nama atau no. HP" class="<?= $field ?>">
                    <select id="cust-select" size="4" aria-label="Pilih pelanggan" class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-sm"></select>
                    <p id="cust-chosen" class="mt-1 text-sm font-medium text-green-800"></p>
                    <button id="cust-new-toggle" type="button" class="mt-1 text-sm text-brand-700 underline">+ Pelanggan baru</button>
                </div>
                <div id="cust-new" class="hidden space-y-2 rounded-lg border border-slate-200 bg-white p-3">
                    <input id="cust-new-name" type="text" maxlength="100" placeholder="Nama pelanggan" aria-label="Nama pelanggan baru" class="<?= $field ?>">
                    <input id="cust-new-phone" type="tel" maxlength="20" placeholder="No. HP (opsional)" aria-label="No. HP pelanggan baru" class="<?= $field ?>">
                    <p id="cust-new-error" class="hidden text-sm text-red-700" role="alert"></p>
                    <button id="cust-new-save" type="button" class="w-full rounded-lg bg-slate-800 px-4 py-3 text-sm font-medium text-white hover:bg-slate-900 disabled:opacity-50">Simpan pelanggan</button>
                </div>
                <div>
                    <label for="due-input" class="mb-1 block text-sm font-medium">Jatuh tempo <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input id="due-input" type="date" class="<?= $field ?>">
                </div>
                <div>
                    <label for="down-input" class="mb-1 block text-sm font-medium">Uang muka (Rp) <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input id="down-input" type="text" inputmode="numeric" autocomplete="off" class="<?= $field ?>">
                    <div class="mt-1 flex justify-between text-sm"><span class="text-slate-600">Sisa utang</span><span id="credit-left" class="font-semibold text-red-700">Rp0</span></div>
                </div>
            </div>

            <fieldset>
                <legend id="method-legend" class="mb-2 text-sm font-medium">Metode pembayaran</legend>
                <div class="grid grid-cols-3 gap-2" id="pay-methods">
                    <?php foreach (['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'] as $val => $label): ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="method" value="<?= $val ?>" class="peer sr-only" <?= $val === 'cash' ? 'checked' : '' ?>>
                            <span class="block rounded-lg border border-slate-300 px-3 py-3 text-center text-sm font-medium peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"><?= $label ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <div id="cash-box" class="space-y-2">
                <label for="received-input" class="block text-sm font-medium">Uang diterima (Rp)</label>
                <input id="received-input" type="text" inputmode="numeric" autocomplete="off" class="<?= $field ?>">
                <div id="quick-amounts" class="flex flex-wrap gap-2"></div>
                <div class="flex justify-between text-sm">
                    <span id="change-label" class="text-slate-600">Kembalian</span>
                    <span id="change-value" class="font-semibold">Rp0</span>
                </div>
            </div>

            <div id="pos-message" class="hidden rounded-lg border px-3 py-2 text-sm" role="alert"></div>

            <button id="pay-btn" type="button" disabled
                class="w-full rounded-lg bg-brand-600 px-4 py-4 text-base font-semibold text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-40">
                <span id="pay-label">Bayar</span>
            </button>
        </div>
    </aside>
</section>
