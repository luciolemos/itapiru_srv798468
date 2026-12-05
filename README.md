# Itapiru

O Itapiru é um painel de links operacionais. Administradores organizam cards por
grupos e subgrupos diretamente pela interface, sem editar arquivos em produção.
O menu suporta dois níveis e centraliza os sistemas de interesse de cada seção
da OM.

- Nível 1 do menu: Grupo (Menu)
- Nível 2 do menu: Subgrupo (Submenu)
- Conteúdo final: cards vinculados ao subgrupo

Depois que grupos e subgrupos são criados, o administrador mantém os cards de
cada subgrupo pela interface. Slugs são únicos e podem ser renomeados; cards
têm ID próprio e podem ser movidos entre subgrupos com validação de consistência.

## Acesso publicado

A instalação atualmente publicada nesta VPS está em
[https://srv798468.hstgr.cloud/itapiru/](https://srv798468.hstgr.cloud/itapiru/).
Ela usa `APP_ENV=production`, mesmo quando o código é mantido por SSH neste
mesmo servidor. O valor representa a exposição pública da aplicação, não a
forma como o desenvolvimento é realizado.

## Sumário

1. [Acesso publicado](#acesso-publicado)
2. [O que a aplicação faz](#o-que-a-aplicação-faz)
3. [Endpoints principais](#endpoints-principais)
4. [Menu em 2 níveis](#menu-em-2-níveis)
5. [Stack e persistência](#stack-e-persistência)
6. [Modelo de dados](#modelo-de-dados-resumo)
7. [Organização do código](#organização-do-código)
8. [Comportamento dos CRUDs](#comportamento-dos-cruds)
9. [Segurança do admin](#segurança-do-admin)
10. [Seed e bootstrap](#seed-e-bootstrap)
11. [Execução local](#execução-local)
12. [Docker local](#docker-local)
13. [Configuração de ambiente](#configuração-de-ambiente)
14. [Execução e testes](#execução-e-testes)
15. [Operação do banco](#operação-do-banco)
16. [Troubleshooting rápido](#troubleshooting-rápido)
17. [Solicitações e notificações](#solicitações-e-notificações)
18. [Planejamento do Deskhelper](#planejamento-do-deskhelper)

## O que a aplicação faz

- Exibe um painel público em `/itapiru`.
- Monta o menu lateral com hierarquia de 2 níveis (grupos e subgrupos).
- Exibe cards da seção ativa (`/itapiru/{subgroup_slug}`).
- Permite CRUD completo no admin para grupos, subgrupos e cards.
- Mantém integridade dos vínculos no banco para evitar inconsistências.
- Permite renomear slugs de grupos e subgrupos sem perder o vínculo estrutural.
- Oferece guias operacionais no menu `Documentação` e solicitações públicas de cards.

## Endpoints principais

### Público

- `/itapiru`
- `/itapiru/{subgroup_slug}`
- `/itapiru/readme`
- `/itapiru/readme-seed`
- `/itapiru/readme-sqlite`
- `/itapiru/guardiao`
- `/itapiru/faq`
- `/itapiru/contato`
- `/itapiru/solicitar-card`

### Administração

- `/itapiru/login`
- `/itapiru/admin?entity=groups`
- `/itapiru/admin?entity=subgroups`
- `/itapiru/admin?entity=cards`
- `/itapiru/admin?entity=requests`

## Menu em 2 níveis

O sidebar é montado a partir de `groups` + `sections`.

- Criou um grupo: ele aparece no nível 1.
- Criou um subgrupo nesse grupo: ele aparece no nível 2 dentro do grupo.
- Renomeou slug de grupo: os subgrupos continuam vinculados e aparecem no grupo renomeado.
- A ordenação segue `sort_order`, com fallback por nome/slug.

## Stack e persistência

- PHP 8+
- Slim Framework 4
- Twig
- SQLite (`var/data/itapiru.sqlite`)

## Modelo de dados (resumo)

- `groups`: grupos do nível 1 (`slug`, `label`, `sort_order`, `visibility`)
- `sections`: subgrupos do nível 2 (`slug`, `label`, `description`, `group_id`, `sort_order`)
- `cards`: cards vinculados ao subgrupo (`section_slug`, link, metadados visuais, categoria e abertura em nova aba)
- `admins`: autenticação do painel

Regras de integridade:

- `groups.slug` único
- `groups.label` único case-insensitive (`uq_groups_label_nocase`)
- subgrupo só é criado/atualizado com grupo existente
- não exclui grupo com subgrupos
- não exclui subgrupo com cards
- grupos com `visibility=admin` não são exibidos nem acessíveis a visitantes

`Interno`, `Externo` e `Sistema` são categorias visuais do card. Elas não
controlam o acesso. Já o campo “Abrir em nova aba?” define apenas se o link usa
uma nova aba do navegador.

## Organização do código

- `app/routes.php`: composição da aplicação, helpers compartilhados, admin e rota de subgrupo.
- `app/routes/public.php`: home, documentação, FAQ, contato e solicitação pública.
- `app/routes/auth.php`, `account.php`, `card-requests.php` e `admin-crud.php`: áreas especializadas.
- `templates/components/dashboard-sidebar.twig`: sidebar compartilhada.
- `public/assets/js/subgroup-cascade.js`: selects dependentes de grupo e subgrupo.

## Comportamento dos CRUDs

### Grupos

- Create: `POST /itapiru/admin/groups/create`
- Update: `POST /itapiru/admin/groups/update`
- Delete: `POST /itapiru/admin/groups/delete`

Regras importantes:

- Renomear slug de grupo povoado é suportado.
- Se o slug destino já existir, o backend faz merge seguro de vínculos.

### Subgrupos

- Create: `POST /itapiru/admin/sections/create`
- Update: `POST /itapiru/admin/sections/update`
- Delete: `POST /itapiru/admin/sections/delete`

Regras importantes:

- Subgrupo sempre pertence a um grupo válido.
- Renomear slug de subgrupo atualiza os cards vinculados automaticamente.

### Cards

- Create: `POST /itapiru/admin/cards/create`
- Update: `POST /itapiru/admin/cards/update`
- Delete: `POST /itapiru/admin/cards/delete`

Regras importantes:

- No formulário, o select de subgrupo depende do grupo selecionado.
- A UI exibe apenas subgrupos do grupo escolhido.
- O backend valida a combinação grupo + subgrupo.
- Se houver combinação cruzada, o salvamento é bloqueado.

## Segurança do admin

- CSRF obrigatório em todos os `POST`.
- Guardas por origem de formulário (`_form`) para evitar envio em rota errada.
- Throttle de login com bloqueio temporário após tentativas inválidas.

## Seed e bootstrap

- Seed inicial: `app/content/dashboard.php`
- Seed executa apenas em banco novo.
- Bootstrap aplica migrações e consolidação para manter unicidade de grupos.

## Execução local

```bash
cd /var/www/itapiru
cp .env.example .env
composer install
composer start
```

Esse comando inicia o servidor embutido somente para desenvolvimento local em
`http://127.0.0.1:8080/`. Ele não publica a aplicação na internet e não é o
processo usado pela VPS atual.

Nesse servidor local, as rotas são atendidas na raiz: `/`, `/login` e `/admin`.
Na instalação publicada em subdiretório, elas são `/itapiru`,
`/itapiru/login` e `/itapiru/admin`.

## Docker local

O Docker de desenvolvimento usa PHP 8.4, `mbstring` e `pdo_sqlite`.

```bash
cd /var/www/itapiru
docker compose run --rm slim composer install
docker compose up --build
```

Ao executar o Docker localmente, a aplicação ficará disponível em
`http://127.0.0.1:8080/`. O diretório do projeto, incluindo `var/data/`, é
montado no container; os dados SQLite locais permanecem no host. Para encerrar,
use `docker compose down`.

## Configuração de ambiente

Copie `.env.example` para `.env` apenas em uma instalação local ou nova. Não
substitua o `.env` da VPS publicada por esse arquivo de exemplo.

- `APP_ENV=development` é apropriado somente para uma instância local isolada.
  No servidor publicado use `APP_ENV=production`, que desabilita a exibição de
  detalhes internos de erro.
- `APP_BASE_PATH` pode ficar vazio: a aplicação detecta `/itapiru` quando está
  publicada nesse subdiretório. Defina-o apenas quando essa detecção não for
  aplicável.
- `APP_DB_PATH` é opcional. Vazio usa `var/data/itapiru.sqlite`; informe um
  caminho absoluto apenas quando o banco estiver em outro local.
- `ADMIN_USER` e `ADMIN_PASS` definem somente o administrador criado no
  primeiro bootstrap de um banco novo. Em produção, ambos são obrigatórios
  nesse momento e `ADMIN_PASS` deve ter pelo menos 12 caracteres; não alteram
  uma conta já criada.
- O formulário `/contato` exige `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`,
  `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` e `MAIL_TO_ADDRESS`.
  A mensagem só é confirmada após a aceitação pelo SMTP; o e-mail do remetente
  é configurado como resposta (`Reply-To`).

### Avatares padrão

As opções da tela `Admin > Conta` são carregadas automaticamente dos arquivos
PNG, JPG, JPEG e WEBP na raiz de `public/assets/img/avatar/`. Para adicionar um
novo avatar padrão, copie a imagem para esse diretório; `uploads/` é reservado
para fotos enviadas pelos usuários e não aparece na lista de opções padrão.

### Guardião flutuante

O Guardião abre a FAQ ao tocar na imagem. Use a alça com setas para movê-lo e
o botão de recolher/expandir; o estado e a posição são mantidos no navegador.
Nas telas administrativas, de solicitação e em telas de até `820px`, ele inicia
recolhido para não cobrir ações do formulário ou conteúdo.

### Deploy seguro na VPS atual

Nesta VPS, `.env` não faz parte do Git. A fonte protegida fica em
`/var/www/.itapiru-config/itapiru.env`, fora do diretório de checkout. Após cada
deploy que atualize o repositório, execute:

```bash
cd /var/www/itapiru
./scripts/restore-env.sh
```

Configure esse comando como etapa posterior ao checkout no mecanismo de deploy.
Ele recria `.env` com permissão `640` e propriedade `luciolemos:www-data`, sem
exibir os valores. Antes do primeiro deploy, confirme que a fonte externa existe;
o script interrompe a operação se ela estiver ausente em vez de iniciar o sistema
sem configuração. Para outro servidor, use o procedimento de migração do banco
e crie uma fonte de ambiente própria naquele host.

## Execução e testes

Instale as dependências PHP e JavaScript antes dos testes:

```bash
composer install
npm ci
```

Validações estáticas:

```bash
composer validate --no-check-publish
php vendor/phpstan/phpstan/phpstan analyse --configuration phpstan.neon.dist --no-progress
php vendor/squizlabs/php_codesniffer/bin/phpcs --standard=phpcs.xml --extensions=php -n src app tests
```

Testes PHP:

```bash
php vendor/phpunit/phpunit/phpunit --configuration phpunit.xml
```

Os testes PHP usam `APP_BASE_PATH=/itapiru` para validar as URLs publicadas e
criam um SQLite temporário exclusivo em `/tmp`. O banco em `var/data/` não é
aberto nem alterado pela suíte.

Testes visuais:

```bash
npx playwright install chromium
npm run test:visual
```

O Playwright inicia automaticamente `composer run start:visual` em
`http://127.0.0.1:8080/itapiru/`. Esse servidor usa `APP_ENV=test`,
`APP_BASE_PATH=/itapiru` e um SQLite temporário exclusivo em `/tmp`; portanto,
as specs exercitam o mesmo prefixo da instalação publicada sem ler ou alterar
`var/data/itapiru.sqlite`.

Para iniciar essa instância manualmente, execute `composer run start:visual`.
Use `npm run test:visual:smoke` para a verificação rápida da navegação e da
sidebar. O processo encerra com um sinal gracioso e remove o banco temporário.

Atualize snapshots somente após comparar visualmente os arquivos `expected`,
`actual` e `diff` produzidos em `test-results/`. Para uma mudança aprovada no
dashboard, use `npm run test:visual:update` e execute novamente
`npm run test:visual` sem essa opção.

## Operação do banco

- Banco: `var/data/itapiru.sqlite`
- Guia operacional e migração: [docs/sqlite-operacao.md](docs/sqlite-operacao.md)

## Troubleshooting rápido

- **Rename de slug criou grupo novo**: conferir rota de update e recarregar admin com `Ctrl+F5`.
- **Não exclui subgrupo**: verificar cards vinculados.
- **Sidebar não refletiu criação**: validar persistência em `groups`/`sections` e recarregar página.
- **Formulário inválido**: abrir a tela correta (novo/editar) e reenviar.

## Solicitações e notificações

- O histórico de solicitações é cumulativo: registros com status `pending`, `approved` e `rejected` permanecem salvos e não são apagados ao aprovar/rejeitar.
- O sino da topbar do admin exibe apenas as pendências mais recentes, com `LIMIT 5`.
- O contador do sino reflete o total real de solicitações pendentes no banco.

## Planejamento do Deskhelper

Os artefatos iniciais do `deskhelper` foram registrados em:

- [docs/deskhelper-mvp.md](/var/www/itapiru/docs/deskhelper-mvp.md)
- [docs/deskhelper-schema.sql](/var/www/itapiru/docs/deskhelper-schema.sql)
- [docs/deskhelper-backlog.md](/var/www/itapiru/docs/deskhelper-backlog.md)
- [docs/deskhelper-telas.md](/var/www/itapiru/docs/deskhelper-telas.md)
