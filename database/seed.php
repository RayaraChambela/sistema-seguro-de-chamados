<?php
/**
 * Script de inicialização: 1 administrador, 2 funcionários e chamados fictícios.
 *
 * Uso:  php database/seed.php            (somente em banco sem usuários)
 *       php database/seed.php --reset    (APAGA todos os dados e recria)
 *
 * Nenhuma senha fica no repositório. Defina SEED_ADMIN_PASS, SEED_CARLOS_PASS e
 * SEED_MARIANA_PASS, ou deixe o script gerar senhas aleatórias e anote a saída.
 * O usuário do banco precisa de permissão para as operações (use o root na instalação).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../src/db.php';

$reset = in_array('--reset', $argv, true);
$total = (int) consulta('SELECT COUNT(*) FROM users')->fetchColumn();

if ($total > 0 && !$reset) {
    fwrite(STDERR, "O banco já tem usuários. Nada foi alterado. Use --reset para apagar e recriar.\n");
    exit(1);
}

$usuarios = [
    'roberto' => ['Roberto Lima', 'roberto@exemplo.test', 'admin', 'SEED_ADMIN_PASS'],
    'carlos'  => ['Carlos Souza', 'carlos@exemplo.test', 'funcionario', 'SEED_CARLOS_PASS'],
    'mariana' => ['Mariana Alves', 'mariana@exemplo.test', 'funcionario', 'SEED_MARIANA_PASS'],
];

$senhas = [];
foreach ($usuarios as $apelido => [, , , $variavel]) {
    $informada = getenv($variavel);
    if ($informada !== false && (strlen($informada) < 8 || strlen($informada) > 72)) {
        fwrite(STDERR, "$variavel deve ter de 8 a 72 bytes.\n");
        exit(1);
    }
    $senhas[$apelido] = $informada !== false ? $informada : bin2hex(random_bytes(8));
}

db()->beginTransaction();
try {
    if ($reset) {
        foreach (['audit_log', 'login_attempts', 'tickets', 'users'] as $tabela) {
            db()->exec("DELETE FROM $tabela"); // nomes fixos, sem entrada externa
        }
    }

    $ids = [];
    foreach ($usuarios as $apelido => [$nome, $email, $perfil]) {
        consulta(
            'INSERT INTO users (nome, email, password_hash, perfil) VALUES (?, ?, ?, ?)',
            [$nome, $email, password_hash($senhas[$apelido], PASSWORD_DEFAULT), $perfil]
        );
        $ids[$apelido] = (int) db()->lastInsertId();
    }

    $chamados = [
        ['carlos', 'Impressora indisponível', 'A impressora do setor não aparece na lista de dispositivos.', 'hardware', 'alta', 'pendente', null],
        ['carlos', 'Falha de conexão', 'A rede cai várias vezes durante a tarde.', 'rede', 'media', 'em_atendimento', 'Estamos verificando o ponto de rede.'],
        ['mariana', 'Instalação de software', 'Preciso do editor de planilhas instalado.', 'software', 'baixa', 'resolvido', 'Software instalado e testado.'],
        ['mariana', 'Computador lento', 'O computador demora muito para iniciar.', 'hardware', 'media', 'pendente', null],
    ];
    foreach ($chamados as [$autor, $titulo, $descricao, $categoria, $prioridade, $status, $resposta]) {
        consulta(
            'INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade, status, resposta)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$ids[$autor], $titulo, $descricao, $categoria, $prioridade, $status, $resposta]
        );
    }
    db()->commit();
} catch (Throwable $erro) {
    db()->rollBack();
    fwrite(STDERR, 'Falha na inicialização: ' . $erro->getMessage() . "\n");
    exit(1);
}

echo "Banco inicializado com dados fictícios.\n";
foreach ($usuarios as $apelido => [, $email, $perfil, $variavel]) {
    $senha = getenv($variavel) !== false ? "(definida em $variavel)" : $senhas[$apelido];
    printf("  %-12s %-22s senha: %s\n", $perfil, $email, $senha);
}
