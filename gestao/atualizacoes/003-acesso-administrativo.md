# Atualização 03 — Acesso administrativo

Status: Concluída após aceite do usuário em 2026-11-29
Data do trabalho: 2026-11-29
Commits da implementação: `9658df3`, `4e283b1`, `e5ce994`

## Objetivo

Permitir acesso administrativo inicial com a conta owner configurada pelo usuário, protegendo dados por organização.

## O que foi implementado

- Login administrativo em `/admin/login`, com sessão Laravel, proteção CSRF, limitação de tentativas e saída que invalida a sessão.
- Resolução da organização antes da autenticação em cada requisição, com isolamento de usuários de organizações diferentes.
- Painel inicial com contagens e eventos da organização autenticada.
- Policy compartilhada para os modelos da organização, permitindo acesso aos papéis `owner` e `admin` apenas dentro da organização ativa.
- Seeder que atualiza a conta owner por papel e lê e-mail e hash da senha de `.env`. A credencial fornecida pelo usuário foi configurada somente no `.env` local, ignorado pelo Git.
- Comando `admin:hash-password` para gerar novos hashes com entrada oculta.

## Arquivos principais

`app/Http/Controllers/Auth/`, `app/Http/Controllers/Admin/`, `app/Http/Middleware/`, `app/Http/Requests/`, `app/Policies/`, `app/Console/Commands/`, `resources/views/admin/`, `routes/web.php`, `database/seeders/DatabaseSeeder.php`, `config/seeding.php` e `tests/Feature/AdminAuthenticationTest.php`.

## Verificações realizadas

- `php artisan test`: 12 testes e 59 verificações passaram.
- `vendor/bin/pint --test` passou nos arquivos de código.
- Login real por HTTP no Docker redirecionou para o painel; o painel respondeu HTTP 200.
- Docker Compose com aplicação e PostgreSQL saudáveis. Seeder repetido manteve 3 usuários, sendo 1 owner.
- `.env` continua ignorado pelo Git.

## Limites e trabalho posterior

O painel mostra um resumo e consultas iniciais. Gestão completa de eventos, inscrições, pagamentos e administradores está nas próximas etapas do plano.

## Próxima atualização

Atualização 04 — Evento público.

## Correção visual após revisão

O usuário pediu que a interface seguisse o HTML de demonstração. A página inicial, o login administrativo e o painel foram adaptados às classes e ao CSS do protótipo, mantendo autenticação e dados reais do Laravel. A listagem pública usa eventos publicados da organização ativa, com busca, filtro por categoria e detalhes em modal. Foi acrescentada a categoria aos eventos para reproduzir os cards do protótipo. O botão de inscrição permanece indisponível até a atualização 05; a landing individual `/e/{slug}` segue pendente na atualização 04.

Verificações: 13 testes e 63 asserções passaram; build Vite e imagem Docker concluídos; migração e seeder aplicados no PostgreSQL do Compose; páginas inicial e de login retornaram HTTP 200 e foram conferidas visualmente em desktop e celular.

## Correção após teste do painel

O usuário observou que os totais do painel eram fictícios e que a navegação não abria outras telas. O seeder realmente havia criado um evento e 25 inscrições de demonstração. Esses registros receberam marcação explícita, e o painel agora informa quantos dados de exemplo estão incluídos nos totais. Os indicadores, o menu e os eventos levam a listas e detalhes reais do banco, protegidos por autenticação, Policies e escopo da organização. As listas de inscrições aceitam filtros de evento e situação do pagamento.

Esta entrega adiciona consulta administrativa para facilitar a revisão; criação, edição, pagamento e demais ações operacionais continuam nas atualizações 06 e 07.

Verificações: 14 testes e 81 asserções passaram, incluindo navegação e isolamento entre organizações; migração de marcação aplicada no PostgreSQL; conferidos 1 evento e 25 inscrições de demonstração.

## Aceite e encerramento

O usuário confirmou a conclusão em 2026-11-29 após testar o painel corrigido. A atualização 03 foi riscada no plano; a próxima é a atualização 04 — evento público.
