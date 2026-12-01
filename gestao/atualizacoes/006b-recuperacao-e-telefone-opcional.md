# Atualização 06B — Recuperação do código e telefone opcional

Status: publicado no Dokploy; teste funcional e aceite pendentes
Data do trabalho: 2026-12-01

## Origem e objetivo

O usuário pediu um botão “Perdi meu código” na página de acompanhamento. O visitante informa o telefone do participante ou de um responsável, escolhe a inscrição encontrada e gera um novo código. O código anterior é invalidado. Também pediu uma pergunta no formulário sobre o participante possuir telefone; quando a resposta é “Não”, o campo fica dispensado.

## Decisões

- A busca e a consulta aceitam qualquer um dos três telefones cadastrados na inscrição. O novo código é exibido uma vez, com botão para copiar. A recuperação exige uma sessão temporária de dez minutos, CSRF e limite de tentativas por IP; a troca é auditada sem guardar os códigos no histórico.
- O telefone do participante passa a aceitar `NULL` no banco. O responsável 1 e o responsável 2 continuam obrigatórios. Se uma inscrição sem telefone do participante pedir camiseta, o contato do pedido usa o telefone do responsável 1.
- A recuperação baseada somente no número segue a instrução do usuário, mas não confirma a posse do telefone por SMS. Essa limitação deve ser considerada se o serviço passar a receber muitos participantes.
- As páginas de recuperação usam `Cache-Control: no-store, private` e não são armazenadas pelo service worker.

## Arquivos principais

`database/migrations/2026_12_01_000004_make_registration_phone_optional.php`, `app/Http/Controllers/PublicTrackingRecoveryController.php`, `app/Http/Controllers/PublicTrackingController.php`, `app/Http/Controllers/PublicRegistrationController.php`, `app/Http/Requests/StorePublicRegistrationRequest.php`, `app/Models/Registration.php`, `resources/views/events/`, `resources/js/app.js`, `routes/web.php` e `tests/Feature/`.

## Verificações e pendências

Os testes de inscrição e recuperação passaram localmente; a suíte completa passou com 50 testes e 534 asserções. Pint, build Vite, compilação das views Blade e `git diff --check` passaram. A migration foi aplicada no SQLite e no PostgreSQL locais; `/up` e a página de recuperação responderam HTTP 200 no Docker. O botão e o formulário foram conferidos em capturas do navegador, inclusive no tamanho de celular.

O commit `053a442` foi enviado ao GitHub e implantado no Dokploy em 2026-12-01. O contêiner novo ficou saudável, a migration `2026_12_01_000004_make_registration_phone_optional` terminou com `DONE` em produção, e `/up`, `/e/retiro-de-carnaval-2027/acompanhar` e `/e/retiro-de-carnaval-2027/recuperar-codigo` responderam HTTP 200. O botão “Perdi meu código de acompanhamento” apareceu na página de produção. Nenhum seeder foi executado. O teste funcional e o aceite do usuário ainda estão pendentes.
