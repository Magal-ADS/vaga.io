# Vaga.io

SaaS de gestão de eventos e inscrições para organizações. A aplicação está sendo reconstruída em Laravel 13, Blade, Tailwind CSS e Alpine.js. A interface usa português do Brasil e o nome exibido vem de `APP_NAME`.

O acompanhamento das sprints fica em [gestao/STATUS.md](gestao/STATUS.md) e [gestao/PLANO.md](gestao/PLANO.md). Os requisitos de origem estão em [CONSTRUCAO.md](CONSTRUCAO.md).

## Estado atual

As atualizações 01 a 06 entregaram a fundação Laravel, a modelagem, o login administrativo, a página pública do evento, a inscrição online, a consulta por código e telefone e a operação manual de pagamentos e isenções. A etapa 07 entregou a gestão de contas administrativas e eventos; os recortes de grupo, camisetas e PWA foram publicados no Dokploy e aguardam o aceite do usuário. Consulte [o estado das entregas](gestao/STATUS.md).

O [protótipo estático anterior](index.html) e seu [tutorial com vídeo](docs/TUTORIAL.md) permanecem como referência visual e funcional. Ele usa dados no navegador e não compartilha dados com o Laravel.

## Executar com Docker Compose

Requisitos: Docker e Docker Compose.

```bash
cp .env.example .env
docker compose up --build -d
docker compose exec app php artisan migrate --seed
```

Acesse `http://localhost:8082`. O primeiro início gera `APP_KEY` no `.env` local. O PostgreSQL e os arquivos privados ficam em volumes Docker. Para mudar a porta, edite `VAGA_PORT` no `.env`. Para parar sem apagar os dados: `docker compose down`.

O evento de demonstração está em `http://localhost:8082/e/retiro-de-carnaval-2027`. A página exibe programação, valores e prazos cadastrados. **Inscrever-se** abre o formulário público em seis etapas; ao enviar, a pré-inscrição fica em espera e recebe um código de acompanhamento. A vaga é garantida quando a organização confirma o pagamento da inscrição ou autoriza uma isenção. Fotos são obrigatórias (JPG, PNG ou WebP, até 5 MB cada) e ficam no disco privado. Nenhum pagamento online é realizado nesta etapa. O botão do grupo de WhatsApp só abre um convite quando um link válido estiver cadastrado no evento. Arte e logo oficiais são mostrados quando arquivos públicos forem cadastrados; até lá, a página usa uma ilustração decorativa.

Para outras organizações, use `/o/{slug-da-organizacao}` para a lista e `/o/{slug-da-organizacao}/e/{slug-do-evento}` para a landing. Esse endereço mantém os eventos isolados mesmo quando organizações diferentes usam o mesmo slug. `/e/{slug}` continua como atalho para a primeira organização ativa.

Para revisar a inscrição, use `/e/retiro-de-carnaval-2027/inscricao`. A data de nascimento é digitada em `dd/mm/aaaa`. O formulário pergunta se o participante possui telefone; se não possuir, o número fica dispensado e o contato de um responsável pode ser usado no acompanhamento. Na etapa de saúde, pergunta se usa remédio de uso contínuo e exige indicar qual quando a resposta é “Sim”; a informação é criptografada e aparece somente no painel administrativo. O formulário registra as fotos solicitadas pelo evento em disco privado, aceites de privacidade e, quando aplicável, autorização dos responsáveis e pedido de camiseta. A confirmação mostra um código de oito caracteres com botão para copiar e liga à consulta em `/e/retiro-de-carnaval-2027/acompanhar`, que exige também um dos telefones cadastrados. Códigos antigos continuam válidos até que a pessoa use **Perdi meu código de acompanhamento**; nesse caso, o novo código substitui o anterior. No painel administrativo, o detalhe da inscrição permite registrar pagamento ou isenção, anexar comprovante privado e consultar o histórico da operação; a data do pagamento também usa `dd/mm/aaaa`. A lista de isenções e a de contatos de emergência têm páginas próprias. O comando `docker compose exec app php artisan registrations:anonymize ID_DO_EVENTO --dry-run` mostra quantas inscrições passaram do prazo de guarda padrão de 365 dias após o evento; sem `--dry-run`, anonimiza os dados pessoais e exclui fotos, comprovantes e informações de saúde. Use `--days=N` para outro prazo.

O login administrativo fica em `http://localhost:8082/admin/login`. Depois de alterar `SEED_OWNER_EMAIL` ou `SEED_OWNER_PASSWORD_HASH` no `.env`, execute `docker compose exec app php artisan db:seed` para atualizar a conta owner inicial.

