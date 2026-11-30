<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/views/chamados.php';
$usuario = exigir_acesso_pagina();

$dados = ['titulo' => '', 'descricao' => '', 'categoria' => 'hardware', 'prioridade' => 'media'];
$erros = [];
if (eh_post()) {
    // user_id vem da sessão; status e resposta da requisição são ignorados.
    [$dados, $erros] = validar_chamado(campo('titulo'), campo('descricao'), campo('categoria'), campo('prioridade'));
    if ($erros === []) {
        $novoId = criar_chamado((int) $usuario['id'], $dados);
        registrar('chamado_aberto', (int) $usuario['id'], $novoId);
        mensagem_flash('success', 'Chamado aberto com status pendente.');
        redirecionar('painel.php');
    }
    http_response_code(422);
}

pagina_inicio('Abrir chamado');
echo '<h1 class="h4 mb-3">Abrir chamado</h1>';
lista_erros($erros);
formulario_chamado('chamado_novo.php', $dados, 'Abrir chamado');
pagina_fim();
