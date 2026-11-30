<?php
declare(strict_types=1);

/** RS07: token aleatório por sessão. */
function token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(token_csrf()) . '">';
}

function exigir_csrf(): void
{
    $enviado = $_POST['csrf_token'] ?? '';
    $esperado = $_SESSION['csrf'] ?? '';
    if (!is_string($enviado) || $esperado === '' || !hash_equals($esperado, $enviado)) {
        abortar(403, 'Requisição recusada: token de segurança ausente ou inválido. '
            . 'Recarregue a página e tente novamente.');
    }
}
