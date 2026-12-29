# Atualização 07 — Operação administrativa

Status: Gestão de administradores e gestão de eventos concluídas após aceite do usuário; atualização 07 em andamento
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

- Inscrições e as demais ações operacionais da atualização 07 continuam pendentes. A gestão de eventos foi concluída no segundo recorte abaixo.

## Ajuste após revisão do usuário

Em 2026-11-30, o usuário pediu reduzir de 12 para 8 caracteres o mínimo da senha dos administradores. O formulário, as duas validações HTTP, o comando de hash inicial e a documentação foram alinhados. Os testes cobrem senha de 8 caracteres na criação e edição e rejeição de uma senha de 7 caracteres. Os 35 testes e 361 asserções, Pint e `git diff --check` passaram novamente; o Docker local foi reconstruído.

## Aceite e commit

O usuário testou a criação da conta no app local, confirmou que funcionou após o ajuste para 8 caracteres e autorizou o commit em 2026-11-30. O recorte de gestão de administradores foi marcado como concluído no plano; a etapa 07 permanece aberta.

Referência do commit de implementação: `1a43ade`.

## Segundo recorte: eventos e identidade visual

Em 2026-11-30, o usuário enviou os dados completos do primeiro evento e o cartaz conceito, pedindo a paleta visual e ferramentas para criar eventos pelo painel. A referência funcional foi preservada em [Referência do Retiro de Carnaval 2027](../REFERENCIA-RETIRO-2027.md). O cartaz mostra nome, data e local diferentes dos dados confirmados do retiro; foi pedida uma decisão ao usuário antes de publicar a imagem integral.

O formulário administrativo de eventos foi ampliado para editar descrição, período, local, idade mínima, valores, camiseta, formas e janelas de pagamento, programação geral e atividades com horário, WhatsApp, arte e publicação. A imagem pública é armazenada no disco público persistente e o painel registra auditoria das mudanças. A paleta do cartaz (azul, vinho, creme e dourado) foi aplicada ao app local. Como os tamanhos de camiseta ainda não foram informados, o painel avisa quando não existem tamanhos e a inscrição pública não oferece pedido de camiseta nessa situação. Os demais itens da etapa 07 seguem pendentes.

Verificações em 2026-11-30: `php artisan test` passou com 40 testes e 417 asserções; `vendor/bin/pint --test`, `npm run build` e `git diff --check` passaram. A migration de programação geral foi aplicada no banco Docker local; `/up` e `/admin/login` responderam HTTP 200. O armazenamento público montado foi testado com um arquivo temporário, removido em seguida. O formulário foi aberto no navegador e o botão de adicionar horário funcionou. Não houve implantação em produção neste recorte.

Após o usuário autorizar a continuação, foi extraído somente o padrão azul do cartaz e criado um banner conceito com nome, data e local corretos. Ele aparece exclusivamente no Retiro de Carnaval 2027 enquanto não há upload; a arte oficial carregada pelo administrador tem prioridade. Os registros locais SQLite e Docker do evento receberam a descrição fornecida pelo usuário e a programação demonstrativa foi retirada, pois os horários reais não foram informados. Os demais dados locais do evento e as inscrições existentes foram preservados. Isso não altera o banco de produção.

Verificação final em 2026-11-30: 41 testes e 426 asserções passaram; Pint, build Vite e `git diff --check` passaram. A imagem Docker local foi reconstruída; `/up` e a página pública do retiro retornam HTTP 200. A arte e o layout foram inspecionados em capturas de tela desktop e mobile; o conteúdo correto foi confirmado na página pública.

### Aceite em 2026-12-01

O usuário revisou a atualização local, disse que ficou perfeita e autorizou o commit. O recorte de eventos e a composição visual provisória foram marcados como concluídos no plano. A atualização 07 permanece aberta para inscrições e as outras operações do painel; o item de substituição pela arte oficial final permanece pendente. A implantação em produção e a migration nova não foram executadas nesta entrega.

Arquivos principais: `app/Http/Controllers/Admin/EventController.php`, `app/Http/Requests/SaveEventRequest.php`, `app/Models/Event.php`, `database/migrations/2026_11_30_000002_add_schedule_overview_to_events_table.php`, `resources/views/admin/events/`, `resources/views/events/show.blade.php`, `resources/views/home.blade.php`, `resources/css/`, `resources/images/retiro-2027-conceito-padrao.png`, `tests/Feature/AdminEventManagementTest.php` e `gestao/REFERENCIA-RETIRO-2027.md`.

