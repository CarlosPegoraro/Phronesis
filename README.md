# Phronesis
Conhecimento que se constrói em comunidade.

Monólito Laravel 12 / PHP 8.4, React 19, Inertia 2, TypeScript strict, PostgreSQL 18 e Redis 7. A aplicação anterior em Livewire foi substituída por autorização explícita. Nenhum volume anterior foi removido.

**Entrega em desenvolvimento: os fluxos centrais estão implementados, mas o escopo integral ainda possui pendências.** Consulte [status detalhado](docs/IMPLEMENTATION-STATUS.md) antes de disponibilizar a usuários reais.

## Execução local com Docker
Requisitos: Docker Compose v2, portas 5100, 5102 e 55432 livres. Endereços publicados ficam em loopback.

~~~bash
sh scripts/setup.sh
~~~
O script preserva uma chave existente, compila as imagens, inicia os serviços e executa migrations, seed base e catálogo de comunidades. Não cria contas de demonstração automaticamente.


Aplicação: http://localhost:5100. E-mails locais: http://localhost:5102.
O setup inclui o catálogo de comunidades por cursos do Inep. Para carregar o catálogo em uma instalação existente, consulte [comunidades por curso](docs/COURSE-COMMUNITIES.md).
Para envios reais de confirmação de cadastro e recuperação de senha, consulte a [configuração do Brevo](docs/BREVO.md).
O Compose padrão usa código e assets dentro da imagem, evitando diferenças de sincronização do host. Após editar, execute docker compose build app web e docker compose up -d. Para HMR com bind mounts, instale composer/npm no host e use docker compose -f compose.yaml -f compose.dev.yaml --profile dev up -d. Ao parar Vite, remova public/hot ou execute build.
LOCAL_UID e LOCAL_GID têm padrão 1000 e devem corresponder ao proprietário dos arquivos.
O entrypoint docker/compose.yaml inclui o compose principal.

Seed demonstrativo opcional e **somente local/testing**:
~~~bash
docker compose exec app php artisan db:seed --class=DemoSeeder
~~~

Contas fictícias locais, todas com senha Phronesis123!:

| Perfil | E-mail |
|---|---|
| Administrador | admin@phronesis.test |
| Moderador de Economia | moderator@phronesis.test |
| Estudante | student@phronesis.test |
| Professora | professor@phronesis.test |
| Pesquisador | researcher@phronesis.test |

O seed normal não cria usuários ou senhas. DemoSeeder rejeita produção mesmo com --force.

## Funcionalidades centrais
- Landing dinâmica, páginas institucionais provisórias e sitemap.
- Cadastro, sessão, verificação de e-mail, recuperação e onboarding.
- Perfil, interesses, comunidades, acompanhamento e bloqueios.
- Discussões, estudos, resenhas e referências com TipTap, KaTeX, anexos privados, comentários, respostas aceitas, contribuição útil e favoritos.
- Catálogo, edições e anúncios; ISBN validado; valores em centavos.
- Conversas privadas, notificações persistentes e pesquisa por entidade.
- Administração, denúncias, moderação por comunidade e auditoria.

## Verificação
~~~bash
docker compose exec app vendor/bin/pest
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse
npm ci
npm run types
npm run lint
npm run build
~~~
Playwright no host: npm ci; npx playwright install --with-deps chromium; npm run test:e2e.
E2E exige ambiente local migrado, DemoSeeder, CourseCommunitySeeder e `php artisan communities:review-catalog --apply`. Nunca execute contra produção.
Para PHP no host: DB_HOST=127.0.0.1 e DB_PORT=55432; Compose sobrescreve esses valores para sua rede.

## Documentação
[Onboarding, descoberta e gestão das comunidades](docs/COMMUNITY-DISCOVERY.md).
[Produto](docs/PRODUCT.md) · [Arquitetura](docs/ARCHITECTURE.md) · [Banco e ER](docs/DATABASE.md) · [Design](docs/DESIGN-SYSTEM.md) · [Segurança](docs/SECURITY.md) · [Privacidade](docs/PRIVACY.md) · [Regras](docs/BUSINESS-RULES.md) · [Implantação](docs/DEPLOYMENT.md) · [Testes](docs/TESTING.md) · [Roadmap](docs/ROADMAP.md) · [Decisões](docs/DECISIONS.md).
