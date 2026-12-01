<?php
/**
 * Testes de segurança, autenticação e autorização por requisições HTTP reais.
 *
 * ATENÇÃO: apaga e recria os dados do banco de TESTE (o nome precisa terminar em _test).
 *
 * Preparação (uma vez, como root do MySQL):  CREATE DATABASE chamados_test;
 * Uso (Linux/macOS):  TEST_DB_USER=root TEST_DB_PASS=sua_senha php tests/testes.php
 * Uso (PowerShell):   $env:TEST_DB_USER="root"; $env:TEST_DB_PASS=""; php tests/testes.php
 * Requer as extensões pdo_mysql, curl e mbstring.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$raiz = dirname(__DIR__);
$banco = getenv('TEST_DB_NAME') ?: 'chamados_test';
if (!str_ends_with($banco, '_test')) {
    fwrite(STDERR, "Por segurança, o banco de testes precisa terminar em _test.\n");
    exit(1);
}

const SENHAS = ['roberto' => 'Admin-Teste-123', 'carlos' => 'Carlos-Teste-123', 'mariana' => 'Mariana-Teste-123'];
$PORTA = (int) (getenv('TEST_PORT') ?: 8099);

$ambiente = array_merge(getenv(), [
    'APP_ENV' => 'test',
    'DB_HOST' => getenv('TEST_DB_HOST') ?: '127.0.0.1',
    'DB_PORT' => getenv('TEST_DB_PORT') ?: '3306',
    'DB_NAME' => $banco,
    'DB_USER' => getenv('TEST_DB_USER') ?: 'root',
    'DB_PASS' => getenv('TEST_DB_PASS') ?: '',
    'SEED_ADMIN_PASS' => SENHAS['roberto'],
    'SEED_CARLOS_PASS' => SENHAS['carlos'],
    'SEED_MARIANA_PASS' => SENHAS['mariana'],
]);
foreach ($ambiente as $chave => $valor) {
    putenv("$chave=$valor");
}

require $raiz . '/src/db.php';

foreach (array_filter(array_map('trim', explode(';', preg_replace('/^--.*$/m', '', file_get_contents("$raiz/database/schema.sql"))))) as $comando) {
    db()->exec($comando);
}

function semear(): void
{
    global $raiz, $ambiente;
    $p = proc_open([PHP_BINARY, "$raiz/database/seed.php", '--reset'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $canos, $raiz, $ambiente);
    stream_get_contents($canos[1]);
    $erro = stream_get_contents($canos[2]);
    if (proc_close($p) !== 0) {
        throw new RuntimeException("Seed falhou: $erro");
    }
}

function subir_servidor(int $porta, array $extra = []): mixed
{
    global $raiz, $ambiente;
    if ($ja = @fsockopen('127.0.0.1', $porta)) {
        fclose($ja);
        throw new RuntimeException("A porta $porta já está em uso. Defina TEST_PORT.");
    }
    $log = tempnam(sys_get_temp_dir(), 'srv');
    $p = proc_open([PHP_BINARY, '-S', "127.0.0.1:$porta", '-t', "$raiz/public"],
        [1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $canos, $raiz, array_merge($ambiente, $extra));
    for ($i = 0; $i < 50; $i++) {
        usleep(100000);
        if ($s = @fsockopen('127.0.0.1', $porta)) {
            fclose($s);
            return $p;
        }
    }
    throw new RuntimeException('Servidor de teste não iniciou.');
}

/** Cliente HTTP mínimo com cookie de sessão próprio. Não segue redirecionamentos. */
final class Cliente
{
    public string $sid = '';

    public function __construct(private int $porta) {}

