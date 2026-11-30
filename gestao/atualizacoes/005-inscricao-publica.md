# Atualização 05 — Inscrição pública

Status: Concluída após aceite do usuário em 2026-11-30
Data do trabalho: 2026-11-30

## Objetivo

Permitir que participantes se inscrevam em um evento publicado, com validações, consentimentos e proteção de dados pessoais.

## O que foi implementado

- Formulário público em seis etapas para dados pessoais, responsáveis, perfil e saúde, fotos, camiseta opcional e autorizações, nas rotas curta e por organização.
- Form Request com idade mínima calculada na data de início do evento, telefone brasileiro, consentimento obrigatório para menores, três imagens JPG/PNG/WebP de até 5 MB, proteção contra envio por bot e bloqueio de eventos fechados.
- Gravação transacional da inscrição, fotos em disco privado, pagamento pendente de inscrição e pedido/pagamento pendente de camiseta quando solicitado. Confirmação com código de acompanhamento, valores e formas de pagamento disponíveis.
- Dados de saúde criptografados; aceite de privacidade e autorização dos responsáveis registrados com horário e IP. Recusa de uso de imagem é permitida.
- Fotos servidas apenas em rota administrativa autorizada; contatos de emergência em destaque no detalhe e em lista administrativa própria.
- Limites de upload do Docker ajustados para 5 MB por foto e 20 MB por envio.
- Comando `registrations:anonymize` com prazo padrão de 365 dias após o fim do evento, prévia `--dry-run`, anonimização dos dados pessoais e exclusão das fotos sem remover arquivos compartilhados com outras inscrições.

## Decisões de escopo

- Os dois contatos de emergência são obrigatórios para todos. A autorização de um responsável é exigida somente para participantes menores de 18 anos.
- Perguntas abertas de saúde e perfil podem ficar vazias quando não se aplicam; perguntas de sim/não exigem resposta explícita.
- O código é mostrado ao final, mas a consulta pública por código e telefone e a operação de pagamentos seguem na atualização 06. Nenhum dado pessoal aparece na página pública de confirmação.
- Como não há dados de cobrança da organização no evento de demonstração, a confirmação apresenta valores, prazos e meios aceitos e orienta o participante a pedir as instruções de pagamento à organização.
- O comando de anonimização exclui as fotos atuais. Quando os comprovantes de pagamento forem implementados na atualização 06, o comando também deverá excluí-los; a tarefa foi acrescentada ao plano.

## Arquivos principais

`app/Http/Controllers/PublicRegistrationController.php`, `app/Http/Requests/StorePublicRegistrationRequest.php`, `app/Support/PublicEventFinder.php`, `app/Console/Commands/AnonymizeEventRegistrations.php`, `app/Http/Controllers/Admin/`, `resources/views/events/registration*.blade.php`, `resources/views/admin/registrations/`, `resources/css/demo.css`, `resources/js/app.js`, `routes/web.php`, `database/migrations/2026_11_30_000001_add_public_registration_consents.php`, `Dockerfile` e `docker/uploads.ini`.

## Verificações

`php artisan test`: 26 testes e 199 asserções passaram, incluindo inscrição, fotos privadas, criptografia, menor de idade, evento fechado, validações, isolamento entre organizações, acesso administrativo, anonimização e datas em formato brasileiro. `vendor/bin/pint --test` e build Vite passaram. Imagem Docker reconstruída, migração aplicada no PostgreSQL, containers saudáveis e página de inscrição respondeu HTTP 200. Templates Blade compilados; primeira etapa conferida visualmente em viewport de celular.

## Ajuste após revisão

O usuário preferiu digitar a data de nascimento, pois o seletor nativo do navegador aparecia em inglês e era pouco prático. O campo agora recebe `dd/mm/aaaa`, insere as barras durante a digitação e é validado no servidor contra datas inexistentes, datas futuras e idade mínima. A data continua armazenada no banco em formato ISO.

Em nova revisão, o usuário pediu máscara nos telefones e confirmação visual para as fotos selecionadas. A máscara foi aplicada ao telefone do participante e aos dois contatos; números com `+55` ou zero de operadora também são normalizados no servidor. Cada foto agora mostra miniatura, nome, tamanho e estado de pronta para envio, ou uma mensagem de erro para tipo e tamanho inválidos. A confirmação da inscrição ganhou um bloco que explica como acompanhar a situação enquanto a consulta online da atualização 06 não existe.

O usuário relatou lentidão ocasional na navegação. Em 15 requisições locais às páginas inicial, evento e inscrição, as respostas ficaram entre 29 e 45 ms; os logs recentes não mostraram erro da aplicação. A lentidão intermitente não foi reproduzida nesse teste.

Após os ajustes, `php artisan test` passou com 26 testes e 201 asserções; `npm run build`, `vendor/bin/pint --test` e `git diff --check` passaram.

Conferência no Chrome: ao preencher `16997452876`, o campo exibiu `(16) 99745-2876`; ao selecionar uma imagem de teste, o formulário mostrou miniatura, nome e estado de pronta para envio.

## Pendências

- Consulta pública da inscrição por código e telefone e pagamento manual: atualização 06.
- Arte oficial, logo e convite do WhatsApp dependem do cadastro pela organização.

## Aceite e encerramento

O usuário confirmou a conclusão em 2026-11-30 após revisar a inscrição, a máscara de telefone, a prévia das fotos e a confirmação. A atualização 05 foi marcada no plano; a próxima é a 06 — acompanhamento e pagamentos manuais.

Referência do commit de implementação: `2f25a1d`.
