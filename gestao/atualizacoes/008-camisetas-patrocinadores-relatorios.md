# Atualização 08 — Camisetas, patrocinadores e relatórios

Status: recorte de camisetas publicado no Dokploy; aguardando revisão e aceite
Data do trabalho: 2026-12-01

## Escopo deste recorte

O usuário priorizou a operação de camisetas. O administrador pode cadastrar, editar, arquivar e reativar tamanhos da própria organização. O painel de camisetas lista pedidos da inscrição e pedidos avulsos, filtra por evento, tamanho, origem e pagamento, e soma as quantidades por tamanho. Pagamentos de pedidos avulsos são registrados manualmente; seus comprovantes ficam em disco privado e só podem ser vistos ou baixados no painel autorizado.

Na área pública, a pessoa pode pedir somente a camiseta, sem se inscrever no evento. O formulário recolhe nome, telefone, tamanho, modelo, quantidade e aceite de privacidade; o preço é calculado no servidor e a confirmação entrega um código de oito caracteres. O pedido não reserva vaga no retiro. A tabela de medidas e a imagem da camiseta, quando cadastradas no evento, aparecem antes da escolha do tamanho. A lista inicial de tamanhos da cliente ainda não foi enviada; os tamanhos fictícios do seeder servem apenas para demonstração local.

## Arquivos principais

`app/Http/Controllers/Admin/Shirt*`, `app/Http/Controllers/PublicShirtOrderController.php`, `app/Http/Requests/StorePublicShirtOrderRequest.php`, `app/Support/ShirtOrderCode.php`, `database/migrations/2026_12_01_000002_add_public_shirt_order_fields.php`, `resources/views/admin/shirts/`, `resources/views/events/shirt-order*.blade.php`, `routes/web.php` e `tests/Feature/ShirtsAndPwaTest.php`.

## Verificações e pendências

O conjunto final passou com 46 testes e 483 asserções; Pint, build Vite e `git diff --check` também passaram. As migrações foram aplicadas no SQLite e no PostgreSQL locais. O formulário público de pedido avulso foi aberto e inspecionado no navegador. O commit `e15e1fe` foi enviado ao GitHub em 2026-12-01; o Dokploy implantou a nova imagem e a migration dos pedidos avulsos terminou com `DONE` na produção. O acesso administrativo novo redireciona visitantes ao login, como esperado. Falta a revisão funcional do usuário; patrocinadores e relatórios exportáveis permanecem pendentes. Nenhum seeder foi executado em produção.

## Correção da disponibilidade da camiseta

Em 2026-12-01, o usuário mostrou que a opção “Sim” não aparecia na inscrição do primeiro retiro. A causa foi confirmada no banco de produção: o evento oferece camiseta por R$ 45,00, mas a organização não tinha nenhum tamanho ativo cadastrado. O formulário permite o pedido apenas quando existe ao menos um tamanho para selecionar. A arte de medidas enviada ao evento lista tamanhos infantis 02 a 16, enquanto a imagem da camiseta mostra o modelo do retiro; foi pedido ao usuário confirmar quais tamanhos serão realmente vendidos antes de cadastrar opções de compra. O editor do evento ganhou um link direto para a gestão de tamanhos, e a mensagem pública passou a explicar a ausência do catálogo. A configuração dos tamanhos de produção e o aceite desta correção ainda estão pendentes.

## Tabelas de medidas por modelo

Em 2026-12-01, o usuário pediu imagens separadas de medidas infantis, adultas e baby look. O editor passa a oferecer três uploads independentes, além da imagem da camiseta. O campo e o arquivo já existentes passam a representar a categoria infantil, preservando o upload de produção. As novas colunas são opcionais e são exibidas, quando preenchidas, na página do evento, na inscrição e no pedido avulso. Upload, substituição e remoção de cada imagem continuam separados e registrados na auditoria do evento. Migration: `2026_12_01_000005_add_adult_and_baby_look_shirt_charts.php`. O catálogo de tamanhos continua pendente da confirmação da cliente; imagens de medidas não criam tamanhos vendáveis automaticamente.

Verificações: 50 testes e 554 asserções, `view:cache`, Pint, build Vite e `git diff --check` passaram. A migration foi aplicada no ambiente local e no Dokploy. O commit `9b2f281` foi enviado ao GitHub e implantado em 2026-12-01; o contêiner ficou saudável, `/up` respondeu HTTP 200 e a inscrição pública manteve a tabela infantil e o aviso sobre tamanhos ausentes. Falta o teste funcional e o aceite do usuário, além da lista de tamanhos disponíveis para venda.

