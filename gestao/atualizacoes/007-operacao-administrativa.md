# Atualização 07 — Operação administrativa

Status: Gestão de administradores concluída após aceite do usuário; atualização 07 em andamento
Data do trabalho: 2026-11-30

## Objetivo

Entregar as ações operacionais do painel previstas em `CONSTRUCAO.md`. O primeiro recorte desta etapa atende ao pedido do usuário para que cada membro da equipe tenha acesso próprio.

## Gestão de administradores

- A seção **Equipe** lista as contas da organização atual e permite criar administradores, editar nome, e-mail e senha, desativar e reativar acessos.
- Qualquer administrador autenticado da organização pode criar e gerenciar outras contas `admin`. Novas contas sempre recebem o papel `admin`, mesmo se a requisição tentar enviar outro papel. A conta `owner` só pode ser editada pelo próprio titular e não pode ser desativada; ninguém pode desativar a própria conta.
- E-mail é normalizado, único dentro da organização (inclusive entre contas desativadas). A senha exige pelo menos 8 caracteres e confirmação; na edição, fica opcional. O sistema não envia convites ou senhas por e-mail.
- O acesso de contas desativadas é negado no login. Criação, edição, desativação e reativação geram auditoria sem guardar senhas ou hashes no log.
- Não há migração nova para este recorte; ele usa a tabela `users` e o soft delete já existentes.

## Arquivos principais

`app/Http/Controllers/Admin/AdminUserController.php`, `app/Http/Requests/StoreAdminUserRequest.php`, `app/Http/Requests/UpdateAdminUserRequest.php`, `app/Policies/AdminUserPolicy.php`, `app/Providers/AppServiceProvider.php`, `routes/web.php`, `resources/views/admin/users/`, `resources/views/admin/partials/header.blade.php`, `resources/css/demo.css`, `tests/Feature/AdminUserManagementTest.php` e `README.md`.

## Verificações

Testes de criação e login individual, isolamento entre organizações, validação de e-mail e senha, proteção do owner, edição e revogação/reativação de acesso. `php artisan test`: 35 testes e 361 asserções passaram. O build Vite e `vendor/bin/pint --test` passaram; `git diff --check` não apontou problemas. A imagem Docker local foi reconstruída, app e PostgreSQL estão saudáveis; `/up` e `/admin/login` retornam HTTP 200 e a rota protegida `/admin/users` redireciona visitantes ao login.

## Pendências

- Eventos, inscrições e as demais ações operacionais da atualização 07 continuam pendentes.

## Ajuste após revisão do usuário

Em 2026-11-30, o usuário pediu reduzir de 12 para 8 caracteres o mínimo da senha dos administradores. O formulário, as duas validações HTTP, o comando de hash inicial e a documentação foram alinhados. Os testes cobrem senha de 8 caracteres na criação e edição e rejeição de uma senha de 7 caracteres. Os 35 testes e 361 asserções, Pint e `git diff --check` passaram novamente; o Docker local foi reconstruído.

## Aceite e commit

O usuário testou a criação da conta no app local, confirmou que funcionou após o ajuste para 8 caracteres e autorizou o commit em 2026-11-30. O recorte de gestão de administradores foi marcado como concluído no plano; a etapa 07 permanece aberta.

Referência do commit de implementação: `1a43ade`.
