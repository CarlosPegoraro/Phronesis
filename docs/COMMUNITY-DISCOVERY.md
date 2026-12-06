# Descoberta, onboarding e cuidado com comunidades

## Escolher onde participar

Novas contas usam `/onboarding`; as mesmas escolhas podem ser alteradas em `/configuracoes`. O formulário carrega inicialmente apenas as comunidades já escolhidas pela própria pessoa. A busca consulta `/descobrir-comunidades`, autenticado, com 12 resultados por página, filtro de área e normalização de caixa e acentos. Nomes reunidos no catálogo também são pesquisáveis.

O curso aceita texto livre autodeclarado e oferece sugestões limitadas a 12 comunidades do catálogo. Selecionar um curso não ingressa automaticamente em nenhuma comunidade. As escolhas ficam em uma lista separada dos resultados e permanecem ao pesquisar, paginar, trocar de área ou ocorrer falha de rede. O formulário permite até 30 comunidades, com remoção individual. A marca `sync_communities` permite salvar zero escolhas mesmo quando FormData omite arrays vazios. Vínculos com comunidades e áreas inativas ficam preservados fora da seleção editável.

Respostas antigas da busca são canceladas ao mudar os parâmetros. Falhas mostram uma mensagem em português e a opção de tentar novamente. A descoberta e a busca de responsáveis respondem com `Cache-Control: private, no-store`.

## Sugestões

O onboarding usa o curso e os interesses que estão sendo preenchidos; a Ágora usa os dados já salvos. A prioridade é:

1. Comunidade cujo nome corresponde exatamente ao curso normalizado, inclusive quando o nome antigo foi reunido em outra comunidade.
2. Comunidades das áreas de interesse selecionadas.
3. Outras comunidades ativas para exploração.

Dentro dessas prioridades, a ordem considera quantidade de membros, nome e ID. Comunidades já acompanhadas ou selecionadas são excluídas das sugestões. Cada sugestão explica se está relacionada ao curso, às áreas de interesse ou à exploração de um novo tema. Não usa mensagens, rascunhos ou informações de outras pessoas para recomendar comunidades.

## Revisar o catálogo

Administradores acessam `/admin/revisao-comunidades`, também disponível na navegação administrativa. A tela permite pesquisar e corrigir áreas com justificativa. O arquivo `database/data/community-equivalences.json` contém três equivalências editoriais explícitas entre temas: Ciências da Computação/Ciência da Computação, Biologia/Ciências Biológicas e Aquacultura/Aqüicultura. Isso organiza comunidades; não declara equivalência de cursos ou diplomas e não representa revisão semântica integral do catálogo.

Uma equivalência pode ser aplicada no painel ou pelo comando:

```sh
php artisan communities:review-catalog
php artisan communities:review-catalog --apply
```

O primeiro comando apenas lista decisões pendentes. O segundo é uma operação de manutenção para quem tem acesso ao console: aplica as decisões, registrando ator nulo na auditoria. No painel, o ator é o administrador autenticado. O setup local aplica essas três decisões após carregar o catálogo.

A operação bloqueia as duas comunidades em ordem de ID e executa uma transação. Une membros e moderadores, transfere publicações e conserva IDs, autores, visibilidade e estado de publicação. Mantém o registro e o slug antigos como redirecionamento HTTP 301. Endereços de publicações e referências não são recriados. Equivalências anteriores são redirecionadas ao novo destino, sem cadeias. Não aceita ciclos, comunidades inativas ou destinos já reunidos.

O modelo impede reativar um nome reunido; os seeders respeitam os redirecionamentos. Entradas em comunidades, seleção de perfil e gravações de publicações verificam disponibilidade novamente sob bloqueio, evitando novos vínculos com a origem durante uma reunião. A exclusão administrativa protege nomes usados como redirecionamento.

## Regras e equipe

A página pública mostra regras e os moderadores com perfil pesquisável, conta ativa e sem bloqueio em relação ao visitante. E-mail e dados privados não são enviados. Se não houver equipe local publicamente disponível, a página orienta usar denúncias, acompanhadas pela administração.

A gestão fica em `/comunidades/{id}/gestao` e exige Policy no servidor. Administradores ou moderadores atribuídos àquela comunidade podem editar descrição e regras com justificativa. Somente administradores atribuem ou removem responsáveis e revisam o catálogo. A busca de candidatos aceita nome público ou username e retorna no máximo 12 administradores/moderadores ativos, sem e-mail. Um moderador perde o acesso à gestão quando sua atribuição é removida; não pode atribuir outros responsáveis ou editar comunidades fora do próprio escopo.

As operações usam Form Requests, transações e auditoria (`community.rules`, `community.moderator.assign`, `community.moderator.remove`, `community.merge` e `community.area`). A gestão específica complementa os papéis existentes; não substitui a pendência de um sistema mais amplo de permissões administrativas.
