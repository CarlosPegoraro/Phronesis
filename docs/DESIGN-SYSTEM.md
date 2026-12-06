# Design system
Templo SVG substituível em public/logo.svg; Cormorant Garamond nos títulos e Inter na interface. Fontes locais via @fontsource, sob SIL OFL; preservar licenças distribuídas nos pacotes.

Tokens em resources/css/app.css: background #FAF9F6; surface branco; foreground #252A32; primary #806331 para contraste; accent #B69A60; secondary #A6ABB0; muted #F5F3EE; border #E8E3D9; success #276341; warning #805514; destructive #A33333.

Button segue padrão shadcn/ui com Radix Slot, CVA e tailwind-merge. Field/Errors centralizam rótulos/feedback; Cards, Empty e Pager compartilhados.

Header persistente; sidebar recolhível mobile; Ágora em três colunas desktop. Foco visível, skip link, formulários semânticos, estado de processamento, reduced-motion, denúncia em diálogo e confirmação nativa de ações destrutivas.
WCAG 2.2 AA é objetivo. Auditoria completa de contraste, foco modal, leitor de tela e teclado permanece pendente. Não há certificação.
