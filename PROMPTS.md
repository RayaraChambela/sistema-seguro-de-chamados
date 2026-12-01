# Uso de IA e prompts

## Ferramenta
Claude (Anthropic), em um ambiente com acesso a terminal, MySQL e navegador de testes.

## Prompt efetivamente utilizado
Enviado junto com o PDF do enunciado:

> preciso que vc desenvolva todo o projeto

Este foi o único prompt do aluno até a primeira entrega. O enunciado recomenda desenvolvimento
incremental, em vez de um único pedido. Aqui o pedido foi único, e a IA dividiu o trabalho em
etapas por conta própria, com um commit ao fim de cada uma.

A IA usou o enunciado como especificação e uma instrução reutilizável (skill) sobre menu por
perfil em PHP, da qual vieram as ideias de fonte única para menu e guarda, 403 por padrão e
testes por requisição real. Os **prompts de referência do enunciado não foram digitados**;
serviram apenas de guia para a ordem das etapas.

## Etapas executadas pela IA

| Etapa | Resultado | Como foi validado |
|---|---|---|
| Planejamento | Backlog, arquitetura e decisões | Comparação com os requisitos |
| Modelagem | Schema, usuário restrito e seed | Execução no MySQL 8; schema rodado duas vezes |
| Autenticação | Cadastro, login, sessão, CSRF e guarda | Requisições com `curl` |
| Chamados | CRUD, painéis e permissões | Requisições com `curl` e depois pela suíte |
| Extras | Bloqueio, auditoria, filtros e paginação | Sondas e suíte |
| Auditoria | Achados V1 e V2 | Reprodução antes e reteste depois |
| Testes | Suíte, sabotagens e navegador | Ver TESTES.md |

## O que foi revisto durante o desenvolvimento
- **Login e limitador:** a primeira versão permitia contornar o bloqueio com variantes do
  e-mail (V1).
- **Auditoria:** a primeira versão registrava todas as requisições bloqueadas (V2).
- **Bootstrap:** o CDN não estava acessível no ambiente; os arquivos passaram a ser locais, o
  que também permitiu uma CSP mais restrita.
- **Filtros:** os textos apareciam cortados nas capturas de tela e foram encurtados.

## Prompts posteriores e revisões do aluno
Pedido após a primeira entrega:

> pode abrir no vscode para eu ver funcionando

Resultado: o acesso à pasta no computador do aluno não foi autorizado pelo controle de
permissões. A IA acrescentou `iniciar.bat`, `database/instalar_local.php` e uma tarefa do VS Code.

_Preencher com os pedidos feitos depois desta entrega e com o que você mesmo revisou, testou ou
decidiu mudar._
