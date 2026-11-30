<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
$usuario = exigir_acesso_pagina();   // somente POST

$id = id_valido(campo('id'));
$chamado = exigir_chamado_visivel($usuario, $id);
if (!pode_excluir($usuario, $chamado)) {
    abortar(403, 'Somente chamados pendentes podem ser excluídos.');
}

$excluido = $usuario['perfil'] === 'admin'
    ? excluir_qualquer_chamado($id)
    : excluir_chamado_pendente($id, (int) $usuario['id']);
if (!$excluido) {
    abortar(409, 'O chamado mudou enquanto a operação era processada. Nada foi excluído.');
}

registrar('chamado_excluido', (int) $usuario['id'], $id, 'autor id ' . $chamado['user_id']);
mensagem_flash('success', 'Chamado excluído.');
redirecionar(pagina_inicial($usuario['perfil']));
