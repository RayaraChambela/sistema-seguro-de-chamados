<?php
/** Trechos de HTML compartilhados entre os painéis e as páginas de chamado. */
declare(strict_types=1);

function selo_status(string $status): string
{
    $cor = ['pendente' => 'warning', 'em_atendimento' => 'info', 'resolvido' => 'success'][$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $cor . '">' . e(STATUS[$status] ?? $status) . '</span>';
}

function data_br(string $data): string
{
    return (new DateTimeImmutable($data))->format('d/m/Y H:i');
}

function cartoes_indicadores(array $totais): void
{
    $rotulos = ['pendente' => 'Pendentes', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvidos'];
    echo '<div class="row g-3 mb-4">';
    foreach ($rotulos as $status => $rotulo) {
        echo '<div class="col-12 col-sm-4"><div class="card text-center shadow-sm"><div class="card-body">'
            . '<div class="text-secondary">' . e($rotulo) . '</div>'
            . '<div class="display-6" data-indicador="' . e($status) . '">' . e($totais[$status]) . '</div>'
            . '</div></div></div>';
    }
    echo '</div>';
}

function botao_excluir(array $chamado): void
{
    ?>
    <form method="post" action="chamado_excluir.php" class="d-inline"
          data-confirmar="Excluir este chamado? A ação não pode ser desfeita.">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= e($chamado['id']) ?>">
        <button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button>
    </form>
    <?php
}

function tabela_chamados(array $usuario, array $chamados): void
{
    $admin = $usuario['perfil'] === 'admin';
    if ($chamados === []) {
        echo '<p class="text-secondary">Nenhum chamado encontrado.</p>';
        return;
    }
    ?>
    <div class="table-responsive card shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Chamado</th>
                    <?php if ($admin): ?><th>Autor</th><?php endif; ?>
                    <th>Categoria</th><th>Prioridade</th><th>Status</th><th>Abertura</th><th>Ações</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($chamados as $c): ?>
                <tr>
                    <td class="celula-titulo"><?= e($c['titulo']) ?></td>
                    <?php if ($admin): ?><td><?= e($c['autor_nome']) ?></td><?php endif; ?>
                    <td><?= e(CATEGORIAS[$c['categoria']]) ?></td>
                    <td><?= e(PRIORIDADES[$c['prioridade']]) ?></td>
                    <td><?= selo_status($c['status']) ?></td>
                    <td class="text-nowrap"><?= e(data_br($c['created_at'])) ?></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="chamado_ver.php?id=<?= e($c['id']) ?>">
                            <?= $admin ? 'Atender' : 'Ver' ?></a>
                        <?php if (pode_editar($usuario, $c)): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="chamado_editar.php?id=<?= e($c['id']) ?>">Editar</a>
                        <?php endif; ?>
                        <?php if (pode_excluir($usuario, $c)) { botao_excluir($c); } ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function formulario_chamado(string $acao, array $dados, string $rotuloBotao): void
{
    ?>
    <form method="post" action="<?= e($acao) ?>" class="card card-body shadow-sm">
        <?= campo_csrf() ?>
        <div class="mb-3">
            <label class="form-label" for="titulo">Título</label>
            <input class="form-control" id="titulo" name="titulo" minlength="3" maxlength="120"
                   value="<?= e($dados['titulo']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="descricao">Descrição do problema</label>
            <textarea class="form-control" id="descricao" name="descricao" rows="6" maxlength="5000"
                      required><?= e($dados['descricao']) ?></textarea>
        </div>
        <div class="row">
            <?php foreach (['categoria' => ['Categoria', CATEGORIAS], 'prioridade' => ['Prioridade', PRIORIDADES]]
                           as $nome => [$rotulo, $opcoes]): ?>
            <div class="col-sm-6 mb-3">
                <label class="form-label" for="<?= $nome ?>"><?= $rotulo ?></label>
                <select class="form-select" id="<?= $nome ?>" name="<?= $nome ?>" required>
                    <?php foreach ($opcoes as $valor => $texto): ?>
                    <option value="<?= e($valor) ?>" <?= $dados[$nome] === $valor ? 'selected' : '' ?>><?= e($texto) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endforeach; ?>
        </div>
        <div>
            <button class="btn btn-primary" type="submit"><?= e($rotuloBotao) ?></button>
            <a class="btn btn-link" href="painel.php">Cancelar</a>
        </div>
    </form>
    <?php
}

function filtros_da_url(): array
{
    $q = texto_limpo(parametro('q')) ?? '';
    return [
        'q'          => mb_substr($q, 0, 100, 'UTF-8'),
        'status'     => parametro('status'),
        'prioridade' => parametro('prioridade'),
        'categoria'  => parametro('categoria'),
    ];
}

function links_paginacao(string $arquivo, array $filtros, int $pagina, int $paginas): void
{
    if ($paginas <= 1) {
        return;
    }
    echo '<nav class="mt-3" aria-label="Paginação"><ul class="pagination flex-wrap">';
    for ($i = 1; $i <= $paginas; $i++) {
        $url = $arquivo . '?' . http_build_query(array_filter($filtros, 'strlen') + ['pagina' => $i]);
        echo '<li class="page-item' . ($i === $pagina ? ' active' : '') . '">'
            . '<a class="page-link" href="' . e($url) . '">' . $i . '</a></li>';
    }
    echo '</ul></nav>';
}

/** Indicadores, filtros, tabela e paginação: usado pelos dois painéis. */
function conteudo_painel(array $usuario, string $arquivo): void
{
    cartoes_indicadores(indicadores($usuario));

    $filtros = filtros_da_url();
    $paginas = max(1, (int) ceil(contar_chamados($usuario, $filtros) / POR_PAGINA));
    $pagina = min(max(1, id_valido(parametro('pagina'))), $paginas);
    ?>
    <form method="get" action="<?= e($arquivo) ?>" class="row g-2 mb-3">
        <div class="col-12 col-md-4">
            <input class="form-control" name="q" value="<?= e($filtros['q']) ?>" maxlength="100"
                   placeholder="Pesquisar no título ou descrição" aria-label="Pesquisar">
        </div>
        <?php foreach (['status' => ['Todos os status', STATUS],
                        'prioridade' => ['Todas as prioridades', PRIORIDADES],
                        'categoria' => ['Todas as categorias', CATEGORIAS]] as $nome => [$todos, $opcoes]): ?>
        <div class="col-6 col-md-2">
            <select class="form-select" name="<?= $nome ?>" aria-label="<?= $todos ?>">
                <option value=""><?= $todos ?></option>
                <?php foreach ($opcoes as $valor => $texto): ?>
                <option value="<?= e($valor) ?>" <?= $filtros[$nome] === $valor ? 'selected' : '' ?>><?= e($texto) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endforeach; ?>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button class="btn btn-secondary flex-fill" type="submit">Filtrar</button>
            <a class="btn btn-outline-secondary" href="<?= e($arquivo) ?>">Limpar</a>
        </div>
    </form>
    <?php
    tabela_chamados($usuario, listar_chamados($usuario, $filtros, $pagina));
    links_paginacao($arquivo, $filtros, $pagina, $paginas);
}
