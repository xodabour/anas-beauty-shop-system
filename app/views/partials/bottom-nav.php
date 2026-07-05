<?php
$permissions = $_SESSION['user_permissions'] ?? [];
$canAgenda = in_array('agenda', $permissions, true) || in_array('minha_agenda', $permissions, true);
$canClientes = in_array('clientes', $permissions, true) || in_array('meus_clientes', $permissions, true);
$canProfissionais = in_array('profissionais', $permissions, true);
$canProcedimentos = in_array('procedimentos', $permissions, true);
?>
<nav class="fixed bottom-0 left-0 right-0 border-t border-slate-200 bg-white/95 px-2 py-2 backdrop-blur sm:hidden">
    <div class="mx-auto flex max-w-6xl justify-around">
        <?php if ($canAgenda): ?>
            <a href="agenda.php" class="flex flex-col items-center rounded-xl px-3 py-2 text-xs font-medium text-slate-600">
                <span>Agenda</span>
            </a>
        <?php endif; ?>
        <?php if ($canClientes): ?>
            <a href="clientes.php" class="flex flex-col items-center rounded-xl px-3 py-2 text-xs font-medium text-slate-600">
                <span>Clientes</span>
            </a>
        <?php endif; ?>
        <?php if ($canProfissionais): ?>
            <a href="profissionais.php" class="flex flex-col items-center rounded-xl px-3 py-2 text-xs font-medium text-slate-600">
                <span>Profis.</span>
            </a>
        <?php endif; ?>
        <?php if ($canProcedimentos): ?>
            <a href="procedimentos.php" class="flex flex-col items-center rounded-xl px-3 py-2 text-xs font-medium text-slate-600">
                <span>Servicos</span>
            </a>
        <?php endif; ?>
    </div>
</nav>
