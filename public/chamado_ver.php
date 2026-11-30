<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/views/chamados.php';
$usuario = exigir_acesso_pagina();

$chamado = exigir_chamado_visivel($usuario, id_valido(parametro('id')));
$admin = $usuario['perfil'] === 'admin';

pagina_inicio('Chamado #' . $chamado['id']);
?>
<p><a href="<?= e(pagina_inicial($usuario['perfil'])) ?>">&larr; Voltar ao painel</a></p>
<div class="card shadow-sm mb-3">
    <div class="card-body">
        <h1 class="h4 texto-livre"><?= e($chamado['titulo']) ?></h1>
        <p><?= selo_status($chamado['status']) ?></p>
        <dl class="row mb-0">
            <dt class="col-sm-3">Aberto por</dt>
            <dd class="col-sm-9"><?= e($chamado['autor_nome']) ?> (<?= e($chamado['autor_email']) ?>)</dd>
            <dt class="col-sm-3">Data de abertura</dt>
            <dd class="col-sm-9"><?= e(data_br($chamado['created_at'])) ?></dd>
            <dt class="col-sm-3">Categoria</dt>
            <dd class="col-sm-9"><?= e(CATEGORIAS[$chamado['categoria']]) ?></dd>
            <dt class="col-sm-3">Prioridade</dt>
            <dd class="col-sm-9"><?= e(PRIORIDADES[$chamado['prioridade']]) ?></dd>
            <dt class="col-sm-3">Descrição</dt>
            <dd class="col-sm-9 texto-livre"><?= e($chamado['descricao']) ?></dd>
            <dt class="col-sm-3">Resposta do administrador</dt>
            <dd class="col-sm-9 texto-livre"><?= e($chamado['resposta'] ?? 'Ainda sem resposta.') ?></dd>
        </dl>
    </div>
</div>

<?php if ($admin): ?>
<form method="post" action="chamado_atender.php" class="card card-body shadow-sm mb-3">
    <?= campo_csrf() ?>
    <input type="hidden" name="id" value="<?= e($chamado['id']) ?>">
    <h2 class="h5">Atendimento</h2>
    <div class="mb-3">
        <label class="form-label" for="status">Status</label>
        <select class="form-select" id="status" name="status">
            <?php foreach (status_permitidos($chamado['status']) as $status): ?>
            <option value="<?= e($status) ?>"><?= e(STATUS[$status]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="resposta">Resposta</label>
        <textarea class="form-control" id="resposta" name="resposta" rows="4"
                  maxlength="5000"><?= e($chamado['resposta']) ?></textarea>
    </div>
    <div><button class="btn btn-primary" type="submit">Salvar atendimento</button></div>
</form>
<?php endif; ?>

<?php if (pode_editar($usuario, $chamado)): ?>
<a class="btn btn-outline-secondary btn-sm" href="chamado_editar.php?id=<?= e($chamado['id']) ?>">Editar</a>
<?php endif; ?>
<?php if (pode_excluir($usuario, $chamado)) { botao_excluir($chamado); } ?>
<?php
pagina_fim();
