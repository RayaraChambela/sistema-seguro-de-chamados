<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/views/chamados.php';
$usuario = exigir_acesso_pagina();

$id = id_valido(parametro('id'));
$chamado = exigir_chamado_visivel($usuario, $id);          // dono
if (!pode_editar($usuario, $chamado)) {                    // status
    abortar(403, 'Somente chamados pendentes podem ser editados.');
}

$dados = $chamado;
$erros = [];
if (eh_post()) {
    [$dados, $erros] = validar_chamado(campo('titulo'), campo('descricao'), campo('categoria'), campo('prioridade'));
    if ($erros === []) {
        if (!atualizar_chamado_pendente($id, (int) $usuario['id'], $dados)) {
            abortar(409, 'O chamado deixou de estar pendente. Nenhuma alteração foi feita.');
        }
        registrar('chamado_editado', (int) $usuario['id'], $id);
        mensagem_flash('success', 'Chamado atualizado.');
        redirecionar('painel.php');
    }
    http_response_code(422);
}

pagina_inicio('Editar chamado');
echo '<h1 class="h4 mb-3">Editar chamado #' . e($id) . '</h1>';
lista_erros($erros);
formulario_chamado('chamado_editar.php?id=' . $id, $dados, 'Salvar alterações');
pagina_fim();
