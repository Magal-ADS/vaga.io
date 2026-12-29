# Plano de atualizações

Fonte de requisitos: [`CONSTRUCAO.md`](../CONSTRUCAO.md). Este plano organiza o trabalho em etapas; consulte apenas a seção relevante do documento de origem ao iniciar cada uma. A numeração define a ordem inicial e pode ser ajustada se uma dependência real exigir.

## Marco existente

- [x] ~~00. Registrar o protótipo estático atual como ponto de partida.~~ [Histórico](atualizacoes/000-prototipo-estatico.md)
- [x] ~~00A. Criar rotina de gestão, registrar o escopo Docker e disponibilizar o protótipo atual com Docker Compose.~~ [Histórico](atualizacoes/000a-preparacao-e-docker.md)

## Sequência de desenvolvimento

- [x] ~~**01. Fundação Laravel** — Criar a aplicação Laravel com PHP 8.3+, Blade, Tailwind CSS, Alpine.js e Vite; configurar ambiente local, SQLite de desenvolvimento e documentação de execução. Adaptar `Dockerfile` e `docker-compose.yml` para que a aplicação Laravel rode via Docker Compose com os serviços necessários.~~ [Histórico](atualizacoes/001-fundacao-laravel.md)
- [x] ~~**02. Dados e isolamento por organização** — Criar migrations, models, relacionamentos, enums, escopos por `organization_id`, factories e seeders. Incluir as entidades do escopo atual e dados fictícios do primeiro cliente/evento.~~ [Histórico](atualizacoes/002-modelagem-e-isolamento.md)
- [x] ~~**03. Acesso administrativo** — Implementar login de administradores, papéis `owner`/`admin`, autorização por Policies e testes de isolamento entre organizações. Referência: **Stack e arquitetura**, **Painel administrativo (login)**.~~ [Histórico](atualizacoes/003-acesso-administrativo.md)
- [x] ~~**04. Evento público** — Implementar landing pública do evento com dados do banco, programação, valores e navegação para inscrição. Referência: **Área pública (sem login)**, **Design**.~~ [Histórico](atualizacoes/004-evento-publico.md)
- [x] ~~**05. Inscrição pública** — Implementar formulário e regras de inscrição, incluindo validações de idade, responsáveis, consentimentos e cuidados com dados sensíveis. Referência: **Área pública (sem login)**, **Proteção de menores e dados (LGPD)**.~~ [Histórico](atualizacoes/005-inscricao-publica.md)
- [ ] **05B. Remédio de uso contínuo** — Perguntar na etapa de perfil e saúde se o participante usa remédio de uso contínuo e qual, quando aplicável; proteger a resposta, exibi-la apenas ao admin e apagá-la na anonimização. Origem: pedido do usuário em 2026-12-01. [Registro](atualizacoes/005b-medicacao-continua.md).
- [x] ~~**06. Acompanhamento e pagamentos manuais** — Permitir consulta da inscrição e tratar pagamentos, isenções e estados previstos no escopo, sem gateway online. Referência: **Área pública (sem login)**, **Painel administrativo (login)**.~~ [Histórico](atualizacoes/006-acompanhamento-pagamentos.md)
  - [x] ~~Ao implementar comprovantes, armazená-los em disco privado e ampliar `registrations:anonymize` para excluí-los no prazo de guarda. Origem: decisão de proteção de dados da atualização 05.~~
- [ ] **06A. Publicação inicial no Dokploy** — Configurar o projeto Vaga.io já existente na VPS, PostgreSQL, variáveis de produção, armazenamento persistente, domínio HTTPS e implantação do código. Origem: pedido do usuário após a conclusão da atualização 06.
  - [x] ~~Preparar o Laravel para o proxy HTTPS do Dokploy e adicionar verificação de saúde à imagem Docker.~~
  - [ ] Configurar e publicar a aplicação e o banco no Dokploy. O usuário assumiu esta parte em 2026-11-30.
