# Atualização 04 — Evento público

Status: Concluída após aceite do usuário em 2026-11-30
Data do trabalho: 2026-11-29

## Objetivo

Abrir uma landing pública para o evento publicado, com os dados da organização e do evento, seguindo o visual do protótipo.

## O que foi implementado

- Rota `/e/{slug}` para o evento publicado da primeira organização ativa, mais `/o/{organizacao}/e/{slug}` e `/o/{organizacao}` para outras organizações. Os endereços com organização mantêm eventos de mesmo slug isolados. Rascunhos e eventos de organizações inativas recebem 404.
- Hero, nome da organização, arte oficial quando cadastrada, datas, local, idade mínima, descrição, programação, valores, camiseta opcional, formas de pagamento e janelas de pagamento vindos do banco.
- Link do grupo do WhatsApp apenas quando o evento contém um convite HTTPS válido para `chat.whatsapp.com`. Sem link cadastrado, a página informa que o recurso está indisponível.
- Navegação dos cards da página inicial para os detalhes do evento e para a rota de inscrição da organização. A rota informa que a inscrição online ainda será implementada; não recebe nem grava dados.
- Cabeçalho e rodapé públicos compartilhados, além de layout responsivo no estilo do HTML de demonstração.

## Arquivos principais

`app/Http/Controllers/PublicEventController.php`, `app/Enums/PaymentMethod.php`, `routes/web.php`, `resources/views/events/`, `resources/views/partials/`, `resources/views/home.blade.php`, `resources/css/demo.css`, `resources/js/app.js` e `tests/Feature/PublicEventTest.php`.

## Verificações

`php artisan test`: 19 testes e 125 asserções passaram. Os testes cobrem dados da landing, arte cadastrada, link do WhatsApp, rascunhos, organização inativa, slugs iguais em organizações diferentes, isolamento e aviso da inscrição. Build Vite e imagem Docker concluídos; página do evento e aviso de inscrição retornaram HTTP 200 no Compose. Layout conferido visualmente em desktop e celular.

## Pendências

- Formulário e gravação de inscrições: atualização 05.
- Arte e logo oficiais e convite real do WhatsApp: precisam ser cadastrados pela organização; o evento de demonstração não tem esses arquivos ou link.

## Aceite e encerramento

O usuário revisou a página em funcionamento e confirmou a conclusão em 2026-11-30. A etapa foi marcada no plano; a próxima é a atualização 05 — inscrição pública.

Referências dos commits: `cf7571f` (landing pública) e `2f25a1d` (integração com a inscrição e o acompanhamento).
