<?php
declare(strict_types=1);

/** Lê a configuração local; sem config.php usa o exemplo (que não contém senha). */
function config(string $chave): mixed
{
    static $config = null;
    if ($config === null) {
        $local = __DIR__ . '/../config/config.php';
        $config = require (is_file($local) ? $local : __DIR__ . '/../config/config.example.php');
    }
    return $config[$chave];
}
