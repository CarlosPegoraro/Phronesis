# Status de implementação — 2026-12-03

## Recuperação de senha: Mixed Content atrás do Traefik — 2026-12-08
- Captura do operador confirma página de redefinição em HTTPS e tentativa de navegação XHR para `http://.../entrar`, bloqueada como Mixed Content, seguida de `AxiosError: Network Error`. O defeito confirmado é o esquema do redirecionamento. A senha pode já ter sido gravada antes da falha de navegação; o banco de produção não foi acessado para confirmar essa tentativa específica. O ajuste anterior de sessão autenticada não resolvia essa causa.
- Compose de produção agora injeta `TRUSTED_PROXIES=${TRUSTED_PROXIES:-REMOTE_ADDR}` em app/queue/scheduler. Esse padrão corresponde à topologia existente: web e FPM sem portas públicas, com acesso externo pelo Traefik. IPs/CIDRs explícitos no `.env` podem substituir o padrão; outra topologia exige revisão da confiança no encaminhador imediato. Somente `X-Forwarded-Proto` e `X-Forwarded-For` são reconhecidos; host/porta/prefixo encaminhados são ignorados.
- Lista de proxies transferida da leitura direta de `env()` no bootstrap para `config/trustedproxy.php`, consumida pelo middleware nativo do Laravel. Teste em subprocessos reproduziu o defeito: após `config:cache` e sem a variável no processo HTTP, o código anterior gerou `http://example.test/entrar`. Após a correção, o mesmo teste retorna HTTPS, incluindo normalização de espaços na lista. O cache usado pelo teste é temporário e isolado; a proteção de banco do TestCase permanece intacta.
- Pest na árvore de trabalho: **78 testes / 583 asserções aprovados** em SQLite `:memory:`. Novos testes verificam link de recuperação HTTPS, redirecionamento Inertia após gravação, preservação de assinatura de verificação e rejeição de cabeçalhos de clientes fora da lista confiável ou de host/porta encaminhados.
- Playwright: **4/4 aprovados**, desktop/mobile, 13,3s, com proxy TLS local real encaminhando HTTP ao PHP, cookie Secure e configuração cacheada. Cobre visitante e sessão aberta, geração do link HTTPS, confirmação do reset, rejeição da senha antiga, login com a nova e ausência de requisições HTTP. Certificado local temporário aceito exclusivamente com `E2E_SELF_SIGNED=1`; e-mails capturados pelo transporte `log`. Banco SQLite descartável em `/tmp`, sem acesso ao banco publicado. A entrega SMTP e o Traefik de produção não foram testados pelo agente.
- PHPStan, TypeScript, ESLint, build e Pint dos arquivos PHP alterados aprovados. Pint global mantém as falhas preexistentes em `ConversationPolicy.php` e `Isbn.php`. Uma execução inicial do Pint coincidiu com a limpeza de `test-results` pelo Playwright e falhou ao percorrer a pasta; repetida após o E2E, apontou somente os dois arquivos já conhecidos. A primeira implementação tentou consultar `config()` antes de seu carregamento no bootstrap e falhou; corrigida para o middleware ler a configuração após o bootstrap.
- Compose validado sem conexão ao daemon: app/queue/scheduler recebem `REMOTE_ADDR` por padrão. Atualizados o exemplo de ambiente e o procedimento de atualização em [DEPLOYMENT.md](DEPLOYMENT.md). Nenhuma migration/seed em banco existente ou implantação remota foi realizada; a aplicação no servidor depende da execução do procedimento pelo operador.