Referência do commit de implementação: `579f099`.

## Terceiro recorte local: grupo de WhatsApp e artes da camiseta

Em 2026-12-01, o usuário priorizou o controle de entrada no grupo e pediu dois uploads distintos na edição do evento: imagem da camiseta e tabela de medidas. O formulário administrativo agora guarda, pré-visualiza, substitui e remove cada imagem separadamente da arte oficial. As imagens públicas aparecem na inscrição e no pedido avulso de camiseta, junto da escolha de tamanho; a tabela pode ser ampliada. No detalhe da inscrição, o administrador pode marcar ou desfazer a entrada no grupo. A listagem filtra quem ainda não entrou e o dashboard mostra esse total. As mudanças sensíveis são auditadas.

Arquivos principais: `app/Http/Controllers/Admin/EventController.php`, `app/Http/Controllers/Admin/RegistrationGroupController.php`, `app/Http/Requests/SaveEventRequest.php`, `database/migrations/2026_12_01_000001_add_shirt_artwork_to_events_table.php`, `resources/views/admin/events/`, `resources/views/admin/registrations/`, `resources/views/events/`, `resources/js/app.js`, `routes/web.php` e `tests/Feature/`.

Status: implementado no commit `e15e1fe` e publicado no Dokploy em 2026-12-01, aguardando revisão funcional e aceite do usuário. A migration das duas imagens foi aplicada; o volume público persistente já estava configurado. As demais ações administrativas da etapa 07 continuam pendentes.

## Quarto recorte: fotos opcionais por evento

Em 2026-12-01, o usuário pediu com urgência três controles independentes no editor de evento para exigir ou dispensar a foto atual, a foto de criança e a foto com a família. A migration adiciona três opções ativadas por padrão para preservar o comportamento dos eventos existentes. A inscrição mostra e valida apenas as fotos escolhidas pelo administrador; se nenhuma for exigida, a etapa de fotos é pulada. O servidor armazena somente as fotos ativas, em disco privado. A configuração é incluída na auditoria da edição do evento.

Arquivos principais: `database/migrations/2026_12_01_000003_add_event_photo_requirements.php`, `app/Models/Event.php`, `app/Http/Requests/SaveEventRequest.php`, `app/Http/Requests/StorePublicRegistrationRequest.php`, `app/Http/Controllers/Admin/EventController.php`, `app/Http/Controllers/PublicRegistrationController.php`, `resources/views/admin/events/`, `resources/views/events/registration.blade.php`, `resources/js/app.js` e `tests/Feature/`.

Status: os testes locais do recorte passaram (14 testes, 174 asserções) e a suíte completa passou (47 testes, 499 asserções). Pint, build Vite, compilação das views e `git diff --check` passaram. A migration foi aplicada no SQLite e no PostgreSQL locais; `/up` respondeu HTTP 200 no Docker. O commit `72eb353` foi publicado no Dokploy em 2026-12-01; a migration terminou com `DONE` na produção, o contêiner ficou saudável e `/up` e `/admin/login` responderam HTTP 200. O evento existente na produção foi conferido com as três opções ainda ativadas. Nenhum seeder foi executado. O teste funcional e o aceite do usuário ainda estão pendentes.

## Quinto recorte: prevenção e correção de inscrições duplicadas

Em 2026-12-05, o usuário pediu a implementação e documentação de uma solução para inscrições repetidas. Uma consulta agregada e somente de leitura na produção mostrou que já existem pares com mesmo evento, nome, data de nascimento e contato; a ocorrência é possível no fluxo anterior. Nenhum registro de produção foi alterado nesta análise.

O envio público agora compara evento, data de nascimento, nome sem diferença de maiúsculas, acentos ou espaços, e pelo menos um telefone em comum entre participante e responsáveis. Se uma inscrição ativa coincide, o sistema não cria outra e orienta a recuperar o código de acompanhamento. Pessoas diferentes que compartilham telefone, inscrições em eventos distintos e registros já cancelados continuam permitidos. A verificação ocorre dentro de transação com bloqueio da linha do evento para serializar envios concorrentes no PostgreSQL. Não foi criada restrição única no banco porque a identificação depende de regras de normalização e dos contatos opcionais.

