# Decisões
- 2026-12-03: a instrução explícita de substituir o projeto prevalece sobre a recomendação genérica de preservar funcionalidades antigas. Histórico Git e volumes existentes preservados.
- Monólito Laravel 12 com domínios em app/Domains; modelos compartilhados em app/Models quando representam relações entre domínios.
- Inertia 2 e React 19; conteúdo TipTap JSON, renderizado por lista permitida, sem aceitar HTML ativo.
- Sessões no banco; Redis para cache e filas; notificações persistentes nativas.
- Classificados gratuitos; preço inteiro em centavos e negociação privada sem intermediação.
- Credenciais de demonstração apenas local/testing; seed de produção apenas taxonomia e documentos institucionais provisórios.
- Dependências verificadas por constraints Composer e peer dependencies npm antes da instalação. Laravel permanece na série 12.

- Compose local padrão passou a usar imagens com código/asset incorporados. Docker Desktop apresentou sincronização inconsistente em bind mounts, expondo trechos de arquivos e manifest antigo; o modo opcional compose.dev.yaml mantém HMR onde o compartilhamento funciona corretamente.
- Os testes E2E foram executados primeiro no servidor PHP local com PostgreSQL/Redis/Mailpit em containers para isolar a sincronização; a imagem consolidada será validada novamente.

- PHPUnit força env e server e utiliza chave exclusivamente de teste. TestCase recusa banco de aplicação antes de RefreshDatabase: só SQLite :memory: ou PostgreSQL phronesis_test. A proteção foi adicionada após uma execução no container atingir a demonstração local; bases legadas não foram acessadas.
- Rollback das migrations de domínio foi corrigido e exercitado em PostgreSQL isolado, sem reutilizar o banco da aplicação.