## Recuperação de senha — 2026-12-08
- O relato de senha não persistida após o envio do formulário não se reproduziu no fluxo de visitante local: o teste existente e a reprodução pelo navegador gravaram a nova senha. Sem acesso ao servidor publicado, a causa exata do incidente relatado permanece sem confirmação; foi solicitada a descrição do resultado na tela.
- Defeito adicional reproduzido em teste: as rotas de redefinição estavam no grupo `guest`, redirecionando o link do e-mail quando aberto em navegador já autenticado. As duas rotas agora permitem abrir/enviar o formulário com sessão existente, mantendo token, e-mail, confirmação, política de senha e limite de tentativas obrigatórios. Após sucesso, a sessão atual é encerrada e a pessoa segue para entrar novamente.
- Validação extraída para `ResetPasswordRequest`. Gravação do hash, rotação do token persistente, exclusão das sessões da conta e consumo do link executam na mesma transação. Falha simulada confirma rollback da senha e da revogação de sessões, preservando o link para nova tentativa.
- Pest: **74 testes / 569 asserções aprovados**, SQLite `:memory:` com a proteção original do TestCase. Sete testes novos verificam link gerado pela notificação, hash persistido, login com senha nova, rejeição da antiga, sessão autenticada, revogação de sessões, uso único, token inválido/expirado, e-mail divergente, confirmação e rollback.
- Playwright da recuperação: **2/2 aprovados**, desktop/mobile, 6,5s. Cadastro descartável, recuperação em outro contexto, abertura do link com sessão ativa, redefinição, rejeição da senha antiga e login com a nova. Servidor temporário com SQLite novo em `/tmp` e transporte de e-mail `log`; não valida entrega SMTP. A primeira execução falhou porque o teste não preenchia o e-mail no login após o redirecionamento; preenchimento corrigido e cenários repetidos com sucesso.
- PHPStan, TypeScript, ESLint, build Vite e Pint dos quatro arquivos PHP desta tarefa aprovados. **Pint global falhou** nos problemas preexistentes de `app/Policies/ConversationPolicy.php` e `app/Domains/Marketplace/Isbn.php`. Nenhum desses dois arquivos foi modificado.
- Docker indisponível: sockets dos contextos desktop-linux e default ausentes após repetir a consulta fora do sandbox. Servidor PHP e Chromium exigiram execução fora do sandbox para abrir porta/iniciar navegador. Nenhuma imagem foi reconstruída, nenhum banco existente recebeu migrations/seeds e nenhum deploy ou commit foi realizado. A suíte E2E completa dependente do ambiente Docker/Mailpit não foi executada nesta tarefa.

