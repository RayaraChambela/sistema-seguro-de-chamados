<?php
/** Acesso a dados dos chamados. Todas as consultas são preparadas. */
declare(strict_types=1);

const SELECT_CHAMADO = 'SELECT t.id, t.user_id, t.titulo, t.descricao, t.categoria, t.prioridade,
        t.status, t.resposta, t.created_at, t.updated_at, u.nome AS autor_nome, u.email AS autor_email
    FROM tickets t JOIN users u ON u.id = t.user_id';

function buscar_chamado(int $id): ?array
{
    return consulta(SELECT_CHAMADO . ' WHERE t.id = ?', [$id])->fetch() ?: null;
}

const POR_PAGINA = 10;

/**
 * Condições da listagem. RF05: o filtro por dono é aplicado no SQL e não pode ser
 * removido por parâmetros da URL. O texto do WHERE só contém trechos fixos do código.
 */
function condicoes_listagem(array $usuario, array $filtros): array
{
    $onde = [];
    $parametros = [];
    if ($usuario['perfil'] !== 'admin') {
        $onde[] = 't.user_id = ?';
        $parametros[] = (int) $usuario['id'];
    }
    foreach (['status' => STATUS, 'prioridade' => PRIORIDADES, 'categoria' => CATEGORIAS] as $coluna => $validos) {
        if (array_key_exists($filtros[$coluna] ?? '', $validos)) {
            $onde[] = "t.$coluna = ?";          // $coluna vem do array fixo acima
            $parametros[] = $filtros[$coluna];
        }
    }
    if (($filtros['q'] ?? '') !== '') {
        // % e _ digitados pelo usuário são tratados como texto, não como curingas.
        $termo = '%' . addcslashes($filtros['q'], '\\%_') . '%';
        $onde[] = '(t.titulo LIKE ? OR t.descricao LIKE ?)';
        array_push($parametros, $termo, $termo);
    }
    return [$onde === [] ? '' : ' WHERE ' . implode(' AND ', $onde), $parametros];
}

function contar_chamados(array $usuario, array $filtros = []): int
{
    [$onde, $parametros] = condicoes_listagem($usuario, $filtros);
    return (int) consulta('SELECT COUNT(*) FROM tickets t' . $onde, $parametros)->fetchColumn();
}

function listar_chamados(array $usuario, array $filtros = [], int $pagina = 1): array
{
    [$onde, $parametros] = condicoes_listagem($usuario, $filtros);
    array_push($parametros, POR_PAGINA, (max(1, $pagina) - 1) * POR_PAGINA);
    return consulta(
        SELECT_CHAMADO . $onde . ' ORDER BY t.created_at DESC, t.id DESC LIMIT ? OFFSET ?',
        $parametros
    )->fetchAll();
}

function indicadores(array $usuario): array
{
    $sql = 'SELECT status, COUNT(*) AS total FROM tickets';
    $parametros = [];
    if ($usuario['perfil'] !== 'admin') {
        $sql .= ' WHERE user_id = ?';
        $parametros[] = (int) $usuario['id'];
    }
    $totais = array_fill_keys(array_keys(STATUS), 0);
    foreach (consulta($sql . ' GROUP BY status', $parametros) as $linha) {
        $totais[$linha['status']] = (int) $linha['total'];
    }
    return $totais;
}

/** O status não é informado: o padrão do banco (pendente) é sempre usado. */
function criar_chamado(int $userId, array $d): int
{
    consulta(
        'INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade) VALUES (?, ?, ?, ?, ?)',
        [$userId, $d['titulo'], $d['descricao'], $d['categoria'], $d['prioridade']]
    );
    return (int) db()->lastInsertId();
}

/** Dono e status fazem parte do WHERE: a regra vale no instante da escrita. */
function atualizar_chamado_pendente(int $id, int $userId, array $d): bool
{
    return consulta(
        "UPDATE tickets SET titulo = ?, descricao = ?, categoria = ?, prioridade = ?
          WHERE id = ? AND user_id = ? AND status = 'pendente'",
        [$d['titulo'], $d['descricao'], $d['categoria'], $d['prioridade'], $id, $userId]
    )->rowCount() === 1;
}

function excluir_chamado_pendente(int $id, int $userId): bool
{
    return consulta(
        "DELETE FROM tickets WHERE id = ? AND user_id = ? AND status = 'pendente'",
        [$id, $userId]
    )->rowCount() === 1;
}

/** Uso exclusivo do administrador. */
function excluir_qualquer_chamado(int $id): bool
{
    return consulta('DELETE FROM tickets WHERE id = ?', [$id])->rowCount() === 1;
}

/** Uso exclusivo do administrador. Falha se outro admin mudou o status nesse intervalo. */
function atender_chamado(int $id, string $statusAtual, string $novoStatus, ?string $resposta): bool
{
    return consulta(
        'UPDATE tickets SET status = ?, resposta = ? WHERE id = ? AND status = ?',
        [$novoStatus, $resposta, $id, $statusAtual]
    )->rowCount() === 1;
}
