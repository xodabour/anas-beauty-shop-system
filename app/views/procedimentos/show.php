<?php
$procedimento = $procedimento ?? [];
$canManage = $canManage ?? false;
?>
<section class="space-y-4">
    <div class="rounded-3xl bg-slate-900 p-4 text-white">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Procedimento</p>
        <h1 class="text-xl font-semibold"><?= htmlspecialchars($procedimento['nome'] ?? 'Procedimento', ENT_QUOTES, 'UTF-8') ?></h1>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="space-y-3 text-sm text-slate-700">
            <div><span class="font-semibold">Categoria:</span> <?= htmlspecialchars($procedimento['categoria_nome'] ?? 'Não informada', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Descrição:</span> <?= nl2br(htmlspecialchars($procedimento['descricao'] ?? 'Nenhuma descrição.', ENT_QUOTES, 'UTF-8')) ?></div>
            <div><span class="font-semibold">Duração:</span> <?= (int)($procedimento['duracao_minutos'] ?? 0) ?> minutos</div>
            <div><span class="font-semibold">Valor:</span> R$ <?= htmlspecialchars((string)($procedimento['valor'] ?? '0,00'), ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Cor da agenda:</span> <?= htmlspecialchars($procedimento['cor_agenda'] ?? 'Não informada', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Status:</span> <?= !empty($procedimento['ativo']) ? 'Ativo' : 'Inativo' ?></div>
        </div>

        <div class="mt-4 flex gap-2">
            <?php if ($canManage): ?>
                <a href="procedimentos.php?action=edit&id=<?= (int)($procedimento['id'] ?? 0) ?>" class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white">Editar</a>
            <?php endif; ?>
            <a href="procedimentos.php" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">Voltar</a>
        </div>
    </div>
</section>
