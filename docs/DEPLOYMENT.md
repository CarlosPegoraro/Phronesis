# Operação
Siga README para local. Migrations são explícitas, nunca efeito colateral do start. Não executar migrate:fresh em banco a preservar. A estrutura nova não migra dados legados; não apontar para o banco antigo.
Serviços: PHP-FPM8.4, Nginx sem privilégios, PostgreSQL18, RedisAOF, queue, scheduler, Mailpit local e Vite opcional. Healthchecks app/web/banco/Redis. Volumes persistentes e app_storage para arquivos/sessões de arquivos. O padrão local usa imagens com código e assets compilados. compose.dev.yaml habilita bind mounts opcionais. Neste ambiente, Docker Desktop apresentou arquivos parciais/obsoletos em bind mounts; a execução padrão evita esse mecanismo.

## Produção/Traefik
E-mail transacional: seguir [configuração do Brevo](BREVO.md) para autenticar domínio, obter chave SMTP e ativar o mailer.
Nenhum deploy externo realizado.
Configure .env fora do Git: APP_KEY exclusiva, APP_DOMAIN real, APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true, SESSION_ENCRYPT=true, DB_PASSWORD forte, SMTP e TRUSTED_PROXIES explícitos.
Rede Traefik externa e resolvedor de certificado configurados pelo operador; nenhum domínio presumido.
~~~bash
docker compose --env-file .env -f docker/compose.prod.yaml build
docker compose --env-file .env -f docker/compose.prod.yaml up -d
docker compose --env-file .env -f docker/compose.prod.yaml exec app php artisan migrate --force
docker compose --env-file .env -f docker/compose.prod.yaml exec app php artisan db:seed --force
docker compose --env-file .env -f docker/compose.prod.yaml exec app php artisan optimize
~~~
Seed normal: áreas/documentos provisórios. Nunca DemoSeeder.
Build multi-stage com vendor sem dev e npm ci. APP_VERSION identifica imagem. Rollback de schema exige plano próprio.

## Backup
Pasta restrita fora da raiz pública:
~~~bash
mkdir -p backups
chmod 700 backups
docker compose exec -T database pg_dump -U phronesis -d phronesis -Fc > backups/phronesis.dump
docker compose exec -T app tar -czf - -C /var/www/html storage/app > backups/files.tar.gz
chmod 600 backups/*
~~~
Em produção acrescente --env-file/-f. Preserve APP_KEY em cofre separado. Criptografe backups e defina retenção. Nunca publique dumps.

## Restauração
Ensaiar em banco isolado; parar queue/scheduler e colocar app em manutenção. Os comandos abaixo substituem dados do destino e exigem decisão consciente do operador:
~~~bash
docker compose exec -T database pg_restore -U phronesis -d phronesis --clean --if-exists --no-owner < backups/phronesis.dump
docker compose exec -T app tar -xzf - -C /var/www/html < backups/files.tar.gz
docker compose exec app php artisan optimize:clear
docker compose restart queue scheduler
~~~
Conferir permissões, chave, anexos e autenticação antes de abrir acesso.
