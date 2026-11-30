<?php
/**
 * Fonte única de acesso por página: quem pode abrir, com quais métodos e o que aparece no menu.
 * Página protegida que não estiver aqui é NEGADA.
 */
return [
    'painel.php' => [
        'perfis' => ['funcionario'], 'metodos' => ['GET'], 'menu' => 'Meus chamados',
    ],
    'chamado_novo.php' => [
        'perfis' => ['funcionario'], 'metodos' => ['GET', 'POST'], 'menu' => 'Abrir chamado',
    ],
    'chamado_editar.php' => [
        'perfis' => ['funcionario'], 'metodos' => ['GET', 'POST'],
    ],
    'chamado_ver.php' => [
        'perfis' => ['funcionario', 'admin'], 'metodos' => ['GET'],
    ],
    'chamado_excluir.php' => [
        'perfis' => ['funcionario', 'admin'], 'metodos' => ['POST'],
    ],
    'admin_painel.php' => [
        'perfis' => ['admin'], 'metodos' => ['GET'], 'menu' => 'Todos os chamados',
    ],
    'chamado_atender.php' => [
        'perfis' => ['admin'], 'metodos' => ['POST'],
    ],
    'auditoria.php' => [
        'perfis' => ['admin'], 'metodos' => ['GET'], 'menu' => 'Auditoria',
    ],
    'logout.php' => [
        'perfis' => ['funcionario', 'admin'], 'metodos' => ['POST'],
    ],
];