- [ ] **06B. Recuperação do acompanhamento e telefone opcional** — Perguntar se o participante possui telefone e dispensá-lo quando não tiver; permitir consultar a inscrição com telefone de qualquer responsável; oferecer “Perdi meu código” e gerar outro código pelo telefone cadastrado, invalidando o anterior. Origem: pedido do usuário em 2026-12-01. [Registro](atualizacoes/006b-recuperacao-e-telefone-opcional.md).
- [ ] **07. Operação administrativa** — Gerir eventos, inscrições e demais ações operacionais exigidas no painel, com auditoria das mudanças sensíveis. Referência: **Painel administrativo (login)**, **Modelagem (migrations)**.
  - [x] ~~Permitir que administradores criem e gerenciem contas individuais de outros administradores da própria organização. Origem: pedido do usuário em 2026-11-30; requisito já previsto em **Painel administrativo (login) → Usuários** de `CONSTRUCAO.md`.~~ [Histórico](atualizacoes/007-operacao-administrativa.md)
  - [x] ~~Criar e editar eventos no painel com programação geral, horários, prazos, valores, WhatsApp, upload de arte e publicação. O primeiro evento é o [Retiro de Carnaval 2027](REFERENCIA-RETIRO-2027.md). Origem: pedido do usuário em 2026-11-30 e requisito de **Eventos** em `CONSTRUCAO.md`.~~ [Histórico](atualizacoes/007-operacao-administrativa.md)
  - [ ] Permitir que o admin marque a entrada no grupo de WhatsApp, filtre quem ainda não entrou e veja esse total no painel. Origem: pedido do usuário em 2026-12-01 e seção **Painel administrativo (login)** de `CONSTRUCAO.md`.
  - [ ] Tornar inscrições fáceis de reencontrar após mudanças de grupo: busca global por nome ou código, resumo explícito dos filtros e páginas, aviso após confirmar a entrada e tutorial curto no painel. Origem: investigação de três inscrições em produção e pedido do usuário em 2026-12-07. [Registro](atualizacoes/007-operacao-administrativa.md).
  - [ ] Permitir carregar separadamente a imagem da camiseta e a tabela de medidas na edição do evento, exibindo ambas na escolha do tamanho. Origem: pedido do usuário em 2026-12-01.
  - [ ] Permitir três tabelas de medidas independentes por evento (infantil, adulto e baby look), mantendo a tabela já enviada como infantil. Origem: pedido do usuário em 2026-12-01.
  - [ ] Permitir ativar e desativar, por evento, cada uma das três fotos da inscrição (atual, de criança e com a família). Origem: pedido urgente do usuário em 2026-12-01.
  - [ ] Impedir reenvio da mesma inscrição ativa e permitir cancelar duplicatas no painel, preservando histórico e vinculando a inscrição mantida. Origem: pedido do usuário em 2026-12-05. [Registro](atualizacoes/007-operacao-administrativa.md).
  - [ ] Permitir exceção individual à idade mínima por código de uso único, restrito ao evento e à idade autorizada, com justificativa e validade de 30 minutos, 1 hora ou 1 dia; orientar Lilian com tutorial no painel. Origem: pedido do usuário em 2026-12-29. [Registro](atualizacoes/007-operacao-administrativa.md).
- [ ] **08. Camisetas, patrocinadores e relatórios** — Entregar esses fluxos e suas verificações conforme o documento de construção. Referência: **Modelagem (migrations)**, **Painel administrativo (login)**.
  - [ ] Permitir cadastrar tamanhos de camiseta da organização antes de liberar pedidos no primeiro retiro. Os tamanhos infantis 02 a 16 e adultos P, M, G e GG foram cadastrados em produção a pedido do usuário em 2026-12-01. Origem: referência do evento enviada em 2026-11-30.
  - [ ] Classificar tamanhos como infantis ou adultos e oferecer baby look apenas nos tamanhos adultos, na inscrição e no pedido avulso. Cadastrar P, M, G e GG e anexar as tabelas normal e baby look ao primeiro retiro. Origem: artes e tamanhos enviados pelo usuário em 2026-12-01.
  - [ ] Incluir Infantil como terceiro modelo de camiseta, exclusivo para os tamanhos 02 a 16; Normal e Baby look usam apenas P, M, G e GG. Mostrar o modelo correto na confirmação e no painel. Origem: correção do usuário com foto do formulário em 2026-12-01.
  - [ ] Criar painel de pedidos de camiseta com filtros, resumo por tamanho, gestão de pagamento e comprovante privado. Origem: pedido do usuário em 2026-12-01 e seção **Painel administrativo (login)** de `CONSTRUCAO.md`.
  - [ ] Permitir pedido apenas de camiseta na área pública, com tamanho, modelo, quantidade, valor e aceite de privacidade. Origem: pedido do usuário em 2026-12-01.
  - [ ] Implementar patrocinadores e relatórios exportáveis previstos para a etapa 08.
  - [ ] Criar no painel exportação em Excel e PDF de inscrições pagas, não pagas e todas; camisetas pagas, não pagas e todas com modelos e tamanhos; e inscritos que usam medicamento com o nome informado. Permitir filtrar por evento e ordenar por nome ou data da inscrição. Origem: pedido do usuário em 2026-12-05. [Registro](atualizacoes/008-camisetas-patrocinadores-relatorios.md).
  - [ ] Gravar e guardar no projeto um tutorial lento e legendado do menu Relatórios, cobrindo cada lista, filtros, ordenação, formatos e download. Origem: pedido do usuário em 2026-12-05. [Tutorial](../tutoriais/relatorios/roteiro.md).
- [ ] **09. PWA, acabamento e entrega** — Tornar a aplicação instalável, concluir a interface responsiva, revisar testes, documentação e entregáveis. Referência: **PWA instalável**, **Design**, **Entregáveis**.
  - [ ] Entregar PWA instalável com manifesto, ícones, service worker, página offline e instrução alternativa para iOS. Origem: urgência indicada pelo usuário em 2026-12-01.
  - [x] ~~Aplicar a paleta do cartaz conceito ao app e divulgar o primeiro retiro com uma composição do padrão visual e dados corretos. Origem: pedido do usuário em 2026-11-30.~~ [Histórico](atualizacoes/007-operacao-administrativa.md)
  - [ ] Substituir a composição do Retiro de Carnaval 2027 pela arte oficial quando a cliente enviar o arquivo corrigido. Origem: divergências de nome, data e local no cartaz conceito recebido em 2026-11-30.

## Fora da implementação atual

Os itens da seção **Preparado para o futuro (não implementar agora)** de `CONSTRUCAO.md` permanecem como referência para evolução posterior. Não os marque como pendentes da v1 sem decisão explícita.

## Regra de conclusão

Uma etapa só é encerrada quando o usuário disser que ela foi concluída. Nesse momento, riscar apenas os itens realmente entregues, registrar a etapa em `atualizacoes/` e atualizar `STATUS.md`. Se uma etapa for parcial, divida sua linha em itens concluídos e pendentes antes de riscá-los.
