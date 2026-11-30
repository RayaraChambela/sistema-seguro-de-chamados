<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
$usuario = exigir_acesso_pagina();   // somente POST, com token CSRF já conferido no bootstrap

registrar('logout', (int) $usuario['id']);
encerrar_sessao();
redirecionar('login.php');
