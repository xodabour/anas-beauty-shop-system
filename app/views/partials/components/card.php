<?php
// Uso: defina $variant, $title, $content e opcionalmente $actions/$class; depois require este arquivo.
$variant = $variant ?? 'default';
$title = $title ?? '';
$content = $content ?? '';
$actions = $actions ?? '';
$class = $class ?? '';

$cardClasses = [
    'default' => 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm',
    'compact' => 'rounded-2xl border border-slate-200 bg-white p-3 shadow-sm',
    'metric' => 'rounded-2xl bg-slate-50 p-3',
    'empty' => 'rounded-2xl border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-600',
];

$cardClass = trim(($cardClasses[$variant] ?? $cardClasses['default']) . ' ' . $class);
?>
<div class="<?= htmlspecialchars($cardClass, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($title !== '' || $actions !== ''): ?>
        <div class="mb-3 flex items-center justify-between gap-3">
            <?php if ($title !== ''): ?>
                <h2 class="text-base font-semibold text-slate-800"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2>
            <?php endif; ?>
            <?php if ($actions !== ''): ?>
                <div class="shrink-0"><?= $actions ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?= $content ?>
</div>