## Onboarding, descoberta, revisão e cuidado das comunidades — 2026-12-06
- Onboarding/configurações carregam apenas as comunidades escolhidas pela própria pessoa. Busca autenticada em lotes de 12, filtro de área, curso com sugestões e texto livre, lista persistente de escolhas, remoção individual e opção de salvar sem nenhuma comunidade. Limite de 30 seleções; vínculos com comunidades/áreas inativas são preservados fora do formulário editável.
- Sugestões no onboarding e na Ágora priorizam correspondência exata com o curso (incluindo nomes reunidos), áreas de interesse e exploração de outros temas. Excluem comunidades acompanhadas/selecionadas e apresentam justificativa. Não consultam conteúdo privado nem dados de outras pessoas.
- Revisão administrativa em `/admin/revisao-comunidades`: equivalências editoriais explícitas e correções de área com motivo e auditoria. Comando `communities:review-catalog` apenas lista pendências; `--apply` aplica decisões revisadas. Setup e preparação E2E do CI incluem a revisão; CI remoto continua não executado.
- Aplicada a migration aditiva `2026_12_06_000002_add_canonical_community` e reunidos os três pares revisados no ambiente local: **1.244 comunidades ativas e três registros de redirecionamento**. Conteúdo e vínculos são transferidos em transação; nomes e endereços antigos permanecem. Testes conferem preservação de rascunhos/visibilidade e rollback integral de falha simulada. Novas entradas, seleções e publicações revalidam disponibilidade sob bloqueio. Seed demonstrativo respeita nomes já reunidos, sem criar novamente a origem.
- Gestão em `/comunidades/{id}/gestao`: Policy restringe edição de descrição/regras ao administrador ou moderador atribuído. Só administradores atribuem/removem responsáveis e revisam áreas/equivalências. Busca de candidatos limitada a 12 pessoas elegíveis, sem e-mail. Remover a atribuição revoga a gestão local. Alterações usam Form Requests, transações e auditoria.
- Página pública destaca regras e equipe com perfil pesquisável, respeitando contas suspensas e bloqueios. Quando não há equipe local publicamente disponível, orienta encaminhar denúncias à administração. Nenhum responsável foi atribuído automaticamente a todas as comunidades.
- Pest final no host: **61 aprovados / 469 asserções**, SQLite em memória protegido. Novos testes cobrem seleção limitada, limpeza completa, interesses inativos, sugestões, permissões, privacidade dos moderadores, auditoria, transferência sem exposição de conteúdo, rollback, reaplicação da revisão e compatibilidade dos seeders.
- Playwright final com as imagens atualizadas: **18/18 aprovados**, desktop/mobile, 39,5s. Inclui os fluxos anteriores, onboarding com falha de rede e escolhas preservadas, limpeza completa de seleção, gestão de regras por moderador e atribuição/remoção pela administração. Capturas mobile do onboarding e da gestão inspecionadas; ausência de overflow verificada no cenário de descoberta. O teste restaura as regras e remove a atribuição temporária usada na verificação.
- Serviços locais confirmados: app/web/PostgreSQL/Redis/Mailpit saudáveis, queue/scheduler em execução. Consulta final confirmou **zero publicações vinculadas aos três nomes reunidos**. Imagens finais ativadas em localhost:5100; nenhum commit ou deploy externo realizado.
- TypeScript, ESLint, build de produção no host, build Docker e PHPStan aprovados. Pint nos arquivos PHP desta tarefa aprovado. **Pint global mantém falhas anteriores** em `AuthController.php`, `Isbn.php` e `ConversationPolicy.php`, que não foram alterados.
- Falhas intermediárias corrigidas: ESLint rejeitou atualização síncrona de página dentro de efeito React; a paginação da busca permanece independente das sugestões. PHPStan apontou acesso nullsafe redundante, corrigido. O primeiro E2E da gestão leu a seção pública antes do fim da navegação; passou após aguardar a URL e a confirmação das gravações. Os dois cenários de gestão foram reexecutados e aprovados antes da suíte final.
- Documentação do comportamento, permissões, manutenção e limites em [COMMUNITY-DISCOVERY.md](COMMUNITY-DISCOVERY.md). A revisão cobre três equivalências explícitas; não declara equivalência de diplomas nem revisão semântica integral de todos os nomes/áreas. Permanecem as pendências gerais de identidade acadêmica normalizada, permissões administrativas mais amplas e auditorias de produção.

## Catálogo de cursos e navegação de comunidades — 2026-12-06
- Snapshot da tabela de correspondência de denominações do Inep de 2026: 1.441 registros, 1.261 nomes distintos na fonte e **1.247 nomes normalizados**. URL, data e SHA-256 preservados no JSON. Detalhes, limites e execução em [COURSE-COMMUNITIES.md](COURSE-COMMUNITIES.md).
- `CourseCommunitySeeder` independente e transacional, também chamado no setup local. Reúne duplicações por slug e preserva comunidades existentes por slug/nome, inclusive estados de moderação, descrições, regras e slugs personalizados. Nenhum usuário de demonstração é criado pelo catálogo.
- Migration aditiva cria/preenche `sort_name` e índice composto. Ordenação ignora caixa e acentos, com desempate por ID; renomeações atualizam a chave. Pesquisa normalizada, filtros validados por Form Request e paginação limitada a 12/24/48 itens, preservando filtros. Tela mostra intervalo, total e página atual, com controles acima/abaixo dos cards e indicação acessível da página atual.
- Imagens app/web reconstruídas; aplicada exclusivamente a migration nova, executado o catálogo e recriados os serviços locais. PostgreSQL confirmou **1.247 comunidades e zero chaves de ordenação vazias**. App/web/database/Redis/Mailpit saudáveis, queue/scheduler em execução. Nenhum volume removido ou migration destrutiva executada.
- Pest no host: **51 aprovados / 350 asserções**, SQLite em memória protegido. Inclui catálogo completo, repetição sem duplicação, preservação de comunidade inativa com slug personalizado, associação de áreas, nomes acentuados, paginação/filtros, resultado vazio, renomeação e parâmetros inválidos.
- TypeScript, ESLint e build aprovados no host; build Docker aprovado. PHPStan sem erros após repetir fora do sandbox, que bloqueou a abertura de porta local do processamento paralelo.
- Playwright: **12 cenários existentes aprovados** na execução completa; os dois novos falharam inicialmente porque a asserção `/page=2/` também correspondia a `per_page=24`. Corrigida para consultar o parâmetro exato. Reexecução dos novos cenários: **2/2 aprovados**, desktop/mobile, verificando ordenação, mudança de página/tamanho, filtros preservados, retorno à primeira página, estado vazio e ausência de overflow.
- Pint nos seis arquivos PHP alterados/criados: aprovado. **Pint global continua falhando** pelos problemas anteriores em `AuthController.php`, `Isbn.php` e `ConversationPolicy.php`; esses arquivos não foram alterados nesta tarefa. As primeiras asserções dos testes novos também foram ajustadas para o tipo booleano retornado pelo SQLite e para os nomes efetivamente abrangidos pela busca, antes da suíte final aprovada.

