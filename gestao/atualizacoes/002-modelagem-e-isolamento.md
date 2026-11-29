# Atualização 02 — Modelagem e isolamento por organização

Status: Implementada, aguardando confirmação do usuário
Data do trabalho: 2026-11-29
Commit da implementação: `a42c367`

## Objetivo

Criar o esquema de dados do SaaS e os dados fictícios do primeiro cliente, com isolamento entre organizações.

## O que foi implementado

- Migrations para organizações, administradores, eventos, janelas de pagamento, inscrições, fotos, pagamentos, isenções, tamanhos e pedidos de camiseta, patrocinadores e auditoria.
- Models, relacionamentos, casts, enums e soft deletes para os registros sensíveis.
- `TenantContext`, escopo global e trait `BelongsToOrganization`: sem contexto ativo, consultas aos modelos da organização não retornam dados; gravações fora do contexto são rejeitadas.
- Chaves estrangeiras compostas nos vínculos obrigatórios para impedir associação entre organizações diferentes.
- Factories para os modelos principais e seeder repetível com o Grupo de Oração Bom Pastor – RCC, três administradores, o Retiro de Carnaval 2027, 25 inscrições fictícias e dados associados. Fotos de exemplo usam um SVG genérico no disco privado.
- Campos de alergia e restrição alimentar com cast `encrypted`; idade calculada a partir da data de nascimento.

## Arquivos principais

`app/Models/`, `app/Enums/`, `app/Support/TenantContext.php`, `database/migrations/`, `database/factories/`, `database/seeders/`, `tests/Feature/TenantDataTest.php`.

## Verificações realizadas

- `php artisan migrate:fresh --seed` passou em SQLite.
- `php artisan test` passou com 7 testes e 24 verificações, incluindo isolamento, vínculo entre organizações, criptografia e repetição dos seeders.
- `docker compose exec app php artisan migrate:fresh --seed` passou em PostgreSQL.
- Contagens no PostgreSQL: 1 organização, 3 usuários, 1 evento, 25 inscrições, 34 pagamentos, 9 pedidos de camiseta e 2 patrocinadores.

## Pendências desta etapa

Revisão e confirmação do usuário. Os fluxos de login, inscrição, pagamentos e auditoria operacional dependem das etapas seguintes do plano.

## Próxima atualização

Atualização 03 — Acesso administrativo.
