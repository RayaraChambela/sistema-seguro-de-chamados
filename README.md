# Sistema seguro de chamados

MVP de chamados de suporte técnico com dois perfis (funcionário e administrador).
PHP, MySQL, PDO e Bootstrap 5, sem framework. Atividade final de Desenvolvimento Full Stack.

![Painel do administrador](docs/evidencias/05-painel-admin.png)

## Requisitos
- PHP 8.1 ou superior com `pdo_mysql` e `mbstring` (os testes também usam `curl`)
- MySQL 8.0.16 ou superior (necessário para as restrições `CHECK`)

Testado em Ubuntu 24.04 com **PHP 8.3.6 e MySQL 8.0.46**. Windows, XAMPP e MariaDB não foram
testados.

## Início rápido no Windows (VS Code)
> O `iniciar.bat` e a tarefa do VS Code **ainda não foram testados no Windows**. O instalador
> em PHP que eles chamam foi testado em Linux com MySQL 8.0.

1. Deixe o MySQL ligado.
2. No VS Code, use **Arquivo > Abrir Pasta** e escolha a pasta do projeto.
3. Use **Terminal > Executar Tarefa > Iniciar sistema de chamados**, ou digite `.\iniciar.bat`
   no terminal.
4. Na primeira vez, informe o usuário administrador do MySQL. Anote as senhas de demonstração.
5. Acesse <http://localhost:8000>.

## Instalação manual
Execute os comandos na pasta do projeto. A forma `-e "source ..."` evita o `<`, que o
PowerShell não aceita.

**1. Banco e tabelas**
```bash
mysql -u root -p -e "CREATE DATABASE chamados CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p chamados -e "source database/schema.sql"
```

**2. Usuário do banco com privilégio mínimo**
Copie `database/criar_usuario_app.example.sql` para `database/criar_usuario_app.sql`, troque
`TROQUE_ESTA_SENHA` e execute:
```bash
mysql -u root -p -e "source database/criar_usuario_app.sql"
```

**3. Configuração**
Copie `config/config.example.php` para `config/config.php` e coloque a senha do passo 2 no
segundo argumento de `$env('DB_PASS', '')`. Os dois arquivos criados nos passos 2 e 3 são
ignorados pelo Git.

**4. Dados iniciais** (1 administrador, 2 funcionários e 4 chamados fictícios)
```bash
php database/seed.php
```
O script gera senhas aleatórias e as mostra **uma única vez**: anote. Se preferir escolher,
defina antes `SEED_ADMIN_PASS`, `SEED_CARLOS_PASS` e `SEED_MARIANA_PASS` (8 a 72 bytes).
O script não altera um banco que já tem usuários. Para **apagar tudo** e recriar, use
`--reset` com um usuário que tenha permissão de exclusão (variáveis `DB_USER` e `DB_PASS`).

| Perfil | E-mail |
|---|---|
| Administrador (Roberto) | roberto@exemplo.test |
| Funcionário (Carlos) | carlos@exemplo.test |
| Funcionária (Mariana) | mariana@exemplo.test |

## Execução
```bash
php -S localhost:8000 -t public
```
Acesse <http://localhost:8000>. O servidor embutido do PHP serve apenas para desenvolvimento.

**Apache/XAMPP:** aponte o `DocumentRoot` para `public/`. Se copiar a pasta inteira para o
`htdocs`, acesse `.../chamados/public/`. Os arquivos `.htaccess` bloqueiam o restante, desde
que `AllowOverride` esteja habilitado. Confirme que `.../chamados/config/config.php` responde
403. Em qualquer ambiente real, use HTTPS.

## Testes automatizados
Usam um banco separado, cujo nome precisa terminar em `_test`. **Os dados dele são apagados.**
```bash
mysql -u root -p -e "CREATE DATABASE chamados_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
TEST_DB_USER=root TEST_DB_PASS='sua_senha' php tests/testes.php
```
No PowerShell:
```powershell
$env:TEST_DB_USER="root"; $env:TEST_DB_PASS="sua_senha"; php tests/testes.php
```
Os testes sobem servidores próprios nas portas 8099 e 8100 (mude com `TEST_PORT`).

## Funcionalidades
- **Funcionário:** cadastro, login, abertura e acompanhamento dos próprios chamados, edição e
  exclusão enquanto pendentes.
- **Administrador:** todos os chamados com autor, mudança de status, resposta e exclusão.
- **Extras:** bloqueio temporário de login, expiração por inatividade (15 min), auditoria,
  pesquisa, filtros, paginação e testes automatizados.

## Estrutura
```
public/     páginas e arquivos estáticos (único diretório exposto)
src/        regras: authz.php (permissões), rotas.php, session.php, csrf.php, auth.php,
            throttle.php, validation.php, tickets.php, audit.php, views/
config/     configuração local
database/   schema.sql, usuário do banco e seed.php
tests/      testes.php
docs/       evidências (capturas de tela e saída dos testes)
```

## Documentação
[PLANEJAMENTO.md](PLANEJAMENTO.md) · [SEGURANCA.md](SEGURANCA.md) · [TESTES.md](TESTES.md) ·
[PROMPTS.md](PROMPTS.md)

Bootstrap 5.3.3 incluído em `public/assets` (licença MIT em `BOOTSTRAP-LICENSE.txt`).
