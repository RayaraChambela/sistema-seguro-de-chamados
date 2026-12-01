# Testes e validação

- **Ambiente:** aplicação local, Ubuntu 24.04, PHP 8.3.6, MySQL 8.0.46, servidor embutido do PHP.
- **Data:** 30/11/2026. **Quem executou:** a IA, no ambiente de desenvolvimento dela.
- **Como repetir:** `php tests/testes.php` (ver o README). Saída completa em
  [docs/evidencias/resultado-testes.txt](docs/evidencias/resultado-testes.txt).
- As tentativas de operação indevida usam um **token CSRF válido** da própria sessão, para que a
  recusa venha da regra de permissão e não da falta de token. O CSRF é testado à parte.
- Usuários: Carlos e Mariana (funcionários, com chamados distintos) e Roberto (administrador).

## Checklist de auditoria do enunciado

| # | Teste | O que foi feito | Resultado observado | Situação |
|---|---|---|---|---|
| 1 | Acesso sem autenticação | GET em 6 páginas e POST em 4 operações sem login | Redirecionamento ao login; nenhum dado; banco inalterado | [x] Aprovado |
| 2 | Credenciais inválidas | Senha errada, e-mail inexistente, campos vazios | 401 com a mesma mensagem; sem sessão autenticada | [x] Aprovado |
| 3 | Armazenamento de senhas | Leitura da tabela `users` | Somente hashes bcrypt que conferem com `password_verify` | [x] Aprovado |
| 4 | IDOR | Carlos tenta ver, editar e excluir chamado de Mariana; pesquisa e `user_id` na URL | 404 igual ao de ID inexistente; nada exposto ou alterado | [x] Aprovado |
| 5 | Escalonamento de privilégios | Cadastro e login enviando `perfil=admin`, `role`, `id` | Conta criada como `funcionario`; área admin 403 | [x] Aprovado |
| 6 | Acesso administrativo indevido | Carlos abre `admin_painel.php` e `auditoria.php` | 403; menu sem os itens | [x] Aprovado |
| 7 | Manipulação de status | POST de atendimento como Carlos; campos `status`, `resposta`, `user_id` na edição e abertura | 403 na rota; campos extras ignorados | [x] Aprovado |
| 8 | SQL Injection | Payloads em login, pesquisa, filtros, página, ID e título; curingas `%` e `_` | Tratados como dados; texto gravado literalmente; tabelas intactas | [x] Aprovado |
| 9 | XSS | HTML e JavaScript em nome, título, descrição e resposta | Saída escapada nas telas e na pesquisa; nada executado | [x] Aprovado |
| 10 | CSRF | Todas as operações sem token, com token falso e com token de outra sessão; GET em rotas de alteração | 403 (GET: 405); banco inalterado | [x] Aprovado |
| 11 | Restrição de edição | Donos tentam editar e excluir chamados em atendimento e resolvidos; funções de escrita chamadas direto | 403; `UPDATE` e `DELETE` não afetam linhas | [x] Aprovado |
| 12 | Encerramento da sessão | Logout e reuso do cookie copiado antes; ID anterior ao login | Redirecionamento ao login; IDs antigos sem acesso | [x] Aprovado |

**Total: 12 aprovados / 0 reprovados / 0 não testados (12 testes).**

## Testes adicionais automatizados

| ID | Cobertura | Situação |
|---|---|---|
| A01 | Validação no servidor: cadastro e chamado, inclusive UTF-8 inválido e arrays | Aprovado |
| A02 | CRUD completo e fluxo de status sem pular, voltar ou reabrir | Aprovado |
| A03 | Bloqueio de login, expiração do bloqueio e regressão de V1 e V2 | Aprovado |
| A04 | Expiração por inatividade, fixação de sessão, atributos do cookie | Aprovado |
| A05 | Rebaixamento de perfil vale na requisição seguinte | Aprovado |
| A06 | Paginação, pesquisa, filtros, registro de acesso negado | Aprovado |
| A07 | Toda página privada tem rota e chama a guarda (verificação do código-fonte) | Aprovado |

## Falhas encontradas durante a auditoria
A suíte final passa, mas a auditoria **encontrou falhas antes dela**: V1 (contorno do bloqueio
de login) e V2 (auditoria sem limite). As duas foram reproduzidas, corrigidas e retestadas;
detalhes em [SEGURANCA.md](SEGURANCA.md). A suíte foi escrita depois das correções.

## Os testes conseguem falhar?
Em uma cópia do projeto, uma proteção foi desligada de cada vez e a suíte foi executada:

| Sabotagem | Testes que falharam |
|---|---|
| `pode_ver` sempre verdadeiro | T04 |
| Verificação de CSRF removida | T10 |
| `e()` sem escape | T09 |
| Guarda sem conferir o perfil | T05, T06, T07, A05, A06 |
| `UPDATE` sem o status no `WHERE` | T11 |
| Perfil lido da requisição | T05 |
| Sem regenerar a sessão no login | T12 |
| Correção de V1 revertida | A03 |

## Verificações feitas à parte (fora da suíte)

