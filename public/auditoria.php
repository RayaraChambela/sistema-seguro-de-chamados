<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/views/chamados.php';
exigir_acesso_pagina();   // somente administrador

$porPagina = 20;
$total = (int) consulta('SELECT COUNT(*) FROM audit_log')->fetchColumn();
$paginas = max(1, (int) ceil($total / $porPagina));
$pagina = min(max(1, id_valido(parametro('pagina'))), $paginas);
$registros = consulta(
    'SELECT a.created_at, a.acao, a.ticket_id, a.detalhe, a.ip, u.nome
       FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
      ORDER BY a.id DESC LIMIT ? OFFSET ?',
    [$porPagina, ($pagina - 1) * $porPagina]
)->fetchAll();

pagina_inicio('Auditoria');
?>
<h1 class="h4 mb-3">Registro de auditoria</h1>
<div class="table-responsive card shadow-sm">
    <table class="table table-sm mb-0">
        <thead><tr><th>Quando</th><th>Usuário</th><th>Ação</th><th>Chamado</th><th>Detalhe</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($registros as $r): ?>
            <tr>
                <td class="text-nowrap"><?= e(data_br($r['created_at'])) ?></td>
                <td><?= e($r['nome'] ?? 'não autenticado') ?></td>
                <td><?= e($r['acao']) ?></td>
                <td><?= e($r['ticket_id']) ?></td>
                <td><?= e($r['detalhe']) ?></td>
                <td><?= e($r['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php
links_paginacao('auditoria.php', [], $pagina, $paginas);
pagina_fim();
