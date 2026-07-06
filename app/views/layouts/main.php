<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= APP_ASSETS_URL ?>/css/app.css">
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
    <div class="min-h-screen lg:flex">
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="min-w-0 flex-1 lg:pl-72">
            <?php require __DIR__ . '/../partials/topbar.php'; ?>

            <main class="mx-auto max-w-7xl px-4 py-5 pb-24 sm:px-6 lg:px-8">
                <?php require __DIR__ . '/../partials/breadcrumb.php'; ?>
                <?= $content ?>
            </main>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/bottom-nav.php'; ?>
    <script src="<?= APP_ASSETS_URL ?>/js/app.js"></script>
</body>
</html>
