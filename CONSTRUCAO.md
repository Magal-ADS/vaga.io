Crie um sistema SaaS de gestão de eventos e inscrições em Laravel (última versão estável, PHP 8.3+), usando arquitetura MVC, instalável como PWA. Interface toda em português do Brasil. Nome do sistema vem de `config('app.name')` / `APP_NAME` no .env (placeholder "Nome do Sistema").

## Contexto
O sistema gerencia eventos e excursões ligados à igreja. O primeiro cliente é o Grupo de Oração Bom Pastor (RCC, Monte Alto – SP) e o primeiro evento é o "Retiro de Carnaval 2027". O sistema deve ser multi-tenant (várias organizações, cada uma com seus eventos e dados isolados), mas o foco da v1 é entregar o fluxo completo do primeiro evento. Pagamento é manual (sem gateway agora), porém a arquitetura deve permitir plugar um depois.

## Stack e arquitetura
- Laravel + Blade + Tailwind CSS + Alpine.js (Vite). Sem SPA.
- MVC rigoroso: Models (Eloquent, relacionamentos, casts, scopes), Controllers finos, Form Requests para validação, Policies para autorização, Services para regras de negócio (ex.: `RegistrationService`, `PaymentService`, `ReportService`), Enums PHP para status.
- Banco: MySQL ou PostgreSQL em produção; SQLite para desenvolvimento/testes.
- TODAS as tabelas via **migrations** e TODOS os dados iniciais via **seeders** (nada hard-coded no código). Factories para os models principais.
- Autenticação: Laravel Breeze (Blade) ou equivalente, só para admins. Papéis: `owner`, `admin`. Policies garantem que cada admin só acessa dados da própria organização.
- Multi-tenancy: coluna `organization_id` + global scope + trait `BelongsToOrganization`. Sem pacote externo.
- Soft deletes nas tabelas sensíveis e log de auditoria (quem alterou o quê: pagamento, isenção, dados do participante).
- Testes (Pest ou PHPUnit): feature tests para inscrição pública, validação de idade mínima, isolamento entre organizações, pagamento, isenção, relatórios e autorização.

## Modelagem (migrations)
- `organizations` (nome, slug, logo, plano, ativo)
- `users` (organization_id, nome, email, senha, role)
- `events` (organization_id, título, slug, descrição, data_início, data_fim, local, idade_mínima, valor_inscrição, valor_camiseta, camiseta_habilitada, banner, programação (json ou tabela `event_schedule_items` com dia, horário, atividade), formas_pagamento, link_grupo_whatsapp, status publicado/rascunho, inscrições abertas)
- `event_payment_windows` (event_id, início, fim, rótulo, confirmado bool). Cobre o período "10/12/2026 a 10/01/2027" e a data "20/01/2027 a confirmar".
- `registrations` (event_id, código_de_acompanhamento único, nome completo, data_nascimento, telefone, endereço completo, responsável 1 nome/telefone, responsável 2 nome/telefone, alergia, restrição alimentar, esporte, gosta de dança, gosta de jogos, instrumento, canta, dança, talento, retiro anterior, pastoral, autoriza_imagem, aceite_responsáveis, aceite_privacidade com timestamp e IP, entrou_no_grupo bool, status geral)
  - Dados de saúde (alergia, restrição alimentar) com cast `encrypted`.
  - Idade calculada a partir da data de nascimento (accessor), nunca digitada.
- `registration_photos` (registration_id, tipo: atual/infância/família, caminho, disco privado)
- `payments` (registration_id ou shirt_order_id polimórfico, tipo: inscrição/camiseta, valor, forma: pix/dinheiro/cartão, data_pagamento, status: pago/nao_pago/isento, comprovante_caminho, registrado_por)
- `exemptions` (registration_id, motivo, autorizado_por, data)
- `shirt_sizes` (organization_id ou event_id, rótulo, ordem) configurável
- `shirt_orders` (event_id, registration_id nullable, nome, telefone, shirt_size_id, modelo: normal/baby_look, quantidade, valor_total, status do pagamento)
- `sponsors` (event_id, nome/empresa, telefone, valor, forma de pagamento, comprovante, data_pagamento, autoriza_divulgacao)
- `audit_logs` (user_id, auditable morph, ação, antes/depois json, ip, created_at)