    public function preparar(string $metodo, string $caminho, array|string|null $dados = null): CurlHandle
    {
        $c = curl_init("http://127.0.0.1:{$this->porta}/$caminho");
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
            CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_TIMEOUT => 20]);
        if ($this->sid !== '') {
            curl_setopt($c, CURLOPT_COOKIE, "chamados_sid={$this->sid}");
        }
        if ($dados !== null) {
            curl_setopt($c, CURLOPT_POSTFIELDS, is_array($dados) ? http_build_query($dados) : $dados);
        }
        return $c;
    }

    public function ler(CurlHandle $c, string $bruto): array
    {
        $tam = curl_getinfo($c, CURLINFO_HEADER_SIZE);
        $cab = substr($bruto, 0, $tam);
        if (preg_match_all('/^Set-Cookie: chamados_sid=([^;\r\n]*)/mi', $cab, $m)) {
            $ultimo = end($m[1]);
            $this->sid = $ultimo === 'deleted' ? '' : $ultimo;
        }
        preg_match('/^Location: (.*)$/mi', $cab, $local);
        return ['codigo' => curl_getinfo($c, CURLINFO_RESPONSE_CODE), 'cab' => $cab,
                'corpo' => substr($bruto, $tam), 'destino' => trim($local[1] ?? '')];
    }

    public function req(string $metodo, string $caminho, array|string|null $dados = null): array
    {
        $c = $this->preparar($metodo, $caminho, $dados);
        $bruto = curl_exec($c);
        if ($bruto === false) {
            throw new RuntimeException(curl_error($c));
        }
        return $this->ler($c, $bruto);
    }

    public function get(string $caminho): array { return $this->req('GET', $caminho); }

    public function token(string $pagina = 'login.php'): string
    {
        $r = $this->get($pagina);
        if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $r['corpo'], $m)) {
            throw new RuntimeException("Sem token CSRF em $pagina (HTTP {$r['codigo']})");
        }
        return $m[1];
    }

    /** POST com um token CSRF VÁLIDO: assim uma recusa vem da autorização, não do CSRF. */
    public function post(string $caminho, array $dados = []): array
    {
        $pagina = 'login.php';
        $r = $this->get($pagina);
        if ($r['codigo'] === 302) {
            $pagina = $r['destino'];
        }
        return $this->req('POST', $caminho, ['csrf_token' => $this->token($pagina)] + $dados);
    }
}

function entrar(string $apelido): Cliente
{
    global $PORTA;
    $c = new Cliente($PORTA);
    $r = $c->post('login.php', ['email' => "$apelido@exemplo.test", 'senha' => SENHAS[$apelido]]);
    if ($r['codigo'] !== 302) {
        throw new RuntimeException("Login de $apelido falhou: HTTP {$r['codigo']}");
    }
    return $c;
}

function um(string $sql, array $p = []): mixed { return consulta($sql, $p)->fetchColumn(); }
function id_de(string $titulo): int { return (int) um('SELECT id FROM tickets WHERE titulo = ?', [$titulo]); }
function foto(): string { return json_encode(consulta('SELECT * FROM tickets ORDER BY id')->fetchAll()); }
function limpar_limite(): void { db()->exec('DELETE FROM login_attempts'); }

$resultados = [];
$falhas = [];

function confere(bool $condicao, string $descricao): void
{
    global $falhas, $verificacoes;
    $verificacoes++;
    if (!$condicao) {
        $falhas[] = $descricao;
    }
}

function teste(string $id, string $nome, callable $corpo): void
{
    global $resultados, $falhas, $verificacoes;
    $falhas = [];
    $verificacoes = 0;
    try {
        semear();   // cada teste começa com o mesmo estado
        $corpo();
    } catch (Throwable $erro) {
        $falhas[] = 'Exceção: ' . $erro->getMessage();
    }
    $ok = $falhas === [];
    $resultados[$id] = $ok;
    printf("[%s] %s %s (%d verificações)\n", $ok ? 'APROVADO' : 'FALHOU  ', $id, $nome, $verificacoes);
    foreach ($falhas as $f) {
        echo "           - $f\n";
    }
}

$servidor = subir_servidor($PORTA);
$campos = ['titulo' => 'Titulo alterado', 'descricao' => 'Descricao alterada', 'categoria' => 'rede', 'prioridade' => 'alta'];

echo "== Checklist de auditoria do enunciado ==\n";

teste('T01', 'Acesso sem autenticação', function () use ($PORTA, $campos) {
    $anonimo = new Cliente($PORTA);
    $antes = foto();
    foreach (['painel.php', 'admin_painel.php', 'chamado_novo.php', 'chamado_ver.php?id=1', 'chamado_editar.php?id=1', 'auditoria.php'] as $u) {
        $r = $anonimo->get($u);
        confere($r['codigo'] === 302 && $r['destino'] === 'login.php', "GET $u deveria redirecionar (veio {$r['codigo']})");
        confere(!str_contains($r['corpo'], 'Impressora'), "GET $u vazou conteúdo");
    }
    foreach (['chamado_novo.php', 'chamado_excluir.php', 'chamado_atender.php', 'logout.php'] as $u) {
        $r = $anonimo->post($u, $campos + ['id' => id_de('Computador lento'), 'status' => 'em_atendimento']);
        confere($r['codigo'] === 302 && $r['destino'] === 'login.php', "POST $u anônimo deveria redirecionar");
    }
    confere(foto() === $antes, 'Banco foi alterado por anônimo');
});

