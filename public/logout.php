<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
exigir_acesso_pagina();   // somente POST, com token CSRF já conferido no bootstrap

encerrar_sessao();
redirecionar('login.php');
