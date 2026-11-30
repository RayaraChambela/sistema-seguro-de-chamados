<?php
/**
 * RS02, RS03, RS06: TODAS as regras de permissão do sistema ficam neste arquivo.
 */
declare(strict_types=1);

function rotas(): array
{
    static $rotas = null;
    return $rotas ??= require __DIR__ . '/rotas.php';
}

function pagina_inicial(string $perfil): string
{
    return $perfil === 'admin' ? 'admin_painel.php' : 'painel.php';
}

/** Guarda de página: exige login, perfil autorizado e método permitido. */
function exigir_acesso_pagina(): array
{
    $usuario = usuario_atual();
    if ($usuario === null) {
        redirecionar('login.php');
    }

    $rota = rotas()[basename($_SERVER['SCRIPT_NAME'])] ?? null;
    if ($rota === null || !in_array($usuario['perfil'], $rota['perfis'], true)) {
        registrar('acesso_negado', (int) $usuario['id'], null, basename($_SERVER['SCRIPT_NAME']));
        abortar(403, 'Acesso negado: seu perfil não tem permissão para esta operação.');
    }

    $metodo = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
    if (!in_array($metodo, $rota['metodos'], true)) {
        header('Allow: ' . implode(', ', $rota['metodos']));
        abortar(405, 'Método não permitido.');
    }
    return $usuario;
}

/** Páginas de login e cadastro: quem já entrou vai para a própria área. */
function exigir_visitante(): void
{
    $usuario = usuario_atual();
    if ($usuario !== null) {
        redirecionar(pagina_inicial($usuario['perfil']));
    }
}

/** Itens de menu visíveis, derivados da mesma configuração usada pela guarda. */
function itens_menu(string $perfil): array
{
    $itens = [];
    foreach (rotas() as $arquivo => $rota) {
        if (isset($rota['menu']) && in_array($perfil, $rota['perfis'], true)) {
            $itens[$arquivo] = $rota['menu'];
        }
    }
    return $itens;
}

/* ---- Regras sobre um chamado específico ---- */

function pode_ver(array $usuario, array $chamado): bool
{
    return $usuario['perfil'] === 'admin'
        || (int) $chamado['user_id'] === (int) $usuario['id'];
}

function pode_editar(array $usuario, array $chamado): bool
{
    return $usuario['perfil'] === 'funcionario'
        && (int) $chamado['user_id'] === (int) $usuario['id']
        && $chamado['status'] === 'pendente';
}

function pode_excluir(array $usuario, array $chamado): bool
{
    return $usuario['perfil'] === 'admin' || pode_editar($usuario, $chamado);
}

/**
 * RS06 (IDOR): busca o chamado e confere o acesso. Chamado inexistente e chamado de
 * outra pessoa produzem a mesma resposta 404, sem revelar quais IDs existem.
 */
function exigir_chamado_visivel(array $usuario, int $id): array
{
    $chamado = $id > 0 ? buscar_chamado($id) : null;
    if ($chamado === null || !pode_ver($usuario, $chamado)) {
        if ($chamado !== null) {
            registrar('acesso_negado', (int) $usuario['id'], $id, 'chamado de outro usuário');
        }
        abortar(404, 'Chamado não encontrado.');
    }
    return $chamado;
}

/** RF04: o status só avança uma etapa; manter o atual permite apenas atualizar a resposta. */
function status_permitidos(string $atual): array
{
    return match ($atual) {
        'pendente'       => ['pendente', 'em_atendimento'],
        'em_atendimento' => ['em_atendimento', 'resolvido'],
        'resolvido'      => ['resolvido'],
        default          => [],
    };
}