teste('T02', 'Credenciais inválidas', function () use ($PORTA) {
    $mensagens = [];
    foreach ([['carlos@exemplo.test', 'senha-errada'], ['ninguem@exemplo.test', 'senha-errada'], ['carlos@exemplo.test', ''], ['', '']] as [$email, $senha]) {
        $c = new Cliente($PORTA);
        $r = $c->post('login.php', compact('email', 'senha'));
        confere($r['codigo'] === 401, "Login inválido deveria dar 401 (veio {$r['codigo']})");
        $mensagens[] = str_contains($r['corpo'], 'E-mail ou senha inválidos.');
        confere($c->get('painel.php')['codigo'] === 302, 'Sessão autenticada após falha');
    }
    confere(!in_array(false, $mensagens, true), 'A mensagem deveria ser a mesma em todos os casos');
});

teste('T03', 'Armazenamento de senhas', function () {
    $linhas = consulta('SELECT email, password_hash FROM users')->fetchAll();
    foreach ($linhas as $l) {
        $apelido = strstr($l['email'], '@', true);
        confere(password_get_info($l['password_hash'])['algoName'] === 'bcrypt', "{$l['email']}: não é hash bcrypt");
        confere(password_verify(SENHAS[$apelido], $l['password_hash']), "{$l['email']}: password_verify falhou");
        confere(!str_contains($l['password_hash'], SENHAS[$apelido]), "{$l['email']}: senha em texto puro");
    }
    confere(count($linhas) === 3, 'Esperados 3 usuários');
});

teste('T04', 'Acesso a registros de terceiros (IDOR)', function () use ($campos) {
    $carlos = entrar('carlos');
    $alvo = id_de('Computador lento');       // pendente, de Mariana
    $antes = foto();
    $r = $carlos->get("chamado_ver.php?id=$alvo");
    confere($r['codigo'] === 404 && !str_contains($r['corpo'], 'demora muito'), 'Carlos conseguiu ver');
    $inexistente = $carlos->get('chamado_ver.php?id=999999999');
    $semToken = fn (string $h) => preg_replace('/value="[a-f0-9]{64}"/', '', $h);
    confere($inexistente['codigo'] === 404 && $semToken($inexistente['corpo']) === $semToken($r['corpo']), 'Respostas revelam se o ID existe');
    confere($carlos->get("chamado_editar.php?id=$alvo")['codigo'] === 404, 'Abriu a edição alheia');
    confere($carlos->post("chamado_editar.php?id=$alvo", $campos)['codigo'] === 404, 'Editou chamado alheio');
    confere($carlos->post('chamado_excluir.php', ['id' => $alvo])['codigo'] === 404, 'Excluiu chamado alheio');
    confere(foto() === $antes, 'O banco foi alterado');
    $painel = $carlos->get('painel.php?q=Computador&user_id=' . um("SELECT id FROM users WHERE email='mariana@exemplo.test'"));
    confere(!str_contains($painel['corpo'], 'Computador lento'), 'Listagem ou pesquisa expôs chamado alheio');
    $painel = $carlos->get('painel.php')['corpo'];
    foreach (['pendente' => 1, 'em_atendimento' => 1, 'resolvido' => 0] as $s => $n) {
        confere(str_contains($painel, "data-indicador=\"$s\">$n<"), "Indicador $s do Carlos deveria ser $n");
    }
    $admin = entrar('roberto')->get('admin_painel.php')['corpo'];
    foreach (['pendente' => 2, 'em_atendimento' => 1, 'resolvido' => 1] as $s => $n) {
        confere(str_contains($admin, "data-indicador=\"$s\">$n<"), "Indicador $s do admin deveria ser $n");
    }
    confere(str_contains($admin, 'Mariana Alves') && str_contains($admin, 'Carlos Souza'), 'Admin não identifica os autores');
});

