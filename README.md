# Vaga.io

SaaS de gestão de eventos e inscrições para organizações. A aplicação está sendo reconstruída em Laravel 13, Blade, Tailwind CSS e Alpine.js. A interface usa português do Brasil e o nome exibido vem de `APP_NAME`.

O acompanhamento das sprints fica em [gestao/STATUS.md](gestao/STATUS.md) e [gestao/PLANO.md](gestao/PLANO.md). Os requisitos de origem estão em [CONSTRUCAO.md](CONSTRUCAO.md).

## Estado atual

As atualizações 01 e 02 criam a fundação Laravel e a modelagem: aplicação servida por Docker Compose, PostgreSQL, migrations, isolamento por organização, factories e seeders. A página inicial é provisória. Inscrição pública, login administrativo, pagamentos manuais e PWA serão implementados nas próximas etapas do plano.

O [protótipo estático anterior](index.html) e seu [tutorial com vídeo](docs/TUTORIAL.md) permanecem como referência visual e funcional. Ele usa dados no navegador e não compartilha dados com o Laravel.

## Executar com Docker Compose

Requisitos: Docker e Docker Compose.

```bash
cp .env.example .env
docker compose up --build -d
docker compose exec app php artisan migrate --seed
```

Acesse `http://localhost:8082`. O primeiro início gera `APP_KEY` no `.env` local. O PostgreSQL e os arquivos privados ficam em volumes Docker. Para mudar a porta, edite `VAGA_PORT` no `.env`. Para parar sem apagar os dados: `docker compose down`.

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
php artisan serve
```

Para desenvolvimento do CSS e JavaScript, execute `npm run dev` em outro terminal. O teste local usa SQLite; o Compose sobrescreve a conexão para PostgreSQL.

## Dados de demonstração

O seeder cria a organização **Grupo de Oração Bom Pastor – RCC**, o evento **Retiro de Carnaval 2027** (05 a 09/02/2027), duas janelas de pagamento, seis tamanhos de camiseta, 25 inscrições fictícias, pagamentos variados, isenções, pedidos de camiseta, dois patrocinadores e avatares genéricos privados.

As três contas administrativas iniciais são:

| Papel | E-mail |
| --- | --- |
| Owner | `owner@bompastor.test` |
| Admin | `admin1@bompastor.test` |
| Admin | `admin2@bompastor.test` |

A senha de desenvolvimento é `desenvolvimento123`, configurável por `SEED_ADMIN_PASSWORD`. Não use essa senha em produção. O login administrativo será criado na atualização 03.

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
