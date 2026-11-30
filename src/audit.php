<?php
/** Extra: registro de auditoria. Nunca grava senhas, tokens ou o texto dos chamados. */
declare(strict_types=1);

function registrar(string $acao, ?int $userId, ?int $ticketId = null, ?string $detalhe = null): void
{
    consulta(
        'INSERT INTO audit_log (user_id, acao, ticket_id, detalhe, ip) VALUES (?, ?, ?, ?, ?)',
        [$userId, $acao, $ticketId, $detalhe, $_SERVER['REMOTE_ADDR'] ?? 'cli']
    );
}