teste('T05', 'Escalonamento de privilégios no cadastro', function () use ($PORTA) {
    $c = new Cliente($PORTA);
    $r = $c->post('cadastro.php', ['nome' => 'Intruso', 'email' => 'intruso@exemplo.test', 'senha' => 'Senha-Forte-1',
        'confirmacao' => 'Senha-Forte-1', 'perfil' => 'admin', 'role' => 'admin', 'id' => 1]);
    confere($r['codigo'] === 302, "Cadastro deveria funcionar (veio {$r['codigo']})");
    confere(um("SELECT perfil FROM users WHERE email='intruso@exemplo.test'") === 'funcionario', 'Perfil foi manipulado');
    $r = $c->post('login.php', ['email' => 'intruso@exemplo.test', 'senha' => 'Senha-Forte-1', 'perfil' => 'admin']);
    confere($r['destino'] === 'painel.php', 'Deveria ir para a área do funcionário');
    confere($c->get('admin_painel.php?perfil=admin')['codigo'] === 403, 'Acessou área administrativa');
    $c->post('chamado_novo.php', ['titulo' => 'Teste perfil', 'descricao' => 'Descricao teste', 'categoria' => 'rede',
        'prioridade' => 'baixa', 'perfil' => 'admin']);
    confere((int) um("SELECT COUNT(*) FROM users WHERE perfil='admin'") === 1, 'Surgiu outro administrador');
});

teste('T06', 'Acesso administrativo indevido', function () {
    $carlos = entrar('carlos');
    foreach (['admin_painel.php', 'auditoria.php'] as $u) {
        $r = $carlos->get($u);
        confere($r['codigo'] === 403, "$u deveria dar 403 (veio {$r['codigo']})");
        confere(!str_contains($r['corpo'], 'Mariana'), "$u vazou dados");
    }
    $menu = $carlos->get('painel.php')['corpo'];
    confere(!str_contains($menu, 'href="admin_painel.php"') && !str_contains($menu, 'href="auditoria.php"'), 'Menu mostra itens de admin');
    $admin = entrar('roberto');
    confere($admin->get('auditoria.php')['codigo'] === 200, 'Admin deveria ver auditoria');
    confere($admin->get('chamado_novo.php')['codigo'] === 403, 'Abrir chamado é ação do funcionário');
});

teste('T07', 'Manipulação de status', function () use ($campos) {
    $carlos = entrar('carlos');
    $id = id_de('Impressora indisponível');
    $r = $carlos->post('chamado_atender.php', ['id' => $id, 'status' => 'em_atendimento', 'resposta' => 'forjada']);
    confere($r['codigo'] === 403, "Rota de atendimento deveria dar 403 (veio {$r['codigo']})");
    confere(um('SELECT status FROM tickets WHERE id=?', [$id]) === 'pendente', 'Status alterado');
    // Campos extras na edição e na abertura são ignorados.
    $r = $carlos->post("chamado_editar.php?id=$id", $campos + ['status' => 'resolvido', 'resposta' => 'forjada', 'user_id' => 1]);
    confere($r['codigo'] === 302, 'Edição legítima deveria funcionar');
    $l = consulta('SELECT status, resposta, user_id FROM tickets WHERE id=?', [$id])->fetch();
    confere($l['status'] === 'pendente' && $l['resposta'] === null, 'Edição alterou status ou resposta');
    confere((int) $l['user_id'] === (int) um("SELECT id FROM users WHERE email='carlos@exemplo.test'"), 'Edição trocou o dono');
    $carlos->post('chamado_novo.php', ['titulo' => 'Novo forjado', 'status' => 'resolvido', 'resposta' => 'x', 'user_id' => 1] + $campos);
    $carlos->post('chamado_novo.php', ['status' => 'resolvido', 'resposta' => 'x', 'user_id' => 1, 'titulo' => 'Novo forjado 2'] + $campos);
    $n = consulta("SELECT status, resposta FROM tickets WHERE titulo='Novo forjado 2'")->fetch();
    confere($n !== false && $n['status'] === 'pendente' && $n['resposta'] === null, 'Novo chamado não nasceu pendente');
});

