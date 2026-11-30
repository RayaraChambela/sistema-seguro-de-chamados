<?php
declare(strict_types=1);

/** Incluído no topo de todas as páginas, antes de qualquer saída. */

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/throttle.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/authz.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/tickets.php';
require_once __DIR__ . '/views/layout.php';

// Erros inesperados vão para o log; o visitante não recebe detalhes internos.
set_exception_handler(static function (Throwable $erro): void {
    error_log((string) $erro);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo 'Erro interno. Tente novamente em instantes.';
    exit;
});

header_remove('X-Powered-By');
header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; "
    . "base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

iniciar_sessao();

// RS07: ponto central. Nenhum POST chega à lógica da página sem token válido.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    exigir_csrf();
}
