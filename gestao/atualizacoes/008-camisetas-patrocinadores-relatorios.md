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
