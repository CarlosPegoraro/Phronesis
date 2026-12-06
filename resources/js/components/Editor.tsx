import { useEditor, EditorContent } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import { TableKit } from '@tiptap/extension-table';
import Image from '@tiptap/extension-image';
import Mathematics from '@tiptap/extension-mathematics';
import type { Content } from '../types';
export default function Editor({
  value,
  onChange,
}: {
  value: Content;
  onChange: (content: Content) => void;
}) {
  const editor = useEditor({
    extensions: [
      StarterKit.configure({
        heading: { levels: [2, 3] },
        link: { openOnClick: false, protocols: ['https'] },
      }),
      TableKit,
      Image,
      Mathematics.configure({
        katexOptions: { trust: false, throwOnError: false },
      }),
    ],
    content: value,
    onUpdate: ({ editor }) => onChange(editor.getJSON()),
    editorProps: {
      attributes: {
        'aria-label': 'Conteúdo da publicação',
        role: 'textbox',
        'aria-multiline': 'true',
      },
    },
  });
  if (!editor)
    return <div className="skeleton" aria-label="Carregando editor" />;
  const items: [string, () => void][] = [
    [
      'Título',
      () => {
        editor.chain().focus().toggleHeading({ level: 2 }).run();
      },
    ],
    [
      'Negrito',
      () => {
        editor.chain().focus().toggleBold().run();
      },
    ],
    [
      'Itálico',
      () => {
        editor.chain().focus().toggleItalic().run();
      },
    ],
    [
      'Lista',
      () => {
        editor.chain().focus().toggleBulletList().run();
      },
    ],
    [
      'Numeração',
      () => {
        editor.chain().focus().toggleOrderedList().run();
      },
    ],
    [
      'Citação',
      () => {
        editor.chain().focus().toggleBlockquote().run();
      },
    ],
    [
      'Código',
      () => {
        editor.chain().focus().toggleCodeBlock().run();
      },
    ],
    [
      'Tabela',
      () => {
        editor
          .chain()
          .focus()
          .insertTable({ rows: 3, cols: 3, withHeaderRow: true })
          .run();
      },
    ],
    [
      'Link',
      () => {
        const href = window.prompt('Endereço seguro (https://)');
        if (href?.startsWith('https://'))
          editor.chain().focus().setLink({ href }).run();
      },
    ],
    [
      'Fórmula',
      () => {
        const latex = window.prompt('Fórmula em LaTeX', 'E = mc^2');
        if (latex) editor.chain().focus().insertInlineMath({ latex }).run();
      },
    ],
    [
      'Imagem anexada',
      () => {
        const src = window.prompt(
          'Endereço do anexo (/anexos/ID). Salve e anexe a imagem primeiro.',
        );
        if (src?.startsWith('/anexos/'))
          editor.chain().focus().setImage({ src, alt: 'Imagem anexada' }).run();
      },
    ],
  ];
  return (
    <>
      <div className="editor-toolbar" role="toolbar" aria-label="Formatação">
        {items.map(([label, action]) => (
          <button key={label} type="button" onClick={action}>
            {label}
          </button>
        ))}
      </div>
      <EditorContent editor={editor} />
    </>
  );
}
