# Segurança

Princípio: a interface apenas orienta o usuário. Toda permissão é conferida no servidor.

## Requisitos obrigatórios

| ID | Medida implementada | Onde | Justificativa | Testes |
|---|---|---|---|---|
| RS01 | `password_hash(PASSWORD_DEFAULT)` (bcrypt, com salt) e `password_verify`; 8 caracteres no mínimo e 72 bytes no máximo | `src/auth.php`, `database/seed.php` | Hash lento e irreversível; o bcrypt ignora o que passa de 72 bytes | T03, A01 |
| RS02 | `exigir_acesso_pagina()` no topo de cada página privada; usuário relido do banco a cada requisição | `src/authz.php`, `src/auth.php` | Sem sessão válida, redireciona antes de qualquer conteúdo | T01, A05, A07 |
| RS03 | Perfis por rota em uma fonte única, usada pela guarda e pelo menu | `src/rotas.php`, `src/authz.php` | Perfil errado recebe 403; página sem rota é negada pela guarda | T06, T07 |
| RS04 | PDO com `ATTR_EMULATE_PREPARES=false` e parâmetros ligados; filtros por lista de valores permitidos; curingas do `LIKE` escapados | `src/db.php`, `src/tickets.php` | Dados nunca viram parte do comando SQL | T08 |
| RS05 | `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8) na saída dinâmica; CSP `default-src 'self'` sem script inline | `src/helpers.php`, `src/bootstrap.php` | O escape é a proteção principal; a CSP é uma segunda camada | T09 e teste no navegador com CSP desativada |
| RS06 | `exigir_chamado_visivel()` confere o dono; `user_id` e `status` no `WHERE` de `UPDATE` e `DELETE`; listagens filtradas no SQL | `src/authz.php`, `src/tickets.php` | Chamado alheio e inexistente respondem 404 | T04, T11 |
| RS07 | Token de 256 bits por sessão, `hash_equals`, exigido em **todo** POST em um ponto central; alterações só por POST; cookie `SameSite=Lax` | `src/csrf.php`, `src/bootstrap.php` | Formulário novo já nasce protegido | T10 |
| RS08 | `session_regenerate_id(true)` no login; logout apaga a sessão no servidor e expira o cookie; modo estrito; `HttpOnly`; só cookies; `Secure` sob HTTPS | `src/session.php`, `src/auth.php` | Contra fixação e reuso de sessão | T12, A04 |
| RS09 | Validação de tipo, codificação UTF-8, tamanho e valores permitidos no servidor; restrições também no banco | `src/validation.php`, `database/schema.sql` | O HTML pode ser contornado | A01 |
| RS10 | O cadastro lê só nome, e-mail, senha e confirmação; `'funcionario'` é literal no SQL; não existe tela que altere perfil; administrador criado só pelo seed | `src/auth.php`, `public/cadastro.php` | Impede atribuição em massa | T05, T07 |

## Medidas adicionais
- **Tentativas de login:** em 15 minutos, 5 por e-mail e IP e 30 por IP. A tentativa é
  registrada **antes** da verificação da senha. Em um teste à parte com 30 requisições
  simultâneas (10 processos), 5 chegaram à verificação e 25 receberam 429.
- **Sessão:** expira após 15 minutos sem atividade e em no máximo 8 horas.
- **Auditoria:** login, logout, falhas, ações em chamados e acessos negados por perfil ou dono.
  O usuário do banco usado pela aplicação não pode alterar nem apagar esses registros.
- **Privilégio mínimo no banco:** a aplicação não cria nem altera tabelas, não atualiza usuários
  e portanto não consegue mudar perfis (com o usuário de `criar_usuario_app.example.sql`).
- **Cabeçalhos:** CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy` e `Cache-Control: no-store`.
- **Erros:** detalhes vão para o log, não para a tela.
- **Segredos:** nenhuma senha real no repositório. As senhas que aparecem em `tests/testes.php`
  são fictícias e valem só para o banco `_test`. Não as use no seed do banco de uso normal.
