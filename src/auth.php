<?php
declare(strict_types=1);

/**
 * Usuário autenticado. A sessão guarda só o ID; nome e perfil são lidos do banco a cada
 * requisição, então mudança de perfil ou remoção da conta vale imediatamente.
 */
function usuario_atual(): ?array
{
    static $usuario = false;
    if ($usuario !== false) {
        return $usuario;
    }
    if (!isset($_SESSION['uid'])) {
        return $usuario = null;
    }
    $linha = consulta(
        'SELECT id, nome, email, perfil FROM users WHERE id = ?',
        [(int) $_SESSION['uid']]
    )->fetch();
    if ($linha === false) {
        unset($_SESSION['uid']);
        return $usuario = null;
    }
    return $usuario = $linha;
}

/** Retorna o usuário quando as credenciais são válidas; caso contrário, null. */
function verificar_credenciais(string $email, string $senha): ?array
{
    // bcrypt ignora o que passa de 72 bytes e não aceita byte nulo.
    if (strlen($senha) > 72 || str_contains($senha, "\0")) {
        return null;
    }
    // A collation do banco ignora acentos e alguns caracteres invisíveis: "cárlos@" encontraria
    // "carlos@", mas o limitador de tentativas os contaria como contas diferentes.
    // Por isso o e-mail precisa ser válido (ASCII) e idêntico ao cadastrado.
    $usuario = false;
    if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
        $usuario = consulta(
            'SELECT id, email, perfil, password_hash FROM users WHERE email = ?',
            [$email]
        )->fetch();
    }

    if ($usuario === false || normalizar_email($usuario['email']) !== $email) {
        // Trabalho equivalente ao de password_verify: reduz a diferença de tempo
        // que revelaria se o e-mail existe.
        password_hash($senha, PASSWORD_DEFAULT);
        return null;
    }
    return password_verify($senha, $usuario['password_hash']) ? $usuario : null;
}

function autenticar(array $usuario): void
{
    session_regenerate_id(true);   // RS08: impede fixação de sessão
    $_SESSION = [
        'uid'              => (int) $usuario['id'],
        'inicio'           => time(),
        'ultima_atividade' => time(),
    ];                             // o token CSRF anterior também é descartado
}

/** RF01 e RS10: o perfil é fixo no SQL e nunca vem da requisição. */
function cadastrar_funcionario(string $nome, string $email, string $senha): bool
{
    try {
        consulta(
            "INSERT INTO users (nome, email, password_hash, perfil)
             VALUES (?, ?, ?, 'funcionario')",
            [$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]
        );
        return true;
    } catch (PDOException $erro) {
        // 1062 = chave duplicada. A restrição UNIQUE também cobre cadastros simultâneos.
        if (($erro->errorInfo[1] ?? 0) === 1062) {
            return false;
        }
        throw $erro;
    }
}
