<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
exigir_visitante();

$email = '';
$erros = [];
if (eh_post()) {
    $email = normalizar_email(campo('email'));
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!reservar_tentativa($email, $ip)) {
        registrar('login_bloqueado', null);
        http_response_code(429);
        $erros[] = 'Muitas tentativas. Aguarde 15 minutos e tente novamente.';
    } else {
        $usuario = verificar_credenciais($email, campo('senha'));
        if ($usuario !== null) {
            limpar_tentativas($email, $ip);
            autenticar($usuario);
            registrar('login', (int) $usuario['id']);
            redirecionar(pagina_inicial($usuario['perfil']));
        }
        registrar('login_falhou', null);
        http_response_code(401);
        // Mesma mensagem para e-mail inexistente e senha errada.
        $erros[] = 'E-mail ou senha inválidos.';
    }
}

pagina_inicio('Entrar');
?>
<div class="card cartao-acesso shadow-sm">
    <div class="card-body">
        <h1 class="h4 mb-3">Entrar</h1>
        <?php lista_erros($erros); ?>
        <form method="post" action="login.php">
            <?= campo_csrf() ?>
            <div class="mb-3">
                <label class="form-label" for="email">E-mail</label>
                <input class="form-control" type="email" id="email" name="email" maxlength="190"
                       value="<?= e(mb_scrub($email)) ?>" autocomplete="username" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="senha">Senha</label>
                <input class="form-control" type="password" id="senha" name="senha"
                       autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Entrar</button>
        </form>
        <p class="mt-3 mb-0 text-center">Ainda não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
    </div>
</div>
<?php
pagina_fim();
