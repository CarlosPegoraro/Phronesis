# Comunidades por curso

O `CourseCommunitySeeder` utiliza a [tabela de correspondência de denominações de cursos de 2026 do Inep](https://www.gov.br/inep/pt-br/areas-de-atuacao/pesquisas-estatisticas-e-indicadores/cine-brasil/classificacao), disponibilizada na seção “Correspondência entre denominação de curso e rótulo de classificação”.

O snapshot em `database/data/course-denominations.json` contém os 1.441 registros do PDF consultado em 06/12/2026, com denominação original, código, grau e sugestão de rótulo Cine. São 1.261 nomes distintos na fonte e 1.247 nomes após reunir diferenças de acentuação, caixa e pontuação pelo slug. Não é uma lista de todas as ofertas de instituições nem de todos os cursos existentes no mundo; é a cobertura integral dessa tabela nacional, incluindo bacharelados, licenciaturas e tecnológicos. A existência de uma denominação na tabela não certifica a oferta ou o reconhecimento de um curso específico.

O JSON registra a URL exata, a data de consulta e o SHA-256 do PDF. A extração usou `pdftotext -raw` para os registros e `pdftotext -bbox-layout` para conferir todas as palavras da coluna de denominações e os 1.441 graus. Isso evita confundir os nomes de cursos com os rótulos de classificação. O seeder não consulta a internet.

Os nomes são apresentados em título, com preposições e conjunções usuais em minúsculas. Graus diferentes com o mesmo nome compartilham comunidade. Para definir a área inicial de um nome com múltiplos graus, o seeder prioriza um registro fora da área de educação quando disponível. Licenciaturas sem outra variante seguem Ciências Humanas. A correspondência com as nove áreas do Phronesis é editorial e não representa equivalência oficial entre taxonomias. Três equivalências adicionais são tratadas pela [revisão explícita do catálogo](COMMUNITY-DISCOVERY.md), resultando em 1.244 comunidades ativas e três endereços redirecionados em uma instalação que contenha apenas esse catálogo.

## Execução

Depois de reconstruir as imagens locais e aplicar a migration aditiva:

```sh
docker compose build app web
docker compose up -d
docker compose exec -T app php artisan migrate
docker compose exec -T app php artisan db:seed --class=CourseCommunitySeeder
docker compose exec -T app php artisan communities:review-catalog --apply
```

O setup local também chama esse seeder depois do seed base e aplica as equivalências editoriais revisadas. O seed base (`DatabaseSeeder`) continua independente do catálogo, permitindo testes pequenos e instalações sem carregar as comunidades automaticamente. Nenhum usuário demonstrativo é criado pelo catálogo ou pela revisão.

A execução é transacional e repetível. Comunidades encontradas por slug ou nome exato são preservadas, incluindo descrição, regras, área, slug personalizado e estado de moderação. Não reativa comunidades suspensas. Também não remove comunidades que saiam de futuras versões do catálogo.

## Navegação

A migration adiciona uma chave de ordenação sem acentos e em minúsculas, preenche os registros existentes e cria um índice composto. O modelo atualiza a chave ao criar ou renomear uma comunidade. A listagem ordena por essa chave e por ID para desempates estáveis, tanto em PostgreSQL quanto nos testes SQLite. A pesquisa usa a mesma normalização: `analise` encontra `Análise`.

A tela exibe total, intervalo e página atual; oferece 12, 24 ou 48 itens por página e controles no início e no fim da lista. Os links preservam pesquisa, área e tamanho de página; aplicar novos filtros retorna à primeira página. O teste Playwright de comunidades exige este catálogo previamente carregado no ambiente local de testes.