Regras: índices em chaves estrangeiras e campos de busca, `foreignId()->constrained()` com cascade/restrict adequados.

## Seeders
- Uma organização: "Grupo de Oração Bom Pastor – RCC".
- 3 administradores (1 owner + 2 admin), com senhas lidas do `.env` ou de um valor padrão de desenvolvimento documentado no README (nunca em produção).
- Evento "Retiro de Carnaval 2027": 05 a 09/02/2027, Escola Norival Mendes, Monte Alto – SP, idade mínima 12, inscrição + kit R$ 110,00, camiseta opcional R$ 45,00, formas PIX/dinheiro/cartão, descrição e programação fictícia, janelas de pagamento (10/12/2026–10/01/2027 e 20/01/2027 "data a confirmar").
- Tamanhos de camiseta padrão (PP, P, M, G, GG, XG), editáveis pelo admin.
- 20 a 30 inscrições fictícias com mistura de pagos, não pagos e isentos, alguns menores, alguns pedidos de camiseta, 2 patrocinadores, e parte com `entrou_no_grupo` verdadeiro. Use factories. Dados fictícios devem ser sadios e apropriados (nomes brasileiros comuns, nada polêmico, nenhuma marca real). Fotos de exemplo: avatares/placeholders gerados, sem imagens de pessoas reais.

## Área pública (sem login)
- Landing do evento (`/e/{slug}`): arte oficial, nome do grupo, RCC, datas, local, idade mínima, valores, camiseta opcional, formas de pagamento, descrição, programação e horários, botão "Inscrever-se" e botão "Entrar no grupo do WhatsApp". Tudo vindo do banco.
- Formulário de inscrição (todos os campos obrigatórios), em etapas no mobile:
  1. Dados pessoais: nome completo, nascimento, telefone, endereço completo.
  2. Responsáveis 1 e 2: nome e telefone.
  3. Perfil e saúde: alergia (qual), restrição alimentar (qual), esporte, dança, jogos, instrumento, canta, dança, talento, já participou de retiro (qual), pastoral (qual).
  4. Fotos: atual, de criança e com a família (validar tipo e tamanho; salvar em disco privado).
  5. Camiseta opcional: tamanho, modelo (normal ou baby look), quantidade e valor calculado.
  6. Autorizações: uso de imagem, autorização dos responsáveis, aceite do aviso de privacidade (LGPD).
- Validação por Form Request: idade mínima do evento (bloquear com mensagem clara), telefone BR, datas válidas, tipos de arquivo. Bloquear se inscrições encerradas.
- Tela de confirmação com código de acompanhamento e instruções de pagamento. Página "Acompanhar inscrição" (código + telefone) mostrando status colorido e o botão do grupo de WhatsApp.

## Painel administrativo (login)
- Dashboard: total de inscritos, pagos, não pagos, isentos, valor arrecadado, valor a receber, camisetas por tamanho, quantos ainda não entraram no grupo, patrocínios.
- Inscrições: listagem com busca, filtros (status, idade, grupo) e paginação. Detalhe com todos os dados, fotos (acesso apenas autenticado, via URL temporária assinada) e histórico de auditoria. Admin pode editar dados do participante e adicionar inscrição manualmente.
- Pagamentos: registrar valor da inscrição e da camiseta, data e forma; enviar, visualizar e baixar comprovante; atualizar status. Cores: Pago = verde, Não pago = vermelho, Isento = amarelo (componente Blade de badge único reutilizado em todo o sistema).
- Isentos: marcar como isento com motivo e quem autorizou; vira amarelo automaticamente; tela/relatório próprio.
- Camisetas: painel próprio com pedidos, tamanho, modelo, quantidade, valor, status de pagamento e resumo por tamanho. CRUD dos tamanhos.
- Grupo de WhatsApp: editar o link oficial; marcar "já entrou" por participante; lista dos que ainda não entraram.
- Patrocinadores: CRUD com todos os campos e comprovante.
- Eventos: CRUD completo de eventos (título, datas, local, valores, idade mínima, banner, programação com horários, janelas de pagamento, link do grupo, publicar/despublicar). O sistema deve suportar vários eventos por organização.
- Usuários: CRUD de administradores da organização (2 a 3 na v1), todos com acesso total. Deixe a base de papéis preparada para permissões futuras.
- Relatórios com download em **Excel (.xlsx, via maatwebsite/excel)** e **PDF (via barryvdh/laravel-dompdf)**: lista completa de inscritos, pagos, não pagos, isentos, camisetas por tamanho, responsáveis, patrocinadores, comprovantes (ZIP), participantes por idade e quem ainda não entrou no grupo.

