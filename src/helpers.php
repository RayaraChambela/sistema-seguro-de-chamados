<?php
declare(strict_types=1);

/** RS05: todo conteúdo dinâmico passa por aqui antes de entrar no HTML. */
function e(string|int|null $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Campo de formulário como string; arrays e outros tipos viram string vazia. */
function campo(string $nome): string
{
    $valor = $_POST[$nome] ?? '';
    return is_string($valor) ? $valor : '';
}

function parametro(string $nome): string
{
    $valor = $_GET[$nome] ?? '';
    return is_string($valor) ? $valor : '';
}

/** Converte um ID recebido do cliente; retorna 0 se não for um inteiro positivo válido. */
function id_valido(string $valor): int
{
    return preg_match('/^[1-9][0-9]{0,8}$/D', $valor) === 1 ? (int) $valor : 0;
}

function eh_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Redireciona apenas para caminhos definidos no código e encerra a execução. */
function redirecionar(string $destino): never
{
    header('Location: ' . $destino, true, 302);
    exit;
}

function mensagem_flash(string $tipo, string $texto): void
{
    $_SESSION['flash'][] = [$tipo, $texto];
}

function consumir_flash(): array
{
    $mensagens = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensagens;
}

/** Exibe uma página de erro com o código HTTP correto e encerra. */
function abortar(int $codigo, string $mensagem): never
{
    http_response_code($codigo);
    pagina_inicio("Erro $codigo");
    echo '<div class="alert alert-danger" role="alert">' . e($mensagem) . '</div>';
    echo '<p><a href="index.php">Voltar ao início</a></p>';
    pagina_fim();
    exit;
}
