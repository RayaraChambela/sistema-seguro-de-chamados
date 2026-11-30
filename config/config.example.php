<?php
// Copie para config/config.php e ajuste. O arquivo config.php NÃO é versionado.
// Variáveis de ambiente, quando definidas, têm prioridade (usado pelos testes).

$env = static fn (string $nome, string $padrao): string
    => getenv($nome) !== false ? (string) getenv($nome) : $padrao;

return [
    'db_host' => $env('DB_HOST', '127.0.0.1'),
    'db_port' => $env('DB_PORT', '3306'),
    'db_name' => $env('DB_NAME', 'chamados'),
    'db_user' => $env('DB_USER', 'chamados_app'),
    'db_pass' => $env('DB_PASS', ''),

    // Extra: encerra a sessão após este tempo sem atividade (segundos).
    'sessao_inatividade' => (int) $env('SESSAO_INATIVIDADE', '900'),
    // Duração máxima da sessão, mesmo com atividade (segundos).
    'sessao_maxima'      => (int) $env('SESSAO_MAXIMA', '28800'),
];
