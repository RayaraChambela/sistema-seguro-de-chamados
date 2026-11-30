<?php
declare(strict_types=1);

/** RS08: configuração e ciclo de vida da sessão. */
function iniciar_sessao(): void
{
    ini_set('session.use_strict_mode', '1');   // recusa IDs de sessão não emitidos pelo servidor
    ini_set('session.use_only_cookies', '1');  // nunca aceita ID de sessão pela URL
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string) config('sessao_maxima'));

    session_name('chamados_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,   // JavaScript não lê o cookie
        'samesite' => 'Lax',  // o navegador não envia o cookie em POST vindo de outro site
    ]);
    session_start();

    if (isset($_SESSION['uid'])) {
        $agora = time();
        $inativa = $agora - ($_SESSION['ultima_atividade'] ?? 0) > config('sessao_inatividade');
        $vencida = $agora - ($_SESSION['inicio'] ?? 0) > config('sessao_maxima');
        if ($inativa || $vencida) {
            encerrar_sessao();
            session_start();
            session_regenerate_id(true);
            mensagem_flash('warning', 'Sua sessão expirou. Entre novamente.');
        } else {
            $_SESSION['ultima_atividade'] = $agora;
        }
    }
}

/** Apaga os dados no servidor e expira o cookie no navegador. */
function encerrar_sessao(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $p['path'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'],
    ]);
    session_destroy();
}
