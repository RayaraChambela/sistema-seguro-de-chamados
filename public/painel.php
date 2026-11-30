<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/views/chamados.php';
$usuario = exigir_acesso_pagina();

pagina_inicio('Meus chamados');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Meus chamados</h1>
    <a class="btn btn-primary" href="chamado_novo.php">Abrir chamado</a>
</div>
<?php
cartoes_indicadores(indicadores($usuario));
tabela_chamados($usuario, listar_chamados($usuario));
pagina_fim();