## Inicialização local — 2026-12-06
- Docker Desktop iniciado; serviços existentes levantados com `docker --context desktop-linux compose up -d`, preservando volumes e sem migrations ou seeds.
- Aplicação em http://localhost:5100 respondeu HTTP 200. App, web, PostgreSQL, Redis e Mailpit saudáveis; scheduler em execução. Worker reiniciado após erro de resolução de Redis durante a subida e confirmado em execução.
- Verificações: Pest na imagem existente **48 aprovados / 256 asserções** com SQLite em memória; TypeScript, ESLint e build no host aprovados; Playwright **12/12 aprovados** (18,7s), após repetir fora do sandbox que bloqueou o Chromium. E2E criou dados de teste no ambiente local.
- Pint na imagem existente falhou com três arquivos: `AuthController.php`, `Isbn.php` e `ConversationPolicy.php`. PHPStan na imagem existente não concluiu por falta de permissão para criar arquivo em `.phpstan-cache`. Essas falhas foram registradas, sem alterar código para esta inicialização.
- Imagens existentes reutilizadas; o build no host não atualiza automaticamente os assets servidos pelas imagens.

**Entrega funcional parcial. O master prompt completo ainda não atende integralmente à Definition of Done. Não liberar para usuários reais como MVP concluído.**

## Inicialização local — 2026-12-04
- Executado `docker compose up -d` com imagens existentes; aplicação em http://localhost:5100 com HTTP 200 e Mailpit em http://localhost:5102.
- App, web, PostgreSQL, Redis e Mailpit saudáveis; scheduler e fila em execução. A fila apresentou falha de resolução de `redis` durante a retomada; foi reiniciada após o Redis ficar saudável.
- Migrations existentes conferidas com `migrate:status`, todas aplicadas; nenhuma migration ou seed executado nesta inicialização.
- Pest: 47 testes aprovados, 247 asserções, SQLite em memória. TypeScript, ESLint e build aprovados.
- Playwright: navegação pública e responsividade aprovadas em desktop e mobile (2/2). Os cenários que criam dados não foram executados nesta inicialização.
- Pint: falhou com problemas de formatação em `AuthController.php`, `Isbn.php` e `ConversationPolicy.php` na imagem existente.
- PHPStan: não concluiu por não conseguir criar arquivo de lock em `.phpstan-cache/cache/nette.configurator` no container. Pendências de verificação preservadas; a inicialização não representa conclusão do escopo de implementação.

