# Planejamento: Sistema seguro de chamados

## 1. Problema e objetivo
Os funcionários pedem suporte por mensagens, o que dificulta o acompanhamento. O MVP centraliza
os chamados e garante que cada pessoa acesse somente o que o seu perfil permite, mesmo
manipulando a interface, a URL ou a requisição.

## 2. Histórias de usuário

| ID | Como | Quero | Para |
|----|------|-------|------|
| H1 | visitante | me cadastrar com nome, e-mail e senha | ter acesso como funcionário |
| H2 | usuário | entrar e sair com segurança | proteger a minha conta |
| H3 | funcionário | abrir um chamado | pedir suporte |
| H4 | funcionário | ver somente os meus chamados e o status deles | acompanhar o atendimento |
| H5 | funcionário | editar e excluir chamados pendentes | corrigir ou cancelar um pedido |
| H6 | administrador | ver todos os chamados e seus autores | organizar a fila |
| H7 | administrador | mudar o status e registrar uma resposta | conduzir o atendimento |
| H8 | administrador | excluir qualquer chamado | remover duplicados ou indevidos |

## 3. Escopo (MoSCoW)

- **Must:** RF01 a RF05 e RS01 a RS10.
- **Should:** testes automatizados de autenticação e autorização; bloqueio temporário de login;
  expiração por inatividade.
- **Could:** registro de auditoria, pesquisa, filtros e paginação.
- **Won't (fora deste MVP):** recuperação de senha, envio de e-mail, anexos, gestão de usuários
  pela interface, 2FA e implantação em produção.

## 4. Backlog técnico priorizado

| Ordem | Item | Depende de | Critério de aceitação |
|---|---|---|---|
| B1 | Modelagem, schema e seed | nenhum | Tabelas com PK, FK e restrições; seed com 1 admin, 2 funcionários e chamados, sem senha no repositório |
| B2 | Base: configuração, PDO, sessão, CSRF, escape | B1 | Todo POST sem token válido é rejeitado em um ponto central |
| B3 | Cadastro (RF01) | B2 | E-mail único; senha confirmada; perfil sempre `funcionario` |
| B4 | Login e logout (RF02) | B3 | ID da sessão muda no login; cookie antigo não vale após o logout |
| B5 | Guarda de rotas e menu por perfil | B4 | Sem login: redireciona. Perfil errado: 403 |
| B6 | CRUD de chamados (RF03, RF04) | B5 | Dono e status verificados no servidor, inclusive no SQL de escrita |
| B7 | Atendimento pelo administrador | B6 | Somente o admin muda status, na ordem definida |
| B8 | Painel com indicadores (RF05) | B6 | Contagens vindas do banco e filtradas pelo perfil |
| B9 | Extras: tentativas de login, inatividade, auditoria, busca, paginação | B4, B8 | Cada extra coberto por teste |
| B10 | Auditoria de segurança e testes | B1 a B9 | 12 testes do enunciado executados e registrados |
| B11 | Documentação e entrega | B10 | Documentos descrevem apenas o que foi implementado e testado |

## 5. Arquitetura

PHP 8.1+ sem framework, MySQL 8 e Bootstrap 5 (arquivos locais). Páginas renderizadas no
servidor.

```
public/     único diretório exposto pelo servidor web (páginas e arquivos estáticos)
src/        sessão, CSRF, autenticação, autorização, validação e acesso a dados
src/views/  layout e trechos de HTML compartilhados
config/     configuração local (fora do Git)
database/   schema.sql, usuário do banco e seed.php
tests/      testes de segurança automatizados
```

Fluxo de uma requisição:

`página` → `src/bootstrap.php` (cabeçalhos, sessão, CSRF em todo POST) → guarda da rota
(login e perfil) → regra sobre o registro (dono e status) → consulta preparada → HTML escapado.

## 6. Decisões técnicas e justificativas

