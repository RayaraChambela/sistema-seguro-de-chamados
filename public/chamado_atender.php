<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
$usuario = exigir_acesso_pagina();   // somente administrador, somente POST

$id = id_valido(campo('id'));
$chamado = exigir_chamado_visivel($usuario, $id);

$novoStatus = campo('status');
$resposta = texto_limpo(campo('resposta'), true);

if (!in_array($novoStatus, status_permitidos($chamado['status']), true)) {
    abortar(422, 'Mudança de status não permitida. O fluxo é Pendente, Em atendimento, Resolvido.');
}
if (!tamanho_entre($resposta, 0, 5000)) {
    abortar(422, 'A resposta deve ter no máximo 5000 caracteres válidos.');
}

if (!atender_chamado($id, $chamado['status'], $novoStatus, $resposta === '' ? null : $resposta)) {
    abortar(409, 'O chamado foi alterado por outra operação. Recarregue e tente novamente.');
}

registrar('chamado_atendido', (int) $usuario['id'], $id, $chamado['status'] . ' -> ' . $novoStatus);
mensagem_flash('success', 'Atendimento registrado.');
redirecionar('chamado_ver.php?id=' . $id);