teste('T08', 'SQL Injection', function () use ($PORTA, $campos) {
    foreach (["' OR '1'='1", "roberto@exemplo.test' -- ", "' UNION SELECT 1,'admin','x' -- "] as $payload) {
        $c = new Cliente($PORTA);
        $r = $c->post('login.php', ['email' => $payload, 'senha' => $payload]);
        confere($r['codigo'] === 401, "Login com $payload deveria falhar (veio {$r['codigo']})");
    }
    $carlos = entrar('carlos');
    foreach (['q=' . rawurlencode("' OR 1=1 -- "), 'q=%25', 'q=_', 'status=' . rawurlencode("pendente' OR '1'='1"), 'pagina=' . rawurlencode('1; DROP TABLE tickets')] as $qs) {
        $r = $carlos->get("painel.php?$qs");
        confere($r['codigo'] === 200 && !str_contains($r['corpo'], 'Computador lento'), "painel.php?$qs alterou a consulta");
    }
    confere(str_contains($carlos->get('painel.php?q=%25')['corpo'], 'Nenhum chamado'), '% deveria ser tratado como texto');
    confere($carlos->get('chamado_ver.php?id=' . rawurlencode('1 OR 1=1'))['codigo'] === 404, 'ID injetado aceito');
    $titulo = "x'); DROP TABLE tickets; -- ";
    $carlos->post('chamado_novo.php', ['titulo' => $titulo] + $campos);
    confere(um('SELECT titulo FROM tickets ORDER BY id DESC LIMIT 1') === trim($titulo), 'Texto não foi gravado literalmente');
    confere((int) um('SELECT COUNT(*) FROM tickets') === 5, 'Quantidade de chamados inesperada');
});

teste('T09', 'Cross-Site Scripting (XSS)', function () use ($PORTA, $campos) {
    $payload = '<script>alert("xss")</script><img src=x onerror=alert(1)>';
    $quebra = '"><svg onload=alert(2)>';
    $novo = new Cliente($PORTA);
    $novo->post('cadastro.php', ['nome' => $quebra, 'email' => 'xss@exemplo.test', 'senha' => 'Senha-Forte-1', 'confirmacao' => 'Senha-Forte-1']);
    $novo->post('login.php', ['email' => 'xss@exemplo.test', 'senha' => 'Senha-Forte-1']);
    $novo->post('chamado_novo.php', ['titulo' => $quebra, 'descricao' => "</textarea>$payload"] + $campos);
    $id = (int) um('SELECT MAX(id) FROM tickets');
    $admin = entrar('roberto');
    $admin->post('chamado_atender.php', ['id' => $id, 'status' => 'pendente', 'resposta' => "</textarea>$payload"]);
    $paginas = [
        'painel' => $novo->get('painel.php'), 'ver' => $novo->get("chamado_ver.php?id=$id"),
        'editar' => $novo->get("chamado_editar.php?id=$id"), 'admin' => $admin->get('admin_painel.php'),
        'atender' => $admin->get("chamado_ver.php?id=$id"),
        'busca' => $admin->get('admin_painel.php?q=' . rawurlencode($quebra)),
    ];
    foreach ($paginas as $nome => $r) {
        confere($r['codigo'] === 200, "$nome: HTTP {$r['codigo']}");
        confere(!str_contains($r['corpo'], '<script>alert') && !str_contains($r['corpo'], '<img src=x') && !str_contains($r['corpo'], '<svg onload'), "$nome: HTML não escapado");
        confere(str_contains($r['corpo'], '&lt;svg onload') || str_contains($r['corpo'], '&lt;script&gt;'), "$nome: conteúdo escapado não encontrado");
    }
    confere(str_contains($paginas['ver']['cab'], "Content-Security-Policy: default-src 'self'"), 'CSP ausente');
});

teste('T10', 'CSRF', function () use ($PORTA, $campos) {
    $carlos = entrar('carlos');
    $admin = entrar('roberto');
    $meu = id_de('Impressora indisponível');
    $tokenDoAtacante = (new Cliente($PORTA))->token();
    $antes = foto();
    $casos = [
        [$carlos, 'chamado_novo.php', $campos], [$carlos, "chamado_editar.php?id=$meu", $campos],
        [$carlos, 'chamado_excluir.php', ['id' => $meu]], [$carlos, 'logout.php', []],
        [$admin, 'chamado_atender.php', ['id' => $meu, 'status' => 'em_atendimento']],
        [$admin, 'chamado_excluir.php', ['id' => $meu]],
    ];
    foreach ($casos as [$cliente, $url, $dados]) {
        foreach (['sem token' => [], 'token falso' => ['csrf_token' => str_repeat('a', 64)], 'token de outra sessão' => ['csrf_token' => $tokenDoAtacante]] as $tipo => $t) {
            $r = $cliente->req('POST', $url, $t + $dados);
            confere($r['codigo'] === 403, "$url $tipo deveria dar 403 (veio {$r['codigo']})");
        }
    }
    confere(foto() === $antes, 'Banco alterado sem token válido');
    confere($carlos->get('painel.php')['codigo'] === 200, 'Logout forjado encerrou a sessão');
    foreach (['login.php' => ['email' => 'carlos@exemplo.test', 'senha' => SENHAS['carlos']],
              'cadastro.php' => ['nome' => 'Sem Token', 'email' => 'st@exemplo.test', 'senha' => 'Senha-Forte-1', 'confirmacao' => 'Senha-Forte-1']] as $u => $d) {
        $c = new Cliente($PORTA);
        $c->get($u);
        confere($c->req('POST', $u, $d)['codigo'] === 403, "$u sem token deveria dar 403");
    }
    confere((int) um('SELECT COUNT(*) FROM users') === 3, 'Cadastro sem token foi aceito');
    // Operações que alteram dados não aceitam GET.
    foreach (["chamado_excluir.php?id=$meu", 'logout.php'] as $u) {
        confere($carlos->get($u)['codigo'] === 405, "GET $u deveria dar 405");
    }
    confere(foto() === $antes, 'GET alterou dados');
});

