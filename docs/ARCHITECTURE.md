# Arquitetura
Monólito modular com sessão/CSRF Laravel e páginas React via Inertia.
- Identity: registro, verificação, recuperação, perfil, interesses e bloqueios.
- Community: comunidades públicas, membros e propostas.
- Publishing: publicações, SavePost transacional, ContentSanitizer, comentários, úteis, favoritos, referências e anexos.
- Marketplace: catálogo, edições, classificados e Isbn.
- Messaging: conversas, participantes, mensagens, leitura e notificações.
- Search: consultas parametrizadas com escopo.
- Moderation: denúncias e decisões por comunidade.
- Administration: gestão via Gate, indicadores reais e auditoria.

Models compartilhados representam relações entre domínios; Notifications nativas são enfileiradas. Não há API pública independente.
Fluxo: rota → middleware → Form Request/validação → Policy/Gate → transação/Eloquent → Inertia/React.
Não se aceita mass assignment de atributos arbitrários. Administração usa lista fechada de recursos/campos.

PostgreSQL principal; SQLite in-memory para testes rápidos; CI também usa PostgreSQL. Redis para cache/fila; sessões no banco; worker de notificações e scheduler de limpeza. Poll de mensagens a cada 15s somente com página visível.

Conteúdo é JSON TipTap com nós permitidos. React escapa texto. Apenas saída KaTeX com trust:false usa HTML gerado. Não se aceita HTML ativo do cliente.
Sem serviços pagos obrigatórios. Mailpit somente local; produção exige SMTP próprio.

Limitações: identidade acadêmica simplificada em campos de conta; três papéis fixos; instituições/vínculos múltiplos normalizados, permissões granulares e SSR ainda pendentes.
