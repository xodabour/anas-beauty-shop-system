<?php
// Uso: require __DIR__ . '/../partials/components/flash.php';
$flashSuccess = getFlash('success');
$flashError = getFlash('error');

$flashBaseClass = 'rounded-2xl border p-3 text-sm';
$flashClasses = [
    'success' => $flashBaseClass . ' border-green-200 bg-green-50 text-green-700',
    'error' => $flashBaseClass . ' border-red-200 bg-red-50 text-red-700',
];
?>
<?php if ($flashSuccess): ?>
    <div class="<?= htmlspecialchars($flashClasses['success'], ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if ($flashError): ?>
    <div class="<?= htmlspecialchars($flashClasses['error'], ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>