No painel, a inscrição ativa permite registrar o código da inscrição que será mantida, o motivo e confirmação do cancelamento. O sistema exige outra inscrição ativa do mesmo evento e bloqueia a operação se houver pagamento recebido na inscrição ou na camiseta vinculada. Ao cancelar, conserva o registro, pagamentos, fotos e auditoria, grava o vínculo entre as inscrições e quem fez a ação. A listagem oferece filtro de ativas, canceladas ou todas; o detalhe da cancelada mostra a inscrição mantida e o motivo. A cancelada sai dos totais de participantes, pendências financeiras, grupo, contatos de emergência, camisetas ativas e relatórios, mas pode ser consultada no histórico administrativo. Pagamentos e grupo não podem ser alterados na inscrição cancelada. A recuperação do código considera apenas inscrições ativas.

Arquivos principais: `app/Support/DuplicateRegistration.php`, `app/Http/Controllers/PublicRegistrationController.php`, `app/Http/Controllers/Admin/RegistrationDuplicateController.php`, `app/Models/Registration.php`, `app/Models/ShirtOrder.php`, `database/migrations/2026_12_05_000001_add_duplicate_reference_to_registrations.php`, `resources/views/admin/registrations/`, `resources/views/events/registration.blade.php`, `tests/Feature/PublicRegistrationTest.php` e `tests/Feature/RegistrationDuplicateTest.php`.

Verificações locais: 62 testes e 696 asserções passaram, incluindo reenvio repetido, casos permitidos, cancelamento, isolamento entre organizações, pagamentos, camisetas e exportações. Pint, build Vite, compilação das views e `git diff --check` passaram. A migration foi aplicada no SQLite e no PostgreSQL locais; a imagem Docker foi reconstruída e `/up` e `/admin/login` responderam HTTP 200 com contêiner saudável. O aceite do usuário e a marcação do item no plano ainda estão pendentes.

O commit de implementação `950de94` foi enviado ao `origin/main` em 2026-12-05, após autorização anterior do usuário para publicar no Dokploy. A migration aditiva foi aplicada no contêiner de produção antes da troca de imagem, sem executar seeders nem alterar inscrições existentes. O Dokploy implantou o commit; o novo contêiner ficou saudável, a migration aparece como executada no banco de produção, a rota de cancelamento consta no aplicativo e `/up` e `/admin/login` responderam HTTP 200. A revisão funcional do usuário e o aceite deste recorte seguem pendentes.

## Sexto recorte: inscrições fáceis de reencontrar

Data do trabalho: 2026-12-07. Origem: o usuário pediu investigar três inscrições que a cliente não encontrava em produção e, depois da análise, aprovou a correção da interface e um vídeo curto. Consulta somente de leitura confirmou as três inscrições ativas, sem exclusão, na segunda página da listagem. A auditoria mostrou que as três passaram de “Ainda não entrou” para “Já entrou” no grupo em 2026-12-06; por isso deixaram de aparecer no filtro antigo. Nenhum dado de produção foi alterado durante a investigação.

A página de inscrições agora oferece busca por nome ou código em todas as páginas da organização, sem aplicar filtros e incluindo canceladas. A busca tolera maiúsculas, acentos e espaços diferentes. A listagem informa o total, o intervalo da página, os filtros selecionados e quantas inscrições eles mostram; há uma ação para limpar os filtros. Após confirmar ou desfazer a entrada no grupo, a ficha explica em qual lista a pessoa aparece e oferece link para ela. O vídeo curto e legendado **Como encontrar uma inscrição** demonstra o comportamento anterior, a paginação, a busca e a mudança de grupo com dados fictícios em uma cópia temporária do SQLite local. Ele fica na própria página de inscrições, em uma rota administrativa.

Arquivos principais: `app/Http/Controllers/Admin/RegistrationController.php`, `app/Http/Controllers/Admin/RegistrationGroupController.php`, `resources/views/admin/registrations/`, `resources/css/demo.css`, `routes/web.php`, `tests/Feature/RegistrationSearchTest.php`, `tutoriais/inscricoes/`, `README.md` e `gestao/PLANO.md`.