| Decisão | Justificativa | Alternativa descartada |
|---|---|---|
| PHP puro, arquivos separados por responsabilidade | Cabe no tempo e cada linha pode ser explicada | Framework: esconderia os mecanismos avaliados |
| `public/` como raiz web | Código, configuração e SQL não ficam acessíveis por URL | Tudo na raiz |
| Rotas e menu lidos de `src/rotas.php` | Uma fonte única; rota não cadastrada é negada | Repetir `if` de perfil em cada página e no menu |
| Regras de permissão em `src/authz.php` | Um lugar para revisar e explicar | Regras espalhadas |
| Somente o ID do usuário na sessão | O perfil é relido do banco a cada requisição | Confiar em perfil guardado na sessão ou em cookie |
| Chamado alheio responde 404 | Não confirma que o ID existe | 403, que revela a existência |
| Fluxo só avança, uma etapa por vez | Segue `Pendente → Em atendimento → Resolvido` | Permitir pular ou voltar etapas |
| Admin não abre nem edita o texto de chamados | O enunciado não dá essas ações ao administrador | Admin com todas as ações |
| Exclusão física do chamado | O enunciado pede excluir; a auditoria registra quem excluiu | Exclusão lógica: mais complexa para o MVP |
| Bootstrap copiado para o projeto | Funciona sem internet e permite CSP `'self'` | CDN |

## 7. Definição de pronto
Funcionalidade pronta = implementada, com permissão verificada no servidor, entrada validada,
saída escapada e testada por requisição direta (não apenas pela interface).

## 8. Modelagem do banco

```
users (1) ──< (N) tickets
users (1) ──< (N) audit_log
login_attempts (independente)
```

| Campo | Tipo e restrição | Justificativa |
|---|---|---|
| `users.id`, `tickets.id` | `INT UNSIGNED AUTO_INCREMENT`, PK | Chave simples e suficiente. A segurança não depende de o ID ser secreto |
| `users.nome` | `VARCHAR(100) NOT NULL`, `CHECK` não vazio | Limite igual ao da validação |
| `users.email` | `VARCHAR(190) NOT NULL`, `UNIQUE` | Unicidade garantida pelo banco, mesmo com cadastros simultâneos |
| `users.password_hash` | `VARCHAR(255) NOT NULL` | Comporta algoritmos futuros de `password_hash` |
| `users.perfil` | `ENUM`, padrão `funcionario` | Só dois valores válidos; o padrão é o de menor privilégio |
| `tickets.user_id` | FK `NOT NULL`, `ON DELETE RESTRICT` | Não há chamado sem autor, e apagar usuário não apaga histórico em silêncio |
| `tickets.titulo` | `VARCHAR(120) NOT NULL` | Cabe em uma linha da listagem |
| `tickets.descricao` | `TEXT NOT NULL` | Texto longo, limitado a 5000 caracteres na aplicação |
| `categoria`, `prioridade`, `status` | `ENUM NOT NULL` | Domínios fechados definidos no RF03 e no RF04 |
| `status`, `prioridade` | padrão `pendente` e `media` | RF04 exige criação como pendente |
| `tickets.resposta` | `TEXT NULL` | `NULL` significa ainda sem resposta |
| `created_at`, `updated_at` | `DATETIME`, preenchidos pelo banco | O cliente não informa datas |
| índices `(user_id, status)` e `(status)` | `KEY` | Listagem por dono e indicadores |

O modelo mínimo do enunciado (`users` e `tickets`) foi mantido. `login_attempts` e `audit_log`
servem apenas aos extras. `login_attempts` guarda o hash SHA-256 do e-mail; isso evita texto
legível na tabela, mas não é anonimização.

## 9. Planejado e realizado
Todos os itens Must, Should e Could foram implementados. O cronograma de 120 minutos do
enunciado é uma referência: o desenvolvimento foi feito por IA em uma sessão contínua, e os
horários reais estão no `git log`.
