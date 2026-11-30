<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
exigir_visitante();

$dados = ['nome' => '', 'email' => ''];
$erros = [];
if (eh_post()) {
    // Somente estes quatro campos são lidos. Um "perfil" enviado pelo cliente é ignorado.
    $senha = campo('senha');
    [$dados, $erros] = validar_cadastro(campo('nome'), campo('email'), $senha, campo('confirmacao'));
    if ($erros === []) {
        if (cadastrar_funcionario($dados['nome'], $dados['email'], $senha)) {
            mensagem_flash('success', 'Cadastro realizado. Entre com seu e-mail e senha.');
            redirecionar('login.php');
        }
        $erros[] = 'Este e-mail já está cadastrado.';
    }
    http_response_code(422);
}

pagina_inicio('Cadastro');
?>
<div class="card cartao-acesso shadow-sm">
    <div class="card-body">
        <h1 class="h4 mb-3">Cadastro de funcionário</h1>
        <?php lista_erros($erros); ?>
        <form method="post" action="cadastro.php">
            <?= campo_csrf() ?>
            <div class="mb-3">
                <label class="form-label" for="nome">Nome</label>
                <input class="form-control" id="nome" name="nome" maxlength="100"
                       value="<?= e($dados['nome']) ?>" autocomplete="name" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">E-mail</label>
                <input class="form-control" type="email" id="email" name="email" maxlength="190"
                       value="<?= e(mb_scrub($dados['email'])) ?>" autocomplete="email" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="senha">Senha (mínimo de 8 caracteres)</label>
                <input class="form-control" type="password" id="senha" name="senha" minlength="8"
                       autocomplete="new-password" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="confirmacao">Confirme a senha</label>
                <input class="form-control" type="password" id="confirmacao" name="confirmacao" minlength="8"
                       autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Cadastrar</button>
        </form>
        <p class="mt-3 mb-0 text-center"><a href="login.php">Já tenho conta</a></p>
    </div>
</div>
<?php
pagina_fim();