Verificações: suíte local com 65 testes e 726 asserções; build Vite, cache das views, Pint dos arquivos PHP e `git diff --check` passaram. Os testes cobrem uma inscrição antiga fora da primeira página, busca com acentos, filtros ativos, cancelada, isolamento por organização, mensagem após a mudança de grupo e acesso protegido ao vídeo. A gravação de 1 minuto e 4 segundos usa somente dados de demonstração, foi decodificada sem erros e inspecionada por quadros, inclusive o resultado final com o indicador “Já entrou no grupo”.

O commit de implementação `24c008d` foi enviado ao `origin/main` e implantado automaticamente no Dokploy em 2026-12-07. O novo contêiner ficou saudável, com o código e o MP4 presentes. `/up` e `/admin/login` responderam HTTP 200; a rota do vídeo redirecionou visitantes sem login ao acesso administrativo. Uma consulta somente de leitura confirmou que as três inscrições investigadas continuam ativas, sem exclusão, e marcadas como integrantes do grupo. Nenhuma migration ou alteração de inscrição foi necessária nesta publicação.

Pendências: teste funcional e aceite do usuário. O item continua aberto no plano; não marcar este recorte como concluído até o usuário confirmar.

## Sétimo recorte: código temporário de liberação de idade

Data do trabalho: 2026-12-29. Origem: pedido do usuário após a conversa com Lilian sobre crianças que completarão 12 anos depois do início do retiro. A regra pública atual calcula a idade na data inicial do evento; reduzir a idade mínima do evento liberaria indiscriminadamente todas as inscrições abaixo da idade anunciada. Foi escolhida uma exceção por código, com a idade autorizada informada pela administradora.

No detalhe de cada evento, **Liberar idade** permite escolher uma idade inferior à mínima pública, justificar a decisão e gerar um código válido por 30 minutos, 1 hora ou 1 dia. O código é mostrado uma só vez; somente seu hash fica no banco. Ele funciona para uma inscrição, no evento e na idade escolhidos. A família o informa ao lado da data de nascimento, e o sistema confere a validade novamente dentro da transação que cria a inscrição. A criação, o uso e o cancelamento ficam auditados; a ficha administrativa da inscrição mostra a justificativa. A autorização dos responsáveis e os demais requisitos da inscrição continuam obrigatórios. O painel também permite cancelar um código válido ainda não usado.

O tutorial [Como liberar uma inscrição abaixo da idade mínima](../../tutoriais/liberacao-idade/roteiro.md) explica o fluxo para Lilian, com vídeo legendado acessível no painel. O vídeo usa uma cópia temporária do banco local com dados fictícios. A migration aditiva `2026_12_29_000001_create_age_exception_codes_table.php` cria a tabela dos códigos; precisa ser executada no ambiente de implantação antes do uso da função.

Arquivos principais: `app/Http/Controllers/Admin/AgeExceptionCodeController.php`, `app/Support/AgeException.php`, `app/Http/Requests/StorePublicRegistrationRequest.php`, `app/Http/Controllers/PublicRegistrationController.php`, `app/Models/AgeExceptionCode.php`, `database/migrations/2026_12_29_000001_create_age_exception_codes_table.php`, `resources/views/admin/events/age-exceptions.blade.php`, `resources/views/events/registration.blade.php`, `tutoriais/liberacao-idade/` e `tests/Feature/AgeExceptionCodeTest.php`.

Verificações locais: 68 testes e 772 asserções passaram, incluindo geração, uso único, validade, idade autorizada, evento, cancelamento e isolamento entre organizações. `vendor/bin/pint --test`, `npm run build`, `php artisan view:cache` e `git diff --check` passaram. A migration foi aplicada numa cópia temporária do SQLite para a gravação do tutorial. O vídeo de 55 segundos foi decodificado sem erros e conferido em quadros da criação, do histórico e do formulário público; não usa dados reais da criança.

Commit de implementação: `9aa307a`. O registro das verificações foi enviado em `bc86eef`. Após o push para `origin/main`, o Dokploy substituiu o contêiner em 2026-12-29; a nova instância ficou saudável. A migration `2026_12_29_000001_create_age_exception_codes_table` terminou com `DONE` no contêiner de produção e aparece como `Ran`, sem executar seeders. `/up` respondeu HTTP 200, a inscrição pública exibiu o campo do código e a rota administrativa redirecionou visitantes ao login (HTTP 302). Não foram criados códigos nem inscrições reais durante essa verificação.

Pendências: teste funcional de Lilian no painel e aceite do usuário. O item permanece aberto no plano e o status da última entrega concluída não muda até a confirmação.