teste('T11', 'Restrição de edição e exclusão', function () use ($campos) {
    foreach ([['carlos', 'Falha de conexão'], ['mariana', 'Instalação de software']] as [$quem, $titulo]) {
        $c = entrar($quem);
        $id = id_de($titulo);
        $antes = foto();
        confere($c->get("chamado_editar.php?id=$id")['codigo'] === 403, "$titulo: formulário de edição abriu");
        confere($c->post("chamado_editar.php?id=$id", $campos)['codigo'] === 403, "$titulo: edição aceita");
        confere($c->post('chamado_excluir.php', ['id' => $id])['codigo'] === 403, "$titulo: exclusão aceita");
        confere($c->get("chamado_ver.php?id=$id")['codigo'] === 200, "$titulo: dono deveria consultar");
        confere(foto() === $antes, "$titulo: banco alterado");
    }
    // A regra também está no SQL: protege se o status mudar entre a verificação e a escrita.
    require_once dirname(__DIR__) . '/src/validation.php';
    require_once dirname(__DIR__) . '/src/tickets.php';
    $id = id_de('Falha de conexão');
    $dono = (int) um('SELECT user_id FROM tickets WHERE id=?', [$id]);
    confere(atualizar_chamado_pendente($id, $dono, $campos) === false, 'UPDATE ignorou o status');
    confere(excluir_chamado_pendente($id, $dono) === false, 'DELETE ignorou o status');
});

teste('T12', 'Encerramento da sessão', function () use ($PORTA) {
    $c = new Cliente($PORTA);
    $token = $c->token();
    $anonimo = $c->sid;
    $c->req('POST', 'login.php', ['csrf_token' => $token, 'email' => 'carlos@exemplo.test', 'senha' => SENHAS['carlos']]);
    $logado = $c->sid;
    confere($logado !== '' && $logado !== $anonimo, 'ID da sessão não mudou no login');
    $velho = new Cliente($PORTA);
    $velho->sid = $anonimo;
    confere($velho->get('painel.php')['codigo'] === 302, 'ID anterior ao login ficou autenticado');
    confere($c->token('painel.php') !== $token, 'Token CSRF não foi trocado no login');
    $r = $c->post('logout.php');
    confere($r['codigo'] === 302 && $r['destino'] === 'login.php', 'Logout falhou');
    confere($c->get('painel.php')['codigo'] === 302, 'Continuou autenticado');
    $copia = new Cliente($PORTA);
    $copia->sid = $logado;                 // cookie copiado antes do logout
    confere($copia->get('painel.php')['codigo'] === 302, 'Cookie antigo ainda vale');
});

echo "\n== Testes adicionais ==\n";