## Modo escuro gótico — 2026-12-04
- Seletor acessível no cabeçalho público e autenticado, com indicação `aria-pressed`, suporte a teclado e preferência local em `phronesis-theme`. Sem preferência salva, acompanha o sistema; mudanças são sincronizadas entre abas.
- Inicialização no head antes dos assets para aplicar o tema salvo sem aguardar o React; atualiza também `theme-color` e `color-scheme`. Armazenamento bloqueado não impede alternar o tema na página.
- Paleta escura em preto arroxeado, ameixa, vinho e dourado envelhecido aplicada às superfícies, formulários, navegação, editor, mensagens, avisos e modais. Landing com arco e iluminação próprios do tema escuro.
- Imagens Docker locais recompiladas. Capturas de landing desktop/mobile e Ágora autenticada inspecionadas. Inspeção em 320px identificou overflow no cabeçalho; ajuste específico adicionado e coberto no cenário de persistência.
- TypeScript, ESLint e build aprovados; Pest **47/47, 247 asserções** em SQLite em memória; PHPStan aprovado com configuração temporária que inclui `phpstan.neon` e usa cache em `/tmp`, contornando a permissão do cache padrão.
- Playwright: **12/12** aprovados em desktop/mobile, incluindo seis execuções novas de tema (persistência, teclado, navegação, sistema, sincronização entre abas e armazenamento indisponível). Após o ajuste de 320px, os seis testes de tema passaram novamente; inspeção confirmou largura do documento de 320px em viewport de 320px, sem overflow horizontal.
- Pint mantém as três falhas preexistentes em `AuthController.php`, `Isbn.php` e `ConversationPolicy.php`; nenhum desses arquivos foi alterado para implementar o tema. Auditoria integral de acessibilidade permanece pendente.

## Navegação persistente na landing — 2026-12-04
- Barra de links da landing permanece visível durante a rolagem, abaixo do cabeçalho existente, com offset compartilhado de 86px no desktop e 72px no celular. Fundo acompanha o tema e impede sobreposição visual com o conteúdo.
- Links sem quebra de linha e com rolagem horizontal em telas estreitas; navegação identificada por nome acessível. Margem de rolagem do documento considera as barras superiores.
- TypeScript, ESLint, build e Prettier aprovados; Pest 47/47 (247 asserções) em SQLite em memória; PHPStan sem erros com cache temporário em `/tmp`.
- Pint continua com as três falhas preexistentes de formatação em `AuthController.php`, `Isbn.php` e `ConversationPolicy.php`, fora do escopo desta alteração.
- Playwright: 8/8 cenários de navegação pública e tema aprovados. Conferência adicional em 1440px, 393px e 320px nos temas claro/escuro confirmou cabeçalho em y=0, barra de links logo abaixo após rolar 1200px, ausência de overflow horizontal no documento e navegação funcional pelo link Comunidades. Imagens locais reconstruídas e serviços atualizados.

## Preparação do Brevo SMTP — 2026-12-04
- Adicionado mailer `brevo` ao Laravel com SMTP em `smtp-relay.brevo.com:587`, STARTTLS obrigatório, timeout de 15 segundos e credenciais por `BREVO_SMTP_USERNAME`/`BREVO_SMTP_KEY`. Sem dependências ou alterações de lockfiles.
- Compose local permite selecionar `MAIL_MAILER` pelo `.env`. O `.env` local foi ajustado de `log` para `smtp` para preservar o Mailpit que antes era imposto pelo Compose; campos Brevo vazios foram acrescentados, sem ativar envios externos.
- Passo a passo de autenticação do domínio, credenciais, ativação, validação e retorno ao Mailpit em `docs/BREVO.md`, referenciado no README e na documentação de operação.
- Teste unitário constrói o transporte real do Laravel/Symfony e verifica credenciais com caracteres especiais, destino, timeout e exigência de TLS sem abrir conexão. Pest: **48/48, 256 asserções**, SQLite em memória.
- Playwright: **12/12** aprovados em desktop/mobile, incluindo cadastro com confirmação de e-mail no Mailpit; nenhum envio Brevo foi usado nos testes.
- TypeScript, ESLint, build, Compose e Pint dos arquivos PHP novos/alterados aprovados. PHPStan sem erros com cache temporário. Pint global mantém três falhas anteriores em `AuthController.php`, `Isbn.php` e `ConversationPolicy.php`.
- Imagens e containers locais atualizados. Ativação e homologação do Brevo pendentes: domínio/remetente, autenticação DNS, liberação da conta e credenciais ainda não fornecidos. Nenhum e-mail externo enviado; nenhum deploy de produção realizado.