## Tamanhos infantis cadastrados na produção

Em 2026-12-01, o usuário autorizou o cadastro de tamanhos no ambiente de produção. Antes da alteração, uma consulta direta ao banco confirmou o evento com camiseta ativa e zero tamanhos, inclusive arquivados. Foram cadastrados, em transação e com registros de auditoria sem usuário por se tratar de operação via terminal, os tamanhos infantis `02`, `04`, `06`, `08`, `10`, `12`, `14` e `16`, na ordem da tabela de medidas já publicada. Nenhum seeder foi executado. A página pública de inscrição passou a mostrar a opção “Sim” e os oito tamanhos; a página do evento passou a oferecer pedido avulso de camiseta; `/up` respondeu HTTP 200. A lista de tamanhos adultos e baby look ainda precisa ser confirmada pela cliente. O formulário atual permite selecionar os modelos normal e baby look com qualquer tamanho ativo; essa combinação precisa ser revisada quando os catálogos por modelo forem definidos.

## Catálogo adulto e seleção por modelo

Em 2026-12-01, o usuário enviou duas artes: tabela de medidas da camiseta normal e tabela de medidas baby look. Confirmou P, M, G e GG como tamanhos adultos a oferecer, sem solicitar os demais tamanhos que aparecem nas artes. O código passa a classificar cada tamanho como `infantil` ou `adulto`; o modelo normal aceita as duas categorias e o baby look apenas a adulta. A regra é aplicada tanto na interface quanto na validação do servidor para inscrição e pedido avulso. A gestão de tamanhos no painel permite alterar a categoria. A migration `2026_12_01_000006_add_category_to_shirt_sizes.php` usa `adulto` como padrão para preservar os catálogos existentes; os oito tamanhos infantis de produção foram ajustados explicitamente para `infantil` antes do deploy.

Verificações e publicação: 52 testes e 564 asserções, `view:cache`, Pint, build Vite e `git diff --check` passaram. A migration foi aplicada no SQLite local e no PostgreSQL de produção antes do deploy; os oito tamanhos anteriores foram classificados como infantis com auditoria. O commit `de119fe` foi enviado ao GitHub e implantado no Dokploy, com contêiner saudável. O cadastro adulto P, M, G e GG foi feito em transação, com quatro registros de auditoria. Ao tentar anexar as artes fornecidas, verificou-se que os dois campos já tinham imagens cadastradas no evento; as imagens de produção foram baixadas e conferidas visualmente com as fornecidas pelo usuário, então foram preservadas. A inscrição e o pedido avulso mostram as três tabelas e os 12 tamanhos; `/up` respondeu HTTP 200. Em navegador Chrome, ao selecionar baby look no pedido avulso, somente P, M, G e GG permaneceram visíveis e os oito tamanhos infantis foram ocultados e desabilitados. Nenhum tamanho adicional mostrado nas imagens foi oferecido sem confirmação do usuário. Falta o teste funcional e o aceite do usuário.

## Modelo Infantil explícito

Em 2026-12-01, o usuário mostrou que o seletor de modelo só oferecia Normal e Baby look, mesmo após selecionar um tamanho infantil. A correção adiciona Infantil como terceiro modelo na inscrição e no pedido avulso. Infantil aceita apenas os tamanhos 02 a 16; Normal e Baby look aceitam apenas P, M, G e GG. A interface oculta e desabilita os tamanhos de outras categorias quando o modelo muda, e as duas validações do servidor impedem combinações inválidas. Confirmação, lista de pedidos e detalhe administrativo da inscrição exibem o nome correto do modelo. Antes da mudança, a produção não tinha pedidos de camiseta registrados no primeiro retiro; não foi necessária migração de pedidos antigos. O aceite do usuário continua pendente.

Verificações locais em 2026-12-02: 53 testes e 597 asserções, Pint, compilação Blade, build Vite e `git diff --check` passaram. A publicação no Dokploy e o teste visual da troca de modelos ainda estavam pendentes no momento deste registro.

O commit `adf6102` foi enviado ao GitHub e implantado no Dokploy em 2026-12-02. Como o envio não disparou uma implantação automática, o webhook do próprio aplicativo foi acionado; o contêiner novo ficou saudável. As páginas públicas de inscrição e pedido avulso exibem os três modelos. No navegador com largura de celular, Infantil ofereceu somente 02, 04, 06, 08, 10, 12, 14 e 16, enquanto Normal e Baby look ofereceram somente P, M, G e GG. O aceite do usuário ainda está pendente.
