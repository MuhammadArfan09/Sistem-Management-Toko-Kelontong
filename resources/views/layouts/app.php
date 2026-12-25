<?php
use App\Core\Session;
use App\Core\View;
use App\Middleware\CsrfMiddleware;

$appName = $GLOBALS['config']['app']['name'] ?? 'Toko Sembako';
$flashSuccess = Session::pull('success');
$flashError = Session::pull('error');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#15803d">

    <link rel="apple-touch-icon" href="/icons/icon-180.png">

    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="csrf-token" content="<?= View::e(CsrfMiddleware::token()) ?>">
    <title><?= View::e($title ?? 'Beranda') ?> · <?= View::e($appName) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <?php require __DIR__ . '/../components/navbar.php'; ?>
    <main class="mx-auto w-full <?= !empty($wide) ? 'max-w-7xl' : 'max-w-5xl' ?> px-4 py-6 sm:py-8">
        <?php if ($flashSuccess): ?>
            <div role="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                <?= View::e($flashSuccess) ?>
            </div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <?= View::e($flashError) ?>
            </div>
        <?php endif; ?>
        <?= $content ?>
    </main>
    <script src="/assets/js/app.js"></script>
    <?php foreach (($scripts ?? []) as $src): ?>
        <script src="<?= View::e($src) ?>"></script>
    <?php endforeach; ?>
    <script src="/assets/js/pwa.js" defer></script>
</body>
</html>
