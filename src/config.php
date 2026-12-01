<?php
declare(strict_types=1);

/** Lê a configuração local; sem config.php usa o exemplo (que não contém senha). */
function config(string $chave): mixed
{
    static $config = null;
    if ($config === null) {
        $exemplo = __DIR__ . '/../config/config.example.php';
        $local = __DIR__ . '/../config/config.php';
        // APP_ENV=test (definido pela suíte de testes) ignora a configuração local,
        // para os testes nunca tocarem no banco de desenvolvimento.
        $usarLocal = getenv('APP_ENV') !== 'test' && is_file($local);
        $config = require ($usarLocal ? $local : $exemplo);
    }
    return $config[$chave];
}
