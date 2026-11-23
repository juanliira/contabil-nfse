up:
	docker compose up -d --build

down:
	docker compose down

softRestart:
	docker compose down && docker compose up -d

phpShell:
	docker compose exec app bash

# -----------------
# LARAVEL SETUP
# -----------------
install:
	docker compose exec app composer install
	docker compose exec app php artisan key:generate
	docker compose exec app php artisan midia:preparar
	docker compose exec app php artisan migrate:fresh --seed
	make migrateTestDb
	make cacheClear

update:
	docker compose exec app composer install
	docker compose exec app php artisan migrate
	make migrateTestDb

# -----------------
# DATABASE
# -----------------
migration:
	docker compose exec app php artisan make:migration

migrate:
	docker compose exec app php artisan migrate

migrateFresh:
	docker compose exec app php artisan migrate:fresh

migrateRollback:
	docker compose exec app php artisan migrate:rollback

seed:
	docker compose exec app php artisan db:seed

# Postgres dedicado à suíte de testes (RB8, Tarefa 0) — isolado do de dev acima.
# `Tests\Concerns\UsaPostgresDeTeste` também migra sozinho se detectar o schema
# vazio, mas rodar isto de propósito depois de uma migration nova é mais rápido.
migrateTestDb:
	docker compose exec app php artisan migrate --database=pgsql_testing --force

migrateTestDbFresh:
	docker compose exec app php artisan migrate:fresh --database=pgsql_testing --force

queueWork:
	docker compose exec app php artisan queue:work

# -----------------
# TESTS
# -----------------
test:
	docker compose exec -eXDEBUG_MODE=off app php artisan test --no-coverage

lint:
	docker compose exec app ./vendor/bin/pint

# Conta demo pronta para a suíte e2e do web/ (o Playwright já chama sozinho).
e2ePreparar:
	docker compose exec app php artisan e2e:preparar

testCoverage:
	docker compose exec -eXDEBUG_MODE=off app php artisan test --coverage --coverage-html=storage/coverage

# -----------------
# CACHE MANAGEMENT
# -----------------
cacheClear:
	docker compose exec app php artisan cache:clear
	docker compose exec app php artisan config:clear
	docker compose exec app php artisan route:clear
	docker compose exec app php artisan view:clear
