<?php
/**
 * Extra: bloqueio temporário de login.
 * Limites em 15 minutos: 5 falhas por e-mail + IP e 30 por IP (várias contas).
 * A chave inclui o IP para que um terceiro não bloqueie a conta de outra pessoa de outro endereço.
 */
declare(strict_types=1);

const JANELA_MINUTOS = 15;
const MAX_POR_CONTA = 5;
const MAX_POR_IP = 30;

/**
 * Reserva a tentativa ANTES de conferir a senha e só então conta. Assim, requisições
 * simultâneas não passam juntas por uma verificação feita antes de qualquer registro.
 * Retorna false quando o limite foi excedido.
 */
function reservar_tentativa(string $email, string $ip): bool
{
    $hash = hash('sha256', $email);
    consulta('INSERT INTO login_attempts (email_hash, ip) VALUES (?, ?)', [$hash, $ip]);
    $id = (int) db()->lastInsertId();

    $recente = 'attempted_at > NOW() - INTERVAL ' . JANELA_MINUTOS . ' MINUTE'; // constante do código
    $porConta = (int) consulta(
        "SELECT COUNT(*) FROM login_attempts WHERE email_hash = ? AND ip = ? AND $recente",
        [$hash, $ip]
    )->fetchColumn();
    $porIp = (int) consulta(
        "SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND $recente",
        [$ip]
    )->fetchColumn();

    if ($porConta > MAX_POR_CONTA || $porIp > MAX_POR_IP) {
        // Tentativa recusada não prolonga o bloqueio.
        consulta('DELETE FROM login_attempts WHERE id = ?', [$id]);
        return false;
    }
    return true;
}

/** Após login correto, apaga o histórico dessa conta neste IP. */
function limpar_tentativas(string $email, string $ip): void
{
    consulta('DELETE FROM login_attempts WHERE email_hash = ? AND ip = ?', [hash('sha256', $email), $ip]);
}
