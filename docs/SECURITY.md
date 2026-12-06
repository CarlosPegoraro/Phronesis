# Segurança
Sessão Laravel/CSRF, hash de senha, regeneração no login, invalidação no logout, cookies HTTP-only/SameSite/Secure configurável. E-mail assinado e tokens nativos de reset. Outras sessões revogadas após redefinição.
Policies Post/BookListing/Conversation e Gate admin no servidor. Middleware impede conta suspensa. URLs não concedem acesso.
Limites: login 5/min por e-mail+IP; escrita 20/min; mensagem 15/min; denúncia 10/hora; recuperação 5/min; reenvio 1/min.

Editor com lista permitida e limites de profundidade/nós; HTTPS; sem scripts/iframes/eventos. KaTeX trust:false e expansão limitada. SVG não aceito.
Anexos privados: download autorizado, padrão 10MB, até 10 por post; PDF/TXT/JPEG/PNG/WebP com validação de MIME. Download forçado/nosniff. Fotos/avatar públicos com nomes gerados.
Não há antivírus. Reprocessamento de imagens, remoção de metadados e quotas completas ainda pendentes.

Produção: APP_DEBUG=false, HTTPS, SESSION_SECURE_COOKIE=true, SESSION_ENCRYPT=true, chave exclusiva e senha forte. TRUSTED_PROXIES apenas CIDRs do proxy; sem wildcard indiscriminado. Banco/Redis sem portas públicas.
Não registrar senha/token/corpo de conversa/exportação em logs. Auditoria não copia corpo de mensagem. Mailpit só local.
Pendente: CSP com nonce, revisão aprofundada de upload/XSS/concurrency e permissões granulares. Não há certificação.
