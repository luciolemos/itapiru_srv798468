# Contribuição

## Escopo

Mantenha cada alteração focada em uma área funcional: conteúdo público, conta,
solicitações, CRUD administrativo, interface ou documentação. Não reverta
alterações não relacionadas já presentes no diretório de trabalho.

## Ambiente e segurança

- Nunca versione `.env`, bancos SQLite, uploads de usuários ou segredos.
- Use `APP_ENV=development` apenas em instância local isolada. A instalação
  publicada usa `APP_ENV=production`.
- Testes e Playwright usam bancos SQLite temporários; não aponte `APP_DB_PATH`
  para `var/data/itapiru.sqlite` durante validações.

## Validação

Execute os checks aplicáveis antes de propor uma alteração:

```bash
php vendor/phpunit/phpunit/phpunit
php vendor/phpstan/phpstan/phpstan
php vendor/squizlabs/php_codesniffer/bin/phpcs
npm run test:visual
```

Para mudanças de interface, nunca atualize snapshots às cegas. Revise os
artefatos `expected`, `actual` e `diff` em `test-results/`; somente então use
`npm run test:visual:update` e repita a suíte sem essa opção.

## Convenções

- Preserve grupos, subgrupos e cards como conteúdo administrável pela interface.
- Trate `Interno`, `Externo` e `Sistema` como categorias visuais, não como ACL.
- Para acesso restrito, use a visibilidade persistida de grupos e valide também
  a rota direta, não apenas o menu.
- Siga PSR-12 no PHP e mantenha links e textos em português revisados.
