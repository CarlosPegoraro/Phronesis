# E-mail transacional com Brevo

O Phronesis usa o SMTP do Brevo, sem SDK ou dependências adicionais. O mailer `brevo` atende às notificações de confirmação de e-mail e recuperação de senha já existentes. Notificações de atividade continuam no sistema; esta configuração não cria campanhas ou encaminha conversas privadas.

## Requisitos na conta

1. Criar a conta Brevo e concluir a liberação para envio transacional indicada no painel.
2. Adicionar o domínio de envio em **Remetentes, domínios e IPs**. Autenticar publicando no provedor DNS os registros exatos mostrados pelo Brevo. Não substituir registros existentes sem conferir sua finalidade.
3. Cadastrar o endereço remetente, como `nao-responda@seudominio.com`, e concluir a validação solicitada.
4. Em **SMTP e API**, copiar o login SMTP e gerar uma chave SMTP exclusiva para o Phronesis. A chave de API e a senha da conta não servem para esta conexão.

Referências oficiais: [configuração SMTP](https://help.brevo.com/hc/en-us/articles/7924908994450-Send-transactional-emails-using-Brevo-SMTP), [chaves SMTP](https://help.brevo.com/hc/en-us/articles/7959631848850-Create-and-manage-your-SMTP-keys).

## Configuração no servidor

Preencher no `.env` privado do ambiente que fará os envios:

```dotenv
MAIL_MAILER=brevo
BREVO_SMTP_USERNAME=LOGIN_SMTP_DO_PAINEL
BREVO_SMTP_KEY="CHAVE_SMTP_DO_PAINEL"
MAIL_FROM_ADDRESS=nao-responda@seudominio.com
MAIL_FROM_NAME="Phronesis"
```

Os valores acima são exemplos. Não colocar credenciais no Git, na interface pública ou em documentação. Não é necessário compartilhar a chave em conversas; o operador pode preenchê-la diretamente no `.env`.

O transporte usa `smtp-relay.brevo.com:587` com STARTTLS obrigatório e timeout de 15 segundos. O servidor precisa permitir saída TCP nessa porta. `MAIL_HOST` e `MAIL_PORT` pertencem ao mailer SMTP genérico e não alteram o mailer `brevo`.

Configure `APP_URL` com a URL pública HTTPS antes de enviar links a usuários reais. No Compose de produção, essa URL vem de `APP_DOMAIN`. O domínio e o nome da plataforma não precisam coincidir, mas o endereço remetente precisa corresponder ao domínio autenticado.

Após alterar o `.env`, recriar os processos para carregar as variáveis novas. Em produção, a partir da raiz do repositório:

```bash
docker compose --env-file .env -f docker/compose.prod.yaml up -d --force-recreate app queue scheduler
docker compose --env-file .env -f docker/compose.prod.yaml exec -T app php artisan config:cache
docker compose --env-file .env -f docker/compose.prod.yaml restart queue scheduler
```

Esses comandos são instruções de ativação; não foram executados em produção. A imagem precisa conter a configuração `brevo`, portanto deve ser construída pelo procedimento de implantação antes de ativar.

## Validação e desenvolvimento

- Conferir o remetente e a autenticação do domínio no painel.
- Com autorização para o destinatário de teste, solicitar confirmação de cadastro ou recuperação de senha pela aplicação. Conferir o recebimento e os logs transacionais no Brevo. A integração só está homologada quando esse envio real for validado.
- Em falha de autenticação, conferir login SMTP e chave SMTP. Em erro de conexão, conferir DNS e saída na porta 587. Não desativar a verificação TLS.
- Monitorar a cota contratada: o plano gratuito limita o envio a 300 e-mails por dia. Evitar campanhas nessa mesma cota para preservar os envios de autenticação. [Limites oficiais](https://help.brevo.com/hc/en-us/articles/208580669-FAQs-What-are-the-limits-of-the-Free-plan).

O desenvolvimento e o Playwright continuam usando `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit` e `MAIL_PORT=1025`. O Compose local permite escolher o mailer pelo `.env`, mas os testes E2E devem permanecer no Mailpit: eles criam contas e consultam sua API local. O Pest força o mailer `array` e não envia mensagens externas. O teste unitário do Brevo constrói o transporte e verifica TLS/credenciais sem abrir conexão.

Para voltar ao Mailpit local, restaurar `MAIL_MAILER=smtp`, recriar `app`, `queue` e `scheduler` com `docker compose up -d --force-recreate app queue scheduler`, limpar configuração com `docker compose exec -T app php artisan config:clear` e reiniciar `queue` e `scheduler`.
