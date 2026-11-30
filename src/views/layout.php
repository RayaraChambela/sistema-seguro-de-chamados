<?php
declare(strict_types=1);

function pagina_inicio(string $titulo): void
{
    $usuario = usuario_atual();
    $atual = basename($_SERVER['SCRIPT_NAME']);
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Chamados</title>
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark" aria-label="Navegação principal">
    <div class="container">
        <a class="navbar-brand" href="index.php">Chamados de Suporte</a>
        <?php if ($usuario !== null): ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                aria-controls="menu" aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <?php foreach (itens_menu($usuario['perfil']) as $arquivo => $rotulo): ?>
                <li class="nav-item">
                    <a class="nav-link<?= $arquivo === $atual ? ' active' : '' ?>" href="<?= e($arquivo) ?>"
                        <?= $arquivo === $atual ? 'aria-current="page"' : '' ?>><?= e($rotulo) ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
            <span class="navbar-text me-3">
                <?= e($usuario['nome']) ?>
                <span class="badge text-bg-secondary"><?= $usuario['perfil'] === 'admin' ? 'Administrador' : 'Funcionário' ?></span>
            </span>
            <form method="post" action="logout.php">
                <?= campo_csrf() ?>
                <button type="submit" class="btn btn-outline-light btn-sm">Sair</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container py-4">
    <?php foreach (consumir_flash() as [$tipo, $texto]): ?>
    <div class="alert alert-<?= e($tipo) ?>" role="alert"><?= e($texto) ?></div>
    <?php endforeach; ?>
    <?php
}

function pagina_fim(): void
{
    ?>
</main>
<script src="assets/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
    <?php
}

function lista_erros(array $erros): void
{
    if ($erros === []) {
        return;
    }
    echo '<div class="alert alert-danger" role="alert"><ul class="mb-0">';
    foreach ($erros as $erro) {
        echo '<li>' . e($erro) . '</li>';
    }
    echo '</ul></div>';
}
