# Atualização 05B — Remédio de uso contínuo

Status: publicado no Dokploy; aguardando revisão e aceite
Data do trabalho: 2026-12-01

## Pedido e decisão

O usuário pediu que a etapa “Perfil e saúde” da inscrição pergunte se o participante usa algum remédio de uso contínuo. A pergunta tem resposta obrigatória “Sim” ou “Não”; a resposta “Sim” exige informar qual ou quais remédios. A resposta “Não” não grava texto adicional. Inscrições anteriores à migration mantêm os campos nulos e aparecem ao administrador como “Não informado”, sem presumir uma resposta.

## Proteção e arquivos

Os dois campos são criptografados no banco, como alergias e restrições alimentares. O detalhe aparece apenas na página administrativa da inscrição e é apagado pela rotina `registrations:anonymize`. Arquivos principais: `database/migrations/2026_12_01_000007_add_continuous_medication_to_registrations.php`, `app/Models/Registration.php`, `app/Http/Requests/StorePublicRegistrationRequest.php`, `app/Http/Controllers/PublicRegistrationController.php`, `resources/views/events/registration.blade.php`, `resources/views/admin/registrations/show.blade.php`, `app/Console/Commands/AnonymizeEventRegistrations.php` e `tests/Feature/PublicRegistrationTest.php`.

## Verificações e pendências

Os testes cobrem resposta obrigatória, detalhe obrigatório para “Sim”, descarte do detalhe ao responder “Não”, criptografia, exibição administrativa e anonimização. O conjunto completo passou com 53 testes e 581 asserções; Pint, compilação Blade, build Vite e `git diff --check` passaram. A migration foi aplicada no ambiente local e no PostgreSQL de produção antes da publicação do código. O commit `6c08efa` foi publicado no Dokploy em 2026-12-01. O contêiner ficou saudável, `/up` respondeu HTTP 200 e a pergunta apareceu na inscrição pública. Em navegador Chrome, selecionar “Sim” mostrou e exigiu o campo do remédio; selecionar “Não” ocultou, desabilitou e limpou o campo. O teste funcional e o aceite do usuário ainda estão pendentes. Não marcar o recorte como concluído antes do aceite.