O banco do Compose é PostgreSQL 17. Altere `VAGA_DB_PASSWORD` no `.env` antes de disponibilizar a aplicação fora da máquina local. O banco não publica porta no host.

## Executar localmente

Requisitos: PHP 8.3+, Composer, Node.js e extensão SQLite para PHP.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm ci
npm run build
php artisan storage:link
php -d upload_max_filesize=5M -d post_max_size=20M artisan serve
```

Para desenvolvimento do CSS e JavaScript, execute `npm run dev` em outro terminal. O teste local usa SQLite; o Compose sobrescreve a conexão para PostgreSQL.

## Dados de demonstração

O seeder cria a organização **Grupo de Oração Bom Pastor – RCC**, o evento **Retiro de Carnaval 2027** (05 a 09/02/2027), duas janelas de pagamento, seis tamanhos de camiseta, 25 inscrições fictícias, pagamentos variados, isenções, pedidos de camiseta, dois patrocinadores e avatares genéricos privados.

As três contas administrativas iniciais são:

| Papel | E-mail |
| --- | --- |
| Owner | `SEED_OWNER_EMAIL` do `.env` (ou `owner@bompastor.test` se vazio) |
| Admin | `admin1@bompastor.test` |
| Admin | `admin2@bompastor.test` |

A senha de desenvolvimento para as contas padrão é `desenvolvimento123`, configurável por `SEED_ADMIN_PASSWORD`. A conta owner pode receber outra senha por `SEED_OWNER_PASSWORD_HASH`. Gere o hash com `php artisan admin:hash-password` (ou `docker compose exec app php artisan admin:hash-password`) e coloque o resultado entre aspas simples no `.env`. O comando lê a senha sem mostrá-la no terminal. Não use a senha padrão em produção.

O acesso exige uma organização ativa. Com uma só organização no banco, ela é selecionada automaticamente na tela de login; com várias, o administrador informa o identificador da sua organização. As Policies limitam o acesso aos dados da organização autenticada.

Depois de entrar, use **Equipe** (`/admin/users`) para criar contas individuais de administradores da mesma organização. Cada conta recebe seu próprio e-mail e senha, com pelo menos 8 caracteres. A tela também permite editar, desativar e reativar acessos. A conta `owner` não pode ser desativada; só o próprio titular pode alterar seus dados. O sistema ainda não envia convites por e-mail, então a senha inicial precisa ser informada diretamente à pessoa.

Em **Eventos** (`/admin/events`), administradores podem criar e editar a página pública de cada evento: descrição, datas, local, valores, programação geral e horários, prazos e formas de pagamento, convite do WhatsApp, arte JPG/PNG/WebP, imagem da camiseta, tabelas de medidas infantil, adulto e baby look, e estado de publicação e inscrições. As cinco imagens são independentes, aceitam JPG/PNG/WebP até 5 MB e ficam no volume público de `storage`. A tabela de medidas já cadastrada permanece como infantil. A arte aparece na página e no cartão do evento; as imagens da camiseta e das medidas aparecem na página do evento, na inscrição e no pedido avulso. O endereço público é gerado na criação e permanece estável quando o título muda. Eventos com inscrições, pedidos de camiseta ou patrocinadores não podem ser excluídos; despublique-os quando necessário.
Na edição do evento, o admin também escolhe, separadamente, se a inscrição exige foto atual, foto de criança e foto com a família. As três vêm ativadas por padrão, inclusive nos eventos já cadastrados. Ao desativar uma, ela deixa de aparecer e de ser exigida na inscrição; se todas forem desativadas, o formulário pula a etapa de fotos. Fotos recebidas anteriormente continuam privadas e vinculadas às respectivas inscrições.
No Retiro de Carnaval 2027, a página pública usa uma composição provisória com o padrão do cartaz conceito e os dados corretos enquanto não houver arte oficial. O primeiro upload de imagem pelo painel substitui essa composição automaticamente.

Em **Camisetas** (`/admin/shirts`), o painel mostra pedidos feitos com inscrição e pedidos avulsos, filtros por evento, tamanho, pagamento e origem, e totais por tamanho. **Gerenciar tamanhos** permite cadastrar, editar, arquivar e reativar tamanhos, classificando cada um como infantil ou adulto; pedidos antigos mantêm seu tamanho. O modelo Infantil aceita apenas tamanhos infantis; Normal e Baby look aceitam apenas tamanhos adultos. Em pedidos avulsos, o admin registra o pagamento e anexa um comprovante privado, que pode visualizar ou baixar. A página pública do evento oferece **Pedir apenas a camiseta** quando há tamanhos ativos e camisetas habilitadas; esse pedido não reserva vaga no retiro. O valor é calculado no servidor. Em **Inscrições**, o admin pode marcar quem entrou no grupo de WhatsApp e filtrar quem ainda não entrou.

Em **Inscrições**, a busca rápida por nome ou código consulta todas as páginas e também encontra inscrições canceladas, sem aplicar os filtros da listagem. O resumo mostra quantas inscrições aparecem, os filtros ativos e o intervalo da página; **Mostrar todas as ativas** limpa os filtros. Ao confirmar a entrada de alguém no grupo, o painel explica que a inscrição passou de **Ainda não entrou** para **Já entrou** e oferece um link para a lista correspondente. Um [vídeo curto com legendas](tutoriais/inscricoes/roteiro.md) demonstra esse fluxo no próprio painel.

### Inscrições repetidas

O formulário público impede uma nova inscrição ativa quando evento, data de nascimento, nome normalizado e ao menos um telefone de contato coincidem. Nesse caso, a pessoa deve usar **Perdi meu código** para acompanhar a inscrição existente. Irmãos com o mesmo telefone podem se inscrever separadamente. Inscrições canceladas não bloqueiam um novo envio.

Para corrigir uma duplicata antiga, abra **Inscrições**, confira as duas fichas e abra a que deve ser cancelada. Em **Cancelar inscrição duplicada**, informe o código da ficha que ficará ativa, escreva o motivo e confirme. Se a inscrição ou camiseta tiver pagamento recebido, resolva essa situação financeira antes de cancelar. A ficha cancelada permanece no histórico com o vínculo, motivo e administrador responsável; use o filtro **Canceladas** para encontrá-la. Ela deixa de compor participantes, camisetas e relatórios ativos. O cancelamento não apaga dados; a anonimização segue o prazo de guarda configurado. Uma instalação com código anterior precisa executar `php artisan migrate --force` antes de usar a função.

### Liberação excepcional de idade

No detalhe do evento, **Liberar idade** permite gerar um código para uma inscrição abaixo da idade mínima. O administrador informa a idade que a pessoa terá no início do evento, a justificativa e a validade de 30 minutos, 1 hora ou 1 dia. O código aparece uma única vez para envio à família; o banco guarda somente seu hash. Na inscrição pública, a família informa o código ao lado da data de nascimento e envia o formulário antes do vencimento. O código só funciona uma vez, para a idade escolhida e naquele evento. A idade mínima divulgada e a autorização dos responsáveis permanecem. Um código válido ainda não usado pode ser cancelado no painel. Há um [tutorial em vídeo com roteiro](tutoriais/liberacao-idade/roteiro.md) na página de liberação. Execute `php artisan migrate --force` no ambiente de implantação antes de usar a função.

O PWA usa `manifest.webmanifest`, ícones em `public/pwa-icons/` e `sw.js`. Em um navegador compatível e contexto seguro (HTTPS ou `localhost`), use **Instalar app** no cabeçalho quando aparecer; no iPhone ou iPad, abra no Safari e use **Compartilhar → Adicionar à Tela de Início**. O service worker guarda recursos estáticos e páginas públicas do evento para leitura offline; telas administrativas, inscrições, consultas, fotos e comprovantes não são armazenados no cache de páginas. Se a conexão falhar em uma dessas telas, aparece uma página offline. Em uma nova instalação no Dokploy, configure HTTPS, o volume público persistente de `storage` para as artes e execute `php artisan migrate --force` antes de usar os recursos novos. As migrations dos pedidos de camiseta, das opções de fotos, das tabelas de medidas e das categorias de tamanhos já foram aplicadas na produção atual.

## Estrutura

- `app/Models`, `app/Enums` e `app/Support`: entidades, estados e contexto da organização.
- `database/migrations`, `database/factories` e `database/seeders`: esquema e dados iniciais.
- `resources/views`, `resources/css` e `resources/js`: Blade, Tailwind e Alpine.
- `docker-compose.yml`, `Dockerfile` e `docker/`: execução em contêineres.
- `gestao/`: estado, plano e histórico das atualizações.

Para adicionar outra organização, use os models ou um seeder com `Organization::create(...)` e defina o contexto com `app(TenantContext::class)->set($organization)` antes de criar eventos e inscrições. Não há tela administrativa para isso ainda. O isolamento entre organizações exige contexto ativo; sem ele, os models da organização não retornam registros.

## Verificar

```bash
php artisan test
npm run build
docker compose ps
```
