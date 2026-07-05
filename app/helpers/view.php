<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/flash.php';

function renderView(string $view, array $data = [], string $layout = 'main'): void
{
    $viewFile = __DIR__ . '/../views/' . $view . '.php';
    $layoutFile = __DIR__ . '/../views/layouts/' . $layout . '.php';

    if (!file_exists($viewFile)) {
        throw new RuntimeException('View não encontrada: ' . $view);
    }

    if (!file_exists($layoutFile)) {
        throw new RuntimeException('Layout não encontrado: ' . $layout);
    }

    extract($data);

    ob_start();
    require $viewFile;
    $content = ob_get_clean();

    require $layoutFile;
}
