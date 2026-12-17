<?php
use App\Core\View;

$appName = $GLOBALS['config']['app']['name'] ?? 'Toko Sembako';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::e($title ?? 'Masuk') ?> · <?= View::e($appName) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center">
                <h1 class="text-xl font-semibold text-brand-700"><?= View::e($appName) ?></h1>
            </div>
            <?= $content ?>
        </div>
    </main>
    <script src="/assets/js/app.js"></script>
</body>
</html>
