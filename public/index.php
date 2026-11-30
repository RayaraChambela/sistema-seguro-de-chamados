<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$usuario = usuario_atual();
redirecionar($usuario === null ? 'login.php' : pagina_inicial($usuario['perfil']));
