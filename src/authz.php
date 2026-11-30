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
