# Atualização 09 — PWA, acabamento e entrega

Status: recorte de instalação PWA publicado no Dokploy; aguardando revisão e aceite
Data do trabalho: 2026-12-01

## Escopo deste recorte

Atendendo à urgência indicada pelo usuário, o app recebeu manifesto com nome, ícones 192/512 e maskable, cores, idioma e modo standalone; service worker com cache de recursos estáticos, estratégia de rede primeiro para páginas públicas do evento e tela amigável quando não há conexão. O cache de HTML exclui painel, inscrição, consulta de inscrição, fotos e comprovantes. O cabeçalho oferece instalação quando o navegador emite `beforeinstallprompt`; no iOS, mostra instruções para adicionar à tela inicial. As meta tags de PWA estão no layout comum.

Os ícones foram colocados em `/pwa-icons/` porque o Apache reserva `/icons/`; isso foi detectado na inspeção real com Chrome e corrigido antes da entrega. O arquivo `RCCBRASIL_Rebanhao-2027_Cartaz-Conceito_Apresentacao.pptx` foi adicionado ao `.gitignore`, conforme pedido.

## Arquivos principais

`public/manifest.webmanifest`, `public/sw.js`, `public/offline.html`, `public/pwa-icon.svg`, `public/pwa-icons/`, `resources/views/layouts/app.blade.php`, `resources/views/partials/public-header.blade.php`, `resources/views/admin/partials/header.blade.php`, `resources/js/app.js`, `resources/css/demo.css`, `.gitignore` e `README.md`.

## Verificações e pendências

No Chrome em `localhost`, `Page.getAppManifest` não retornou erros, `Page.getInstallabilityErrors` retornou lista vazia e o service worker estava ativo. Os ícones responderam HTTP 200 após a correção do caminho. `node --check public/sw.js`, Pint, build Vite e `git diff --check` passaram. O commit `e15e1fe` foi implantado no Dokploy em 2026-12-01: manifesto, ícone e service worker responderam HTTP 200; no domínio HTTPS, o Chrome novamente não apontou erros de manifesto ou instalação e mostrou o service worker ativo. Falta validar a instalação pelo usuário em um aparelho. O acabamento geral da etapa 09 continua pendente.