## Etapas, critérios e evidências

| Etapa | Critério objetivo | Situação |
|---|---|---|
| 0. Inspeção | Inventário, autorização de substituição, ambiente e decisões | Concluído. Base antiga Livewire/Blade removida; Git e volumes legados preservados. |
| 1. Fundação | Laravel12/PHP8.4, React/Inertia/TS, Docker, auth e checks | Núcleo implementado e executado. Papéis fixos member/moderator/admin; permissões granulares pendentes. |
| 2. Identidade | Onboarding e perfil persistentes, interesses, privacidade | Fluxos principais implementados/testados. Vínculos/formações múltiplos normalizados e capa pendentes. |
| 3. Comunidade | Membros, propostas, publicações, comentários, úteis, salvos e feeds | Implementados/testados. Sugestões por interesses e assuntos em destaque ainda não implementados. |
| 4. Estudos | JSON seguro, editor, referências, anexos privados e KaTeX | Núcleo implementado/testado. Editor de tabelas/referências e gestão de anexos precisam refinamento. |
| 5. Catálogo/sebo | Livro/edição/anúncio separados, ISBN, filtros/status/negociação | Fluxos principais implementados/testados. Gestão bibliográfica completa, mesclagem de duplicatas e mais filtros pendentes. |
| 6. Comunicação | Conversas privadas, bloqueio, leitura, notificações e pesquisa | Implementados/testados. Paginação e poll15s; FTS PostgreSQL com fallback LIKE. |
| 7. Administração | Gestão autorizada, denúncias por escopo e auditoria | Núcleo implementado/testado. CRUD administrativo básico, desativação/estados; permissões específicas e formulários especializados pendentes. |
| 8. Institucional | Landing dinâmica, páginas públicas, SEO/sitemap | Implementado parcialmente. SSR e metadados específicos de cada recurso pendentes. |
| 9. Validação | Testes/checks, runtime local, segurança/a11y e docs | Checks automatizados executados. Auditorias completas e homologação de produção pendentes. |

## Funcionalidades disponíveis
- Cadastro com aceite versionado, login/logout, verificação assinada de e-mail, recuperação/reset, troca de senha/e-mail, revogação de outras sessões.
- Onboarding com identidade, vínculo autodeclarado, interesses e ingresso em comunidades; retomada em Configurações.
- Perfil público sem e-mail; cidade opcional; publicações/notas/resenhas/anúncios/comunidades; acompanhar/bloquear/desbloquear.
- Comunidades públicas, membros pesquisáveis, filtros por tipo, propostas e criação administrativa.
- Ágora: meu feed/recentes/destaque (2×úteis+comentários; empate por recência).
- Discussion/StudyNote/Review/ReferenceShare, rascunhos, privado, arquivado, edição, tags, resumo, referência bibliográfica, vínculo opcional a livro.
- Comentários e respostas, edição, útil, uma resposta aceita por discussão, favoritos e copiar link/referência.
- TipTap com títulos, listas, citação, código, tabela, links HTTPS, fórmulas e imagens anexadas; JSON com lista permitida e limites; KaTeX sem trust.
- Anexos privados com validação MIME/extensão/tamanho e download autorizado; imagens inline autorizadas. Até10 anexos/post; limite padrão10MB.
- Livro/autor/edição independentes de anúncio; livros sem ISBN; validação checksum e deduplicação ISBN10/13; fotos, conservação, localização e preço em centavos.
- Anúncios em rascunho/ativo/reservado/vendido/inativo; alteração por dono/admin; busca por título/autor, área, conservação, cidade e teto de preço.
- Conversas individuais vinculáveis a anúncio, histórico paginado, não lidas/leitura, bloqueio bilateral e denúncia de mensagem por participante.
- Notificações persistentes enfileiradas e preferências básicas; marcar uma/todas; deduplicação temporária de nova mensagem.
- Pesquisa paginada por publicação/comunidade/usuário/livro/anúncio, área/ordem e destaque textual. Sem mensagens, rascunhos alheios e conteúdo oculto/bloqueado.
- Painel com indicadores reais; usuários/áreas/comunidades/posts/livros/edições/autores/anúncios/tags/páginas; exclusão de entidades sem vínculos ou desativação/estados.
- Denúncias, decisão justificada, ocultar/restaurar/advertir/suspender7dias, escopo de moderador comunitário e auditoria. Admin não tem acesso comum a conversas.
- Landing com banco, páginas provisórias, suporte por e-mail configurável, sitemap e noindex de páginas privadas.
- Docker: PHP-FPM, Nginx, PostgreSQL, Redis, worker, scheduler, Mailpit; build multi-stage e configuração Traefik sem deploy externo.
- README, AGENTS e todos os documentos solicitados.

