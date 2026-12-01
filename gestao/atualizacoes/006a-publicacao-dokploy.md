# Atualização 06A — Publicação inicial no Dokploy

Status: Aplicação publicada e atualizada; aceite do acesso administrativo pelo usuário pendente
Data do trabalho: 2026-11-30

## Objetivo

Publicar o Laravel no projeto Vaga.io já criado no Dokploy, com PostgreSQL, HTTPS, variáveis de produção e armazenamento persistente para fotos e comprovantes.

## Ponto de partida

- O projeto já existe no Dokploy e atende em `https://vaga.io.magaldev.com.br`, mas ainda mostra uma versão estática antiga.
- O serviço atual usa a rede interna do Dokploy, não tem variáveis de produção nem volume de arquivos configurados e não possui banco PostgreSQL próprio.
- O repositório remoto está atrás dos commits locais; a publicação do código depende da configuração do serviço para evitar uma implantação incompleta.
- O banco local contém um evento, 25 inscrições de demonstração e uma inscrição não demonstrativa. A escolha entre banco novo e migração está pendente com o usuário.

## Preparação

- O Laravel passou a aceitar `TRUSTED_PROXIES`, para reconhecer o HTTPS encerrado pelo Traefik no Dokploy. O valor padrão local confia apenas em `127.0.0.1`.
- A imagem da aplicação ganhou uma verificação de saúde em `/up`, usada pelo Docker durante a implantação.
- Suíte local: 31 testes e 303 asserções passaram; Pint, build da imagem Docker e `git diff --check` passaram.

## Arquivos principais

`.env.example`, `bootstrap/app.php`, `Dockerfile`, `gestao/PLANO.md` e `gestao/STATUS.md`.

## Decisão de encerramento da atuação do agente

Em 2026-11-30, o usuário pediu somente o commit da preparação e assumiu o restante da implantação. Nenhuma alteração foi feita no serviço Vaga.io da VPS, no banco ou no repositório remoto.

## Pendências

- O usuário precisa decidir entre banco novo e migração local; o banco local contém 25 inscrições de demonstração e uma não demonstrativa.
- O usuário precisa enviar os commits ao repositório, configurar PostgreSQL, variáveis de produção (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://vaga.io.magaldev.com.br`, `TRUSTED_PROXIES=*`, `SESSION_SECURE_COOKIE=true`, `APP_KEY` estável e conexão `DB_*`), volume persistente em `/var/www/html/storage`, migrações e conta administrativa; então implantar e verificar o HTTPS.
- A etapa 06A permanece aberta no plano até o usuário confirmar que a implantação foi concluída.

## Execução posterior na VPS em 2026-11-30

- O usuário publicou o código, configurou PostgreSQL, variáveis de produção, domínio HTTPS e o volume persistente `vagaio-storage` em `/var/www/html/storage`, depois executou `php artisan migrate --force` sem seeders.
- Com autorização explícita do usuário, foi criada diretamente no banco de produção a organização inicial **Grupo de Oração Bom Pastor – RCC** e uma conta `owner`. A senha foi recebida pela entrada padrão do processo, sem constar do comando, e a gravação do hash foi verificada.
- Verificação após a criação: página de login HTTP 200; uma organização, um usuário, nenhum evento e nenhuma inscrição. Nenhum dado fictício foi carregado.
- A publicação ainda depende de o usuário testar o acesso administrativo e confirmar a conclusão da etapa. O evento de produção ainda precisa ser cadastrado.

## Atualização da aplicação em 2026-12-01

- Com autorização do usuário, os cinco commits locais até `890f072` foram enviados para `origin/main`. O Dokploy iniciou e concluiu automaticamente uma implantação com o título `docs: registrar aceite da gestão de eventos`.
- O novo contêiner ficou saudável; `/up` e `/admin/login` responderam HTTP 200. A rota `/admin/events/create` redirecionou visitantes ao login. Os novos arquivos de CSS foram servidos com HTTP 200.
- A única migration pendente, `2026_11_30_000002_add_schedule_overview_to_events_table`, foi executada no contêiner de produção com `php artisan migrate --force` e terminou com `DONE`.
- O banco mantém uma organização e nenhum evento; nenhum seeder foi executado. O primeiro retiro pode ser cadastrado pelo painel. O acesso administrativo do usuário ainda precisa ser confirmado por ele antes do encerramento da etapa 06A.

## Publicação dos recortes de camisetas e PWA em 2026-12-01

- Após autorização do usuário, o commit `e15e1fe` foi enviado para `origin/main`, acionando a implantação automática do Dokploy. O serviço voltou a `1/1` e o contêiner novo ficou saudável.
- As migrations `2026_12_01_000001_add_shirt_artwork_to_events_table` e `2026_12_01_000002_add_public_shirt_order_fields` foram executadas com `php artisan migrate --force` no contêiner de produção; ambas terminaram com `DONE`. Nenhum seeder foi executado.
- `/up`, `/admin/login`, `/manifest.webmanifest`, `/pwa-icons/icon-192.png` e `/sw.js` responderam HTTP 200. `/admin/shirts` redirecionou o visitante ao login. No Chrome, o manifesto e os critérios de instalação PWA no domínio HTTPS não apresentaram erros e o service worker estava ativo.
- A revisão funcional e o aceite do usuário continuam pendentes para encerrar os respectivos recortes; o primeiro evento ainda precisa ser cadastrado no banco de produção.

## Configuração de fotos por evento em 2026-12-01

- O commit `72eb353` foi enviado para `origin/main` após pedido urgente do usuário e implantado automaticamente pelo Dokploy.
- A migration `2026_12_01_000003_add_event_photo_requirements` terminou com `DONE` no contêiner de produção. As três opções têm valor padrão ativado, preservando o comportamento das inscrições anteriores até o admin alterá-las em cada evento.
- O serviço ficou saudável; `/up` e `/admin/login` responderam HTTP 200. Nenhum seeder foi executado. O usuário ainda precisa testar e aceitar este recorte.

## Recuperação do código e telefone opcional em 2026-12-01

- O commit `053a442` foi implantado automaticamente pelo Dokploy após pedido do usuário.
- A migration `2026_12_01_000004_make_registration_phone_optional` terminou com `DONE`; o serviço ficou saudável. `/up`, a página de acompanhamento e a nova página de recuperação responderam HTTP 200.
- Nenhum seeder foi executado. A revisão funcional e o aceite do usuário continuam pendentes.
