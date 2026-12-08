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

## HTTPS atrás do proxy
O Compose de produção termina TLS no Traefik e encaminha HTTP para Nginx/PHP. App e web não publicam portas no host. Nessa topologia, o Compose define `TRUSTED_PROXIES=REMOTE_ADDR` por padrão: o Laravel confia no encaminhador imediato e reconhece `X-Forwarded-Proto` e `X-Forwarded-For`. Uma lista explícita de IPs/CIDRs separados por vírgula no `.env` substitui o padrão. Para outra topologia, configure os endereços reais antes de expor o serviço; `REMOTE_ADDR` pressupõe que todo acesso passa pelo proxy controlado. Host, porta e prefixo encaminhados não são usados.
A lista fica em `config/trustedproxy.php`, preservada por `config:cache`. `APP_URL=https://...` sozinho não altera o esquema reconhecido nas requisições. Sem a confiança correta, o reset pode gravar a senha e redirecionar para `http://.../entrar`, bloqueado pelo navegador como Mixed Content.
Para aplicar a correção em um ambiente existente, confirme `TRUSTED_PROXIES=REMOTE_ADDR` no `.env` dessa topologia, faça `git pull` e execute na raiz, um comando por vez:
~~~bash
docker compose --env-file .env -f docker/compose.prod.yaml build app web
COMPOSE_PARALLEL_LIMIT=1 docker compose --env-file .env -f docker/compose.prod.yaml up -d --no-deps --force-recreate app queue scheduler web
docker compose --env-file .env -f docker/compose.prod.yaml exec app php artisan config:cache
docker compose --env-file .env -f docker/compose.prod.yaml ps
~~~
Há uma breve interrupção ao recriar os serviços. Esta correção não requer migrations nem seeds. Se o Docker repetir um conflito de nome do scheduler, execute `docker compose --env-file .env -f docker/compose.prod.yaml rm --stop --force scheduler` antes de repetir o `up`; não remova banco ou volumes.
No navegador, confirme que o envio retorna ao login por HTTPS, exibe a confirmação e permite entrar com a senha nova. Se a tentativa anterior já consumiu o link, tente entrar com a nova senha ou solicite outro link de recuperação.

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
