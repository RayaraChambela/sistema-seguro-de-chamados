<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
$usuario = exigir_acesso_pagina();

pagina_inicio('Painel');
echo '<h1 class="h4">Olá, ' . e($usuario['nome']) . '</h1>';
pagina_fim();
