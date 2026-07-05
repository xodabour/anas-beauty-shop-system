<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= APP_ASSETS_URL ?>/css/app.css">
</head>
<body class="min-h-screen bg-slate-100">
    <div class="mx-auto flex min-h-screen max-w-6xl items-center justify-center px-4 py-6">
        <?= $content ?>
    </div>
    <script src="<?= APP_ASSETS_URL ?>/js/app.js"></script>
</body>
</html>