## PWA instalável
- `manifest.webmanifest` (nome, short_name, ícones 192/512 e maskable, theme_color, background_color, display standalone, start_url, scope, lang pt-BR).
- Service worker próprio (ou Workbox): cache de assets estáticos (CSS/JS/fontes/ícones), página offline amigável, estratégia network-first para HTML.
- Nunca cachear rotas autenticadas do painel nem respostas com dados pessoais, fotos ou comprovantes.
- Botão "Instalar aplicativo" usando o evento `beforeinstallprompt`, com instruções alternativas para iOS.
- Meta tags de PWA no layout (theme-color, apple-touch-icon, viewport). Deve passar no Lighthouse PWA (HTTPS em produção).

## Proteção de menores e dados (LGPD)
- Aviso de privacidade e termo de autorização dos responsáveis na inscrição, com registro de aceite (data, hora, IP).
- Contatos de emergência (responsáveis 1 e 2) em destaque no detalhe da inscrição e em lista própria.
- Fotos e comprovantes em disco privado (`storage/app/private`), servidos só a admins da organização, via rota autorizada ou URL temporária assinada.
- Dados de saúde criptografados no banco; mascarar CPF/telefone onde fizer sentido nas listagens.
- Rate limiting no formulário público e no login, proteção CSRF, honeypot anti-spam.
- Comando Artisan para anonimizar/excluir dados de um evento após o prazo.

## Preparado para o futuro (não implementar agora)
- Interface `PaymentGatewayInterface` com implementação `ManualPaymentGateway`, para trocar por PIX/cartão depois. Comentário `// TODO: integrar gateway de pagamento` no ponto de entrada.
- Planos e cobrança da assinatura SaaS (campo `plan` já existe em `organizations`).
- Notificações por e-mail/WhatsApp (deixe a estrutura de Notifications/Jobs pronta, sem enviar de verdade).
Onde houver botão ou tela dessas funções, exiba um selo "Em breve" e uma mensagem "Funcionalidade ainda não desenvolvida."

## Design
- Visual moderno, limpo e acolhedor, mobile-first. Paleta suave (ex.: azul-profundo, dourado e off-white) em variáveis CSS/Tailwind config para troca fácil.
- Componentes Blade reutilizáveis (cards, badges, tabelas, modais, toasts, estados vazios).
- Acessibilidade: labels, foco visível, contraste adequado.
- Moeda em BRL e datas em pt-BR (`Carbon::setLocale('pt_BR')`, `lang/pt_BR`).

## Entregáveis
- Projeto Laravel completo, rodando com `composer install`, `npm install`, `php artisan migrate --seed`, `php artisan storage:link`, `npm run build`.
- O sistema deve rodar via Docker Compose, seguindo o padrão `docker-compose.yml` dos outros projetos. Manter `Dockerfile` e `docker-compose.yml` funcionais e documentar os comandos para construir a imagem e iniciar a aplicação. Na implementação Laravel, incluir os serviços necessários para a aplicação e o banco de dados, sem credenciais fixas na imagem.
- README com: requisitos, instalação, credenciais de desenvolvimento, estrutura de pastas MVC, como adicionar um novo evento/organização, como instalar o PWA e o que ficou marcado como "não desenvolvido".
- Rode os testes e corrija erros antes de entregar.
