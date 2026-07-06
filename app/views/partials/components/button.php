<?php
// Uso: defina $label e opcionalmente $variant, $href, $type, $name, $value, $class; depois require este arquivo.
$variant = $variant ?? 'primary';
$label = $label ?? '';
$href = $href ?? null;
$type = $type ?? 'button';
$name = $name ?? null;
$value = $value ?? null;
$class = $class ?? '';
$attributes = $attributes ?? '';

$buttonBaseClass = 'inline-flex items-center justify-center rounded-2xl px-4 py-2 text-sm font-semibold transition';
$buttonClasses = [
    'primary' => $buttonBaseClass . ' bg-pink-600 text-white hover:bg-pink-700',
    'secondary' => $buttonBaseClass . ' bg-slate-900 text-white hover:bg-slate-800',
    'outline' => $buttonBaseClass . ' border border-slate-300 bg-white text-slate-700 hover:border-slate-400 hover:text-slate-950',
    'success' => $buttonBaseClass . ' bg-emerald-600 text-white hover:bg-emerald-700',
    'warning' => $buttonBaseClass . ' bg-amber-500 text-white hover:bg-amber-600',
    'danger' => $buttonBaseClass . ' bg-rose-600 text-white hover:bg-rose-700',
    'link' => 'inline-flex items-center justify-center text-sm font-semibold text-pink-600 transition hover:text-pink-700',
];

$buttonClass = trim(($buttonClasses[$variant] ?? $buttonClasses['primary']) . ' ' . $class);
?>
<?php if ($href): ?>
    <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="<?= htmlspecialchars($buttonClass, ENT_QUOTES, 'UTF-8') ?>" <?= $attributes ?>>
        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
    </a>
<?php else: ?>
    <button type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>" class="<?= htmlspecialchars($buttonClass, ENT_QUOTES, 'UTF-8') ?>" <?= $name !== null ? 'name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"' : '' ?> <?= $value !== null ? 'value="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"' : '' ?> <?= $attributes ?>>
        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
    </button>
<?php endif; ?>
