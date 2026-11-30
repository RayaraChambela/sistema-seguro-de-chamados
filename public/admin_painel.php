<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/views/chamados.php';
$usuario = exigir_acesso_pagina();

pagina_inicio('Todos os chamados');
echo '<h1 class="h4 mb-3">Painel do administrador</h1>';
cartoes_indicadores(indicadores($usuario));
tabela_chamados($usuario, listar_chamados($usuario));
pagina_fim();