teste('A01', 'Cadastro e validação no servidor (RF01, RS09)', function () use ($PORTA, $campos) {
    $base = ['nome' => 'Ana Teste', 'email' => 'ana@exemplo.test', 'senha' => 'Senha-Forte-1', 'confirmacao' => 'Senha-Forte-1'];
    foreach ([['nome' => ''], ['email' => 'invalido'], ['senha' => 'curta', 'confirmacao' => 'curta'],
              ['confirmacao' => 'diferente-123'], ['email' => 'CARLOS@exemplo.test'],
              ['senha' => str_repeat('a', 73), 'confirmacao' => str_repeat('a', 73)]] as $erro) {
        $r = (new Cliente($PORTA))->post('cadastro.php', $erro + $base);
        confere($r['codigo'] === 422, 'Cadastro inválido aceito: ' . json_encode($erro));
    }
    confere((int) um('SELECT COUNT(*) FROM users') === 3, 'Usuário inválido criado');
    $carlos = entrar('carlos');
    foreach ([['titulo' => ''], ['titulo' => str_repeat('a', 121)], ['descricao' => '    '], ['descricao' => str_repeat('a', 5001)],
              ['categoria' => 'financeiro'], ['prioridade' => 'urgente'], ['titulo' => "\xff\xfe abc"]] as $erro) {
        $r = $carlos->post('chamado_novo.php', $erro + $campos);
        confere($r['codigo'] === 422, 'Chamado inválido aceito: ' . substr(var_export($erro, true), 0, 60));
    }
    $r = $carlos->post('chamado_novo.php', ['titulo' => ['array']] + $campos);
    confere($r['codigo'] === 422, 'Array no lugar de texto deveria dar 422');
    confere((int) um('SELECT COUNT(*) FROM tickets') === 4, 'Chamado inválido criado');
});

teste('A02', 'CRUD do funcionário e fluxo de atendimento (RF03, RF04)', function () use ($campos) {
    $carlos = entrar('carlos');
    $admin = entrar('roberto');
    confere($carlos->post('chamado_novo.php', ['titulo' => 'Mouse quebrado'] + $campos)['codigo'] === 302, 'Não abriu');
    $id = id_de('Mouse quebrado');
    confere(str_contains($carlos->get("chamado_ver.php?id=$id")['corpo'], 'Mouse quebrado'), 'Não visualizou');
    $carlos->post("chamado_editar.php?id=$id", ['titulo' => 'Mouse sem fio quebrado'] + $campos);
    confere(um('SELECT titulo FROM tickets WHERE id=?', [$id]) === 'Mouse sem fio quebrado', 'Não editou');
    $atender = fn (string $s, string $resp = '') => $admin->post('chamado_atender.php', ['id' => $id, 'status' => $s, 'resposta' => $resp])['codigo'];
    confere($atender('resolvido') === 422, 'Pulou etapa');
    confere($atender('cancelado') === 422, 'Aceitou status inexistente');
    confere($atender('em_atendimento', 'Vamos trocar.') === 302, 'Não iniciou atendimento');
    confere($atender('pendente') === 422, 'Voltou etapa');
    confere($atender('resolvido', 'Mouse trocado.') === 302, 'Não resolveu');
    confere($atender('em_atendimento') === 422, 'Reabriu resolvido');
    confere(str_contains($carlos->get("chamado_ver.php?id=$id")['corpo'], 'Mouse trocado.'), 'Funcionário não vê a resposta');
    confere($admin->post('chamado_excluir.php', ['id' => $id])['codigo'] === 302 && id_de('Mouse sem fio quebrado') === 0, 'Admin não excluiu');
    $meu = id_de('Impressora indisponível');
    confere($carlos->post('chamado_excluir.php', ['id' => $meu])['codigo'] === 302 && id_de('Impressora indisponível') === 0, 'Dono não excluiu pendente');
});

teste('A03', 'Bloqueio temporário de login, inclusive variantes do e-mail', function () use ($PORTA) {
    limpar_limite();
    $tentar = fn (string $e, string $s) => (new Cliente($PORTA))->post('login.php', ['email' => $e, 'senha' => $s])['codigo'];
    for ($i = 1; $i <= 5; $i++) {
        confere($tentar('carlos@exemplo.test', 'errada-123') === 401, "Tentativa $i deveria dar 401");
    }
    confere($tentar('carlos@exemplo.test', SENHAS['carlos']) === 429, 'Não bloqueou');
    confere($tentar('  CARLOS@exemplo.test ', SENHAS['carlos']) === 429, 'Maiúsculas contornam o bloqueio');
    foreach (["cárlos@exemplo.test", "carlös@exemplo.test", "carlos\x01@exemplo.test"] as $variante) {
        confere($tentar($variante, SENHAS['carlos']) !== 302, 'Variante autenticou: ' . json_encode($variante));
    }
    confere($tentar('mariana@exemplo.test', SENHAS['mariana']) === 302, 'Outra conta não deveria ser bloqueada');
    for ($i = 0; $i < 10; $i++) {
        $tentar('carlos@exemplo.test', 'errada-123');
    }
    confere((int) um("SELECT COUNT(*) FROM audit_log WHERE acao='login_bloqueado'") === 1, 'Auditoria cresce com requisições bloqueadas');
    db()->exec('UPDATE login_attempts SET attempted_at = attempted_at - INTERVAL 16 MINUTE');
    confere($tentar('carlos@exemplo.test', SENHAS['carlos']) === 302, 'Bloqueio não expirou');
});