## Validações efetivamente executadas
- Migrations novas executadas em SQLite e PostgreSQL18.
- Pest no host: **47 testes, 247 asserções aprovados** em SQLite in-memory.
- Pest PostgreSQL: **47 testes, 247 asserções aprovados**, configuração phpunit.pgsql.xml e banco isolado phronesis_test.
- Playwright: **6 cenários aprovados**, cobrindo os dez fluxos solicitados agrupados em jornadas, nos projetos desktop e mobile. Execução final via Docker/Nginx/PostgreSQL/Redis/Mailpit após corrigir o isolamento PHPUnit: **6/6 em18,3s**.
- Pint --test aprovado; Larastan/PHPStan nível5 sem erros; TypeScript strict, ESLint e Prettier aprovados.
- Build Vite de produção aprovado; divisão por página e chunks de editor/matemática/utilitários; build final sem aviso de chunk acima de500KB.
- Composer validate --strict aprovado; Composer audit e npm audit --omit=dev sem vulnerabilidades reportadas.
- Imagens app e web construídas; imagem de produção sem dependências dev construída e bootstrap verificado.
- Compose local, entrypoint compatível e Compose produção/Traefik validados sintaticamente (domínio de validação example.invalid, nenhum deploy).
- Rotas cacheadas e cache removido com sucesso.
- Backup pg_dump custom restaurado em banco temporário isolado, conferindo11usuários/16posts daquela fotografia. Banco temporário removido; arquivo de teste removido.
- Worker processou notificações; scheduler listou/executou ciclo; nenhuma falha de job encontrada na verificação anterior aos testes finais.
- Inspeção de logs e verificações de console no Playwright; sem erro de JavaScript nas jornadas aprovadas.

## Problemas encontrados e corrigidos
1. Scaffold --no-install disparou hook de chave antes de vendor; instalação Composer completa e geração de chave resolveram.
2. Build PHP faltava sqlite-dev; dependência adicionada e imagem construída.
3. Porta8025 pertencia a outro projeto; Mailpit isolado em5102, SMTP local11025.
4. Rótulos de campos incluíam texto auxiliar/opções no nome acessível; componente Field corrigido.
5. Teste E2E capturava URL /publicacoes/criar antes do redirect e recarregava outra sessão antes de confirmar gravação do comentário; esperas foram corrigidas sem desativar validações.
6. Docker Desktop expunha arquivos parciais/antigos nos bind mounts; Compose padrão usa imagens imutáveis com assets. Bind/HMR opcional em compose.dev.yaml.
7. **Isolamento PHPUnit:** execução adicional dentro do container herdou APP_ENV e banco local, recriando exclusivamente a base demonstrativa desta execução. Nenhum banco/volume legado foi usado. XMLs foram corrigidos com variáveis forçadas: SQLite in-memory por padrão; phronesis_test em configuração separada; sessão/cache/mail/fila isolados. A demonstração foi repovoada. XMLs agora forçam tanto env quanto server, e TestCase recusa qualquer banco fora da lista segura antes de RefreshDatabase. O container inclui .env.testing sem segredos para evitar warnings de arquivo ausente.

