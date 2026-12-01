<?php
/**
 * Instalação local em um passo: banco, tabelas, usuário restrito, config.php e dados fictícios.
 * Uso: php database/instalar_local.php
 * Não apaga nada. Se config/config.php já existir, não faz alterações.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__);
$destino = "$raiz/config/config.php";

function falhar(string $mensagem): never
{
    fwrite(STDERR, "\nERRO: $mensagem\n");
    exit(1);
}

function perguntar(string $texto): string
{
    echo $texto;
    return rtrim((string) fgets(STDIN), "\r\n");
}

if (is_file($destino)) {
    echo "config/config.php já existe: instalação ignorada.\n";
    exit(0);
}
foreach (['pdo_mysql', 'mbstring'] as $extensao) {
    if (!extension_loaded($extensao)) {
        falhar("A extensão $extensao não está habilitada no php.ini.");
    }
}

echo "== Instalação local do sistema de chamados ==\n";
echo "Informe o acesso de administrador do seu MySQL. Ele é usado só agora e não é gravado.\n";
echo "A senha aparece na tela enquanto você digita.\n\n";
$porta = perguntar('Porta do MySQL [3306]: ') ?: '3306';
$admin = perguntar('Usuário administrador [root]: ') ?: 'root';
$senhaAdmin = perguntar('Senha desse usuário (Enter se não houver): ');
if (!ctype_digit($porta)) {
    falhar('Porta inválida.');
}
echo "\033[2J\033[H";   // limpa a tela para a senha não ficar visível

try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=$porta;charset=utf8mb4", $admin, $senhaAdmin,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    $existentes = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'chamados'")->fetchColumn();
    if ((int) $existentes > 0) {
        falhar('Já existe um banco "chamados" com tabelas. Nada foi alterado. Siga a instalação manual do README.');
    }
    $contas = $pdo->query("SELECT COUNT(*) FROM mysql.user WHERE user = 'chamados_app'")->fetchColumn();
    if ((int) $contas > 0) {
        falhar('Já existe um usuário "chamados_app" no MySQL. Nada foi alterado. Siga a instalação manual do README.');
    }

    $pdo->exec('CREATE DATABASE IF NOT EXISTS chamados CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE chamados');
    $schema = preg_replace('/^--.*$/m', '', file_get_contents("$raiz/database/schema.sql"));
    foreach (array_filter(array_map('trim', explode(';', $schema))) as $comando) {
        $pdo->exec($comando);
    }

    // Senha aleatória só com caracteres hexadecimais: segura para inserir no SQL e no PHP.
    $senhaApp = bin2hex(random_bytes(16));
    $modelo = file_get_contents("$raiz/database/criar_usuario_app.example.sql");
    $sql = preg_replace('/^--.*$/m', '', str_replace('TROQUE_ESTA_SENHA', $senhaApp, $modelo));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $comando) {
        $pdo->exec($comando);
    }
} catch (PDOException $erro) {
    falhar('Falha no MySQL: ' . $erro->getMessage());
}

$config = str_replace("\$env('DB_PASS', '')", "\$env('DB_PASS', '$senhaApp')",
    file_get_contents("$raiz/config/config.example.php"));
$config = str_replace("\$env('DB_PORT', '3306')", "\$env('DB_PORT', '$porta')", $config);
file_put_contents($destino, $config);

$processo = proc_open([PHP_BINARY, "$raiz/database/seed.php"],
    [1 => ['pipe', 'w'], 2 => STDERR], $canos, $raiz);
$saida = stream_get_contents($canos[1]);
if (proc_close($processo) !== 0) {
    falhar('As tabelas foram criadas, mas os dados iniciais falharam. Rode: php database/seed.php');
}
file_put_contents("$raiz/config/senhas-demo.local.txt", $saida);

echo $saida;
echo "\nAs senhas de demonstração também foram salvas em config/senhas-demo.local.txt (fora do Git).\n";