teste('A04', 'Expiração por inatividade e fixação de sessão', function () use ($PORTA) {
    $outro = subir_servidor($PORTA + 1, ['SESSAO_INATIVIDADE' => '2']);
    try {
        $c = new Cliente($PORTA + 1);
        $c->post('login.php', ['email' => 'carlos@exemplo.test', 'senha' => SENHAS['carlos']]);
        confere($c->get('painel.php')['codigo'] === 200, 'Login falhou');
        sleep(4);
        confere($c->get('painel.php')['codigo'] === 302, 'Sessão não expirou');
    } finally {
        proc_terminate($outro);
    }
    $c = new Cliente($PORTA);
    $c->sid = 'idescolhidopeloatacante123456';
    $c->get('login.php');
    confere($c->sid !== 'idescolhidopeloatacante123456', 'ID imposto pelo cliente foi aceito');
    $r = (new Cliente($PORTA))->get('login.php');
    confere((bool) preg_match('/Set-Cookie: chamados_sid=.*HttpOnly.*SameSite=Lax/i', $r['cab']), 'Cookie sem HttpOnly/SameSite');
});

teste('A05', 'Conta removida ou rebaixada perde o acesso na hora', function () {
    $admin = entrar('roberto');
    confere($admin->get('admin_painel.php')['codigo'] === 200, 'Admin sem acesso');
    db()->exec("UPDATE users SET perfil='funcionario' WHERE email='roberto@exemplo.test'");
    confere($admin->get('admin_painel.php')['codigo'] === 403, 'Perfil antigo continuou na sessão');
});

teste('A06', 'Auditoria, pesquisa, filtros e paginação', function () {
    $carlos = entrar('carlos');
    $uid = (int) um("SELECT id FROM users WHERE email='carlos@exemplo.test'");
    for ($i = 1; $i <= 12; $i++) {
        consulta("INSERT INTO tickets (user_id,titulo,descricao,categoria) VALUES (?,?,'descricao do lote','outros')", [$uid, sprintf('Lote %02d', $i)]);
    }
    $linhas = fn (string $u) => substr_count($carlos->get($u)['corpo'], 'class="celula-titulo"');
    confere($linhas('painel.php') === 10, 'Página 1 deveria ter 10');
    confere($linhas('painel.php?pagina=2') === 4, 'Página 2 deveria ter 4');
    confere($linhas('painel.php?q=Lote+07') === 1, 'Pesquisa falhou');
    confere($linhas('painel.php?status=em_atendimento') === 1, 'Filtro de status falhou');
    confere($linhas('painel.php?categoria=outros&pagina=2') === 2, 'Filtro com paginação falhou');
    $carlos->get('admin_painel.php');
    confere((int) um("SELECT COUNT(*) FROM audit_log WHERE acao='acesso_negado' AND user_id=?", [$uid]) === 1, 'Acesso negado não registrado');
});

teste('A07', 'Toda página privada chama a guarda de acesso', function () {
    $publicas = ['index.php', 'login.php', 'cadastro.php'];
    $rotas = require dirname(__DIR__) . '/src/rotas.php';
    foreach (glob(dirname(__DIR__) . '/public/*.php') as $arquivo) {
        $nome = basename($arquivo);
        if (!in_array($nome, $publicas, true)) {
            confere(isset($rotas[$nome]) && str_contains(file_get_contents($arquivo), 'exigir_acesso_pagina()'), "$nome sem guarda ou sem rota");
        }
    }
});

proc_terminate($servidor);

$checklist = array_filter($resultados, fn ($k) => $k[0] === 'T', ARRAY_FILTER_USE_KEY);
$aprovados = count(array_filter($checklist));
printf("\nChecklist: %d aprovados / %d reprovados / 0 não testados (12 testes).\n", $aprovados, count($checklist) - $aprovados);
$extras = array_diff_key($resultados, $checklist);
printf("Adicionais: %d aprovados / %d reprovados.\n", count(array_filter($extras)), count($extras) - count(array_filter($extras)));
exit(in_array(false, $resultados, true) ? 1 : 0);
