<?php
/** Extra: registro de auditoria. Nunca grava senhas, tokens ou o texto dos chamados. */
declare(strict_types=1);

/**
 * Requisições bloqueadas podem ser repetidas sem limite por um anônimo. Para o registro não
 * crescer junto, grava no máximo um "login_bloqueado" por IP a cada 15 minutos.
 */
function registrar_bloqueio(): void
{
    $jaRegistrado = consulta(
        "SELECT 1 FROM audit_log
          WHERE acao = 'login_bloqueado' AND ip = ? AND created_at > NOW() - INTERVAL 15 MINUTE LIMIT 1",
        [$_SERVER['REMOTE_ADDR'] ?? 'cli']
    )->fetchColumn();
    if ($jaRegistrado === false) {
        registrar('login_bloqueado', null);
    }
}

function registrar(string $acao, ?int $userId, ?int $ticketId = null, ?string $detalhe = null): void
{
    consulta(
        'INSERT INTO audit_log (user_id, acao, ticket_id, detalhe, ip) VALUES (?, ?, ?, ?, ?)',
        [$userId, $acao, $ticketId, $detalhe, $_SERVER['REMOTE_ADDR'] ?? 'cli']
    );
}