## Pendências concretas para concluir o escopo
- Normalizar instituições, múltiplos vínculos/formações e perfis; adicionar capa, links múltiplos, credenciais de perfil e indicadores completos.
- Criar permissões específicas além dos três papéis fixos; endurecer proteção de todas as operações administrativas e adicionar formulários especializados em português (algumas colunas administrativas ainda exibem nomes internos).
- Completar gestão de autores por livro, edição ISBN10/ISBN13 separada, subtítulo/capas/idioma original e procedimento/UI de mesclagem de duplicatas; ampliar catálogo paginado no compositor e formulário de anúncios (hoje carrega catálogo para seleção).
- Ampliar a descoberta além da correspondência exata de curso e áreas de interesse já implementadas; definir assuntos em destaque e avaliar a qualidade das sugestões com uso real. A revisão semântica integral do catálogo segue pendente, além das três equivalências explícitas aplicadas.
- Refinar toolbar acadêmica: edição/remoção de linhas/colunas, referências com campos condicionais por tipo, remoção de anexos/fotos e gerenciamento de quotas. Validar concorrência e limpezas transacionais envolvendo arquivos.
- Aperfeiçoar filtros de preço mínimo/UF/autor dedicado, ordenações de comunidade e estados de loading/skeleton em mais listas.
- SEO: SSR, canonical/OpenGraph específico e sitemap completo paginado; SEO público atual é parcial.
- Auditoria integral WCAG2.2AA: foco preso/retorno em diálogos, escape, leitores de tela, contraste e teclado. Revisão visual manual de todas as páginas e viewports.
- Privacidade: limpeza completa de arquivos/relacionamentos e backups, exportação mais abrangente, revisão de retenção/anonimização e reaceite de termos após alteração de versão.
- Definir controlador/canal real, revisar textos jurídicos e políticas de recurso/direitos autorais. Configurar SMTP/domínio/Traefik/HTTPS reais.
- Segurança/produção: CSP com nonces, scanner de uploads se adotado, reprocessar imagens/metadados, limites cumulativos, revisão de concurrency/pentest/carga e ensaio de backup de arquivos.
- Expandir testes E2E de caminhos negativos, fluxo completo de recuperação, moderação por comunidade na interface, uploads/rich editor e gestão administrativa.
- CI foi preparado, mas não executado no GitHub (não houve push/commit). Produção/Traefik/HTTPS não foram implantados ou homologados.

## Próxima etapa
Concluir identidade acadêmica normalizada e permissões específicas, antes de considerar o painel administrativo e os perfis prontos para usuários reais. Em seguida concluir catálogo/estudos, acessibilidade/SEO e homologação de produção.
Fases2/3 permanecem fora do escopo e não possuem telas ou tabelas simuladas.

## Verificação final após as correções
- Pest dentro da imagem Docker: **47 aprovados /247 asserções**, sem warnings; duração2,04s na repetição.
- Isolamento conferido: quantidade de usuários da base local permaneceu inalterada antes/depois da suíte no container.
- Playwright final: **6/6**, desktop/mobile,18,3s, com confirmação de e-mail real no Mailpit.
- Navegação adicional em estudos, sebo, mensagens, notificações, configurações, perfil e pesquisa: HTTP200; **nenhum erro de JavaScript/console coletado**. Capturas de Ágora e landing inspecionadas.
- App/web/PostgreSQL/Redis/Mailpit saudáveis; queue/scheduler em execução; nenhum job falho na consulta final.
- Permanecem as pendências listadas acima, incluindo auditorias integrais, SEO/SSR e identidade/permissões.
- Migration de domínio corrigida para desfazer também as colunas de users. Ciclo migrate → rollback das duas migrations de domínio → migrate executado com sucesso em PostgreSQL temporário isolado. Isso não substitui um plano de migração/rollback para produção com dados reais.