- **Exposição de arquivos:** raiz web em `public/`; `.htaccess` testado em Apache.

## Vulnerabilidades identificadas na auditoria e corrigidas
A auditoria foi feita pela mesma IA que escreveu o código, com revisão e requisições contra a
aplicação local. Não é uma auditoria independente.

### V1. Contorno do bloqueio de login (gravidade média). Corrigida
- **Arquivos:** `src/auth.php` (interação com `src/throttle.php` e a collation do banco).
- **Causa:** a collation `utf8mb4_unicode_ci` ignora acentos e certos caracteres de controle.
  `cárlos@exemplo.test` encontrava a conta `carlos@exemplo.test`, mas o limitador, que usa o
  hash do texto digitado, tratava cada variante como uma conta nova.
- **Reprodução antes da correção:** após 5 erros, a conta respondia 429; com a senha correta,
  `cárlos@…`, `carlös@…` e `carlos\x01@…` respondiam **302 (autenticado)**.
- **Impacto:** o limite efetivo por conta subia de 5 para o teto por IP (30 a cada 15 minutos).
  Não permitia entrar sem a senha.
- **Correção:** o login exige e-mail válido e idêntico ao cadastrado.
- **Verificação:** as variantes passaram a responder 401. Regressão no teste A03.

### V2. Crescimento ilimitado da auditoria (gravidade baixa). Corrigida
- **Arquivos:** `public/login.php`, `src/audit.php`.
- **Causa:** cada requisição bloqueada gravava uma linha, mesmo vinda de um anônimo.
- **Reprodução:** 40 requisições bloqueadas criaram 40 linhas.
- **Correção:** no máximo um `login_bloqueado` por IP a cada 15 minutos. Verificado no A03.
  Requisições simultâneas ainda podem gravar algumas linhas repetidas.

### Reforço de implantação
Foi incluído um `.htaccess` na raiz para o caso de a pasta inteira ir para o `htdocs`. Em Apache
com `AllowOverride`, `config/`, `database/`, `src/` e `.git/` responderam 403.

## Limitações conhecidas (identificadas e não corrigidas)

| Limitação | Risco | Evolução sugerida |
|---|---|---|
| Sem HTTPS no ambiente local | Senha e cookie trafegam sem cifra fora de `localhost` | HTTPS e HSTS na implantação |
| O cadastro informa que o e-mail já existe | Permite descobrir contas; decorre da mensagem de e-mail único | Confirmação por e-mail com resposta neutra |
| Cadastro sem limite de frequência nem confirmação | Criação de contas em massa | Limite por IP, domínio corporativo ou aprovação |
| Força bruta distribuída entre muitos IPs | O limite por conta é por IP | Atraso progressivo por conta, 2FA |
| Muitos usuários atrás do mesmo IP ou proxy | Podem atingir o teto juntos; alguém no mesmo IP pode bloquear outra conta | Configurar proxy confiável e ajustar limites |
| Registros antigos de `login_attempts` não são limpos | A tabela acumula linhas | Rotina agendada |
| Usuário autenticado pode gerar muitos `acesso_negado` | Crescimento da auditoria | Limite de frequência e retenção |
| Dois admins respondendo sem mudar o status | A segunda resposta sobrescreve a primeira | Coluna de versão (bloqueio otimista) |
| Dono edita enquanto o admin lê um chamado pendente | O admin pode responder a um texto antigo | Mesma coluna de versão |
| A guarda precisa ser chamada em cada página | Uma página nova sem a chamada ficaria aberta | Mantido o teste A07; evolução: controlador único |
| Política de senha apenas por tamanho | Aceita senhas comuns | Consultar lista de senhas vazadas |
| Sem 2FA e sem recuperação de senha | Fora do escopo do MVP | Próxima versão |
| Diferença de tempo no login não foi medida | O custo foi igualado por construção, sem comprovação | Medição estatística |