| Verificação | Resultado |
|---|---|
| Chromium: login, painéis, 403, 404 e atendimento | Funcionaram; sem erros de console nas telas de uso normal |
| Chromium em 390 px: menu recolhido e botão de abrir | Funcionaram; página sem rolagem horizontal (a tabela rola dentro do quadro) |
| Confirmação de exclusão | Cancelar manteve o chamado; confirmar excluiu |
| XSS no Chromium **com a CSP desativada** | Nenhum alerta. Controle: com o escape removido, o mesmo roteiro disparou 8 alertas |
| 30 tentativas de login simultâneas (10 processos) | 5 × 401 e 25 × 429 |
| Entradas malformadas: UTF-8 inválido, arrays, byte nulo, IDs estranhos | 401, 403, 404 ou 200 conforme o caso; nenhum erro 500 |
| Apache com a pasta inteira no diretório web | `config/`, `database/`, `src/`, `.git/` com 403; login funcionou |
| Instalação a partir de um clone, com o usuário de privilégio mínimo | Seed e login funcionaram; `DELETE` na auditoria negado pelo MySQL |

## Evidências
| | |
|---|---|
| [Login](docs/evidencias/01-login.png) | [Painel do funcionário](docs/evidencias/02-painel-funcionario.png) |
| [Acesso administrativo negado](docs/evidencias/03-acesso-negado.png) | [IDOR negado](docs/evidencias/04-idor-negado.png) |
| [Painel do administrador](docs/evidencias/05-painel-admin.png) | [Atendimento](docs/evidencias/06-atendimento.png) |
| [Menu no celular](docs/evidencias/07-celular-menu.png) | [XSS exibido como texto](docs/evidencias/08-xss-exibido-como-texto.png) |

## Execução no navegador, no computador do aluno (Windows)
- **Data:** 30/11/2026. **Quem executou:** a IA, pelo navegador do app Claude, em `localhost:8000`.
- **Ambiente:** Windows, PHP 8.1 ou superior (versão exata não registrada), servidor embutido do
  PHP e MariaDB do XAMPP na porta 3307 (o log do XAMPP indica a versão 10.4.32).
- As operações indevidas foram enviadas por JavaScript na própria página, com a sessão do usuário.

| # | Teste | Resultado observado | Situação |
|---|---|---|---|
| 1 | Acesso sem autenticação | 6 páginas privadas levaram ao login (somente GET) | [x] Aprovado |
| 2 | Credenciais inválidas | Senha errada: 401, mensagem genérica, sem sessão | [x] Aprovado |
| 3 | Armazenamento de senhas | A tabela não foi inspecionada neste computador | [ ] Não testado |
| 4 | IDOR | Carlos no chamado 4 (Mariana): ver, editar e excluir com 404 | [x] Aprovado |
| 5 | Escalonamento de privilégios | Cadastro com `perfil=admin` injetado criou funcionário; admin 403 | [x] Aprovado |
| 6 | Acesso administrativo indevido | `admin_painel.php` e `auditoria.php`: 403 | [x] Aprovado |
| 7 | Manipulação de status | Atendimento enviado por Carlos: 403 | [x] Aprovado |
| 8 | SQL Injection | Login injetado: 401; busca e ID injetados não expuseram dados | [x] Aprovado |
| 9 | XSS | Título e descrição exibidos como texto; nada executado (com a CSP ativa) | [x] Aprovado |
| 10 | CSRF | Edição, exclusão e logout sem token ou com token falso: 403; exclusão por GET: 405 | [x] Aprovado |
| 11 | Restrição de edição | Chamado em atendimento: editar e excluir com 403 | [x] Aprovado |
| 12 | Encerramento da sessão | Após o logout, páginas privadas levaram ao login (reuso de cookie antigo não testado aqui) | [x] Aprovado |

**Total nesta execução: 11 aprovados / 0 reprovados / 1 não testado (12 testes).**

Também verificado: painéis dos dois perfis; fluxo até "Resolvido" (pular e voltar etapa: 422);
resposta registrada; exclusão pelo administrador; tela de auditoria. Os erros no console eram
as respostas 401, 403, 404, 405 e 422 provocadas pelos testes.

Dados deixados no banco: a conta de teste `intruso@exemplo.test` e os registros de auditoria.
O chamado de teste de XSS foi excluído. A suíte `tests/testes.php` **não** foi executada neste
computador.

## Instalador local
`database/instalar_local.php` foi testado em Linux: senha errada não cria `config.php`;
instalação limpa e login funcionaram; um banco já existente não foi alterado. Foi acrescentado
depois da execução registrada em `docs/evidencias`; a suíte foi repetida e continuou passando.

## Não testado
Suíte automatizada no Windows e com MariaDB; HTTPS (inclusive o atributo `Secure`); aparelho celular real;
Firefox, Safari e Edge; medição de tempo de resposta do login; carga; auditoria independente.

## Roteiro para repetir manualmente (recomendado antes da apresentação)
1. Sem login, acesse `/admin_painel.php`: deve voltar ao login.
2. Entre como Mariana, abra um chamado e anote o `id` da URL em **Ver**.
3. Saia, entre como Carlos e acesse `/chamado_ver.php?id=ID_ANOTADO`: **404**.
4. Ainda como Carlos, acesse `/admin_painel.php`: **403**.
5. Em **Abrir chamado**, use `<script>alert(1)</script>` na descrição: aparece como texto.
6. No inspetor do navegador, apague o campo `csrf_token` e envie o formulário: **403**.
7. No cadastro, acrescente pelo inspetor `<input name="perfil" value="admin">`: a conta nasce
   como funcionário.
8. Clique em **Sair** e use o botão voltar e depois atualize: deve pedir login.
