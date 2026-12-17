<?php
use App\Core\View;
use App\Middleware\CsrfMiddleware;
?>
<form method="post" action="/login" data-once
    class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-medium">Masuk</h2>

    <?php if (!empty($error)): ?>
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            <?= View::e($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($info)): ?>
        <div role="status" class="rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
            <?= View::e($info) ?>
        </div>
    <?php endif; ?>

    <?= CsrfMiddleware::field() ?>

    <div>
        <label for="username" class="mb-1 block text-sm font-medium">Username</label>
        <input id="username" name="username" type="text" required autofocus
            autocomplete="username" autocapitalize="none" spellcheck="false"
            value="<?= View::e($old ?? '') ?>"
            class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100">
    </div>

    <div>
        <label for="password" class="mb-1 block text-sm font-medium">Password</label>
        <input id="password" name="password" type="password" required
            autocomplete="current-password"
            class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100">
    </div>

    <button type="submit"
        class="w-full rounded-lg bg-brand-600 px-4 py-3 text-base font-medium text-white hover:bg-brand-700 disabled:opacity-50">
        Masuk
    </button>
</form>
