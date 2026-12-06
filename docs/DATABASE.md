# Banco de dados
Migrations são fonte do schema. Foreign keys e chaves compostas em membros/moderadores/interesses/bloqueios/seguidores/úteis/favoritos. Preço inteiro positivo; ISBN13 canônico único; conversa por par/anúncio; resposta aceita com índice parcial único.
JSON reservado a TipTap, notificações e metadados de auditoria.
Identidade acadêmica simplificada em users; múltiplas instituições/vínculos normalizados pendentes. Nenhuma tabela de pagamentos, cursos ou voz.
PostgreSQL: índice GIN em to_tsvector de título/texto. Extensões pg_trgm/unaccent opcionais, sem instalação automática. Fallback lower/LIKE parametrizado. Mensagens nunca entram na busca.

## Diagrama ER
~~~mermaid
erDiagram
 users ||--o{ posts : authors
 users ||--o{ comments : writes
 users ||--o{ user_interests : chooses
 academic_areas ||--o{ user_interests : classifies
 academic_areas o|--o{ academic_areas : parent
 academic_areas ||--o{ communities : classifies
 academic_areas ||--o{ posts : classifies
 communities ||--o{ community_memberships : contains
 users ||--o{ community_memberships : joins
 communities ||--o{ community_moderators : assigns
 users ||--o{ community_moderators : moderates
 communities o|--o{ posts : hosts
 posts ||--o{ comments : receives
 comments o|--o{ comments : replies
 posts ||--o{ post_reactions : receives
 users ||--o{ post_reactions : contributes
 comments ||--o{ comment_reactions : receives
 users ||--o{ comment_reactions : contributes
 posts ||--o{ post_bookmarks : saved
 users ||--o{ post_bookmarks : saves
 posts ||--o{ post_references : cites
 posts ||--o{ post_attachments : attaches
 posts ||--o{ post_tags : labels
 tags ||--o{ post_tags : labels
 users ||--o{ user_follows : follows
 users ||--o{ user_blocks : blocks
 users ||--o{ community_requests : proposes
 books ||--o{ book_editions : editions
 books ||--o{ book_authors : authored
 authors ||--o{ book_authors : writes
 books o|--o{ posts : relates
 books ||--o{ book_listings : advertises
 book_editions o|--o{ book_listings : identifies
 users ||--o{ book_listings : sells
 book_listings ||--o{ book_listing_images : illustrates
 book_listings o|--o{ conversations : relates
 conversations ||--o{ conversation_participants : includes
 users ||--o{ conversation_participants : participates
 conversations ||--o{ messages : contains
 users ||--o{ messages : sends
 users ||--o{ reports : submits
 reports o|--o{ moderation_actions : resolves
 users ||--o{ moderation_actions : performs
 users o|--o{ audit_logs : audits
 users ||--o{ notifications : receives
 legal_documents ||--o{ legal_acceptances : versioned
 users ||--o{ legal_acceptances : accepts
~~~
reports.target_type/target_id usa lista fechada de entidades, justificada pela denúncia centralizada. notifications usa morph nativo. settings é chave/valor textual. Sessões/jobs/failed_jobs/cache têm migrations nativas.
