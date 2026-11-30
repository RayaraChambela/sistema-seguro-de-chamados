<?php
/** RS09: validação no servidor. Atributos HTML como "required" são apenas conveniência. */
declare(strict_types=1);

const CATEGORIAS = ['hardware' => 'Hardware', 'software' => 'Software', 'rede' => 'Rede', 'outros' => 'Outros'];
const PRIORIDADES = ['baixa' => 'Baixa', 'media' => 'Média', 'alta' => 'Alta'];
const STATUS = ['pendente' => 'Pendente', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvido'];

/** Normaliza texto; retorna null se a codificação for inválida ou houver caracteres de controle. */
function texto_limpo(string $valor, bool $multilinha = false): ?string
{
    if (!mb_check_encoding($valor, 'UTF-8')) {
        return null;
    }
    $valor = trim(str_replace(["\r\n", "\r"], "\n", $valor));
    $proibidos = $multilinha ? '/[\x00-\x08\x0B-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    return preg_match($proibidos, $valor) === 1 ? null : $valor;
}

function tamanho_entre(?string $valor, int $min, int $max): bool
{
    return $valor !== null && mb_strlen($valor, 'UTF-8') >= $min && mb_strlen($valor, 'UTF-8') <= $max;
}

function normalizar_email(string $email): string
{
    return strtolower(trim($email));
}

/** @return array{0: array, 1: string[]} dados normalizados e erros */
function validar_cadastro(string $nome, string $email, string $senha, string $confirmacao): array
{
    $erros = [];
    $nome = texto_limpo($nome);
    $email = normalizar_email($email);

    if (!tamanho_entre($nome, 2, 100)) {
        $erros[] = 'Informe um nome com 2 a 100 caracteres.';
    }
    if (strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $erros[] = 'Informe um e-mail válido.';
    }
    if (!mb_check_encoding($senha, 'UTF-8') || str_contains($senha, "\0")
        || mb_strlen($senha, 'UTF-8') < 8 || strlen($senha) > 72) {
        $erros[] = 'A senha deve ter pelo menos 8 caracteres e no máximo 72 bytes.';
    }
    if ($senha !== $confirmacao) {
        $erros[] = 'A confirmação não confere com a senha.';
    }
    return [['nome' => $nome ?? '', 'email' => $email], $erros];
}

/** @return array{0: array, 1: string[]} */
function validar_chamado(string $titulo, string $descricao, string $categoria, string $prioridade): array
{
    $erros = [];
    $titulo = texto_limpo($titulo);
    $descricao = texto_limpo($descricao, true);

    if (!tamanho_entre($titulo, 3, 120)) {
        $erros[] = 'O título deve ter de 3 a 120 caracteres.';
    }
    if (!tamanho_entre($descricao, 5, 5000)) {
        $erros[] = 'A descrição deve ter de 5 a 5000 caracteres.';
    }
    if (!array_key_exists($categoria, CATEGORIAS)) {
        $erros[] = 'Categoria inválida.';
    }
    if (!array_key_exists($prioridade, PRIORIDADES)) {
        $erros[] = 'Prioridade inválida.';
    }
    $dados = ['titulo' => $titulo ?? '', 'descricao' => $descricao ?? '',
              'categoria' => $categoria, 'prioridade' => $prioridade];
    return [$dados, $erros];
}
