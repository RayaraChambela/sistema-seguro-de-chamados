<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/** Conexão PDO única por requisição. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            config('db_host'),
            config('db_port'),
            config('db_name')
        );
        $pdo = new PDO($dsn, config('db_user'), config('db_pass'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Prepared statements nativos: SQL e dados seguem separados até o MySQL.
            PDO::ATTR_EMULATE_PREPARES   => false,
            // rowCount() passa a contar linhas encontradas pelo WHERE, mesmo sem mudança de valor.
            PDO::MYSQL_ATTR_FOUND_ROWS   => true,
        ]);
        $pdo->exec("SET time_zone = '-03:00'");
    }
    return $pdo;
}

/** Executa uma consulta preparada. Valores nunca são concatenados no SQL. */
function consulta(string $sql, array $parametros = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    foreach ($parametros as $chave => $valor) {
        $tipo = is_int($valor) ? PDO::PARAM_INT : ($valor === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(is_int($chave) ? $chave + 1 : $chave, $valor, $tipo);
    }
    $stmt->execute();
    return $stmt;
}
