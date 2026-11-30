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

/** RF05: o filtro por dono é aplicado no SQL, antes de os dados saírem do banco. */
function listar_chamados(array $usuario): array
{
    $sql = SELECT_CHAMADO;
    $parametros = [];
    if ($usuario['perfil'] !== 'admin') {
        $sql .= ' WHERE t.user_id = ?';
        $parametros[] = (int) $usuario['id'];
    }
    return consulta($sql . ' ORDER BY t.created_at DESC, t.id DESC', $parametros)->fetchAll();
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
