<?php
// Uso: defina $label e opcionalmente $variant/$class; depois require este arquivo.
$variant = $variant ?? 'neutral';
$label = $label ?? '';
$class = $class ?? '';

$badgeBaseClass = 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold';
$badgeClasses = [
    'neutral' => $badgeBaseClass . ' bg-slate-100 text-slate-700',
    'success' => $badgeBaseClass . ' bg-emerald-100 text-emerald-700',
    'warning' => $badgeBaseClass . ' bg-amber-100 text-amber-700',
    'danger' => $badgeBaseClass . ' bg-rose-100 text-rose-700',
    'info' => $badgeBaseClass . ' bg-sky-100 text-sky-700',
    'brand' => $badgeBaseClass . ' bg-pink-100 text-pink-700',
];

$badgeClass = trim(($badgeClasses[$variant] ?? $badgeClasses['neutral']) . ' ' . $class);
?>
<span class="<?= htmlspecialchars($badgeClass, ENT_QUOTES, 'UTF-8') ?>">
    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
</span>
