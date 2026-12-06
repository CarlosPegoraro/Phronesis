import type { ReactNode } from 'react';
import type { Content as ContentNode } from '../types';
import katex from 'katex';
export function Content({ document }: { document: ContentNode }) {
  function render(node: ContentNode, key: number): ReactNode {
    const children = node.content?.map((c, i) => render(c, i));
    switch (node.type) {
      case 'doc':
        return (
          <div key={key} className="prose">
            {children}
          </div>
        );
      case 'text': {
        let text: ReactNode = node.text ?? '';
        for (const mark of node.marks ?? []) {
          if (mark.type === 'bold') text = <strong>{text}</strong>;
          if (mark.type === 'italic') text = <em>{text}</em>;
          if (mark.type === 'strike') text = <s>{text}</s>;
          if (mark.type === 'code') text = <code>{text}</code>;
          if (
            mark.type === 'link' &&
            String(mark.attrs?.href).startsWith('https://')
          )
            text = (
              <a
                href={String(mark.attrs?.href)}
                target="_blank"
                rel="noopener noreferrer nofollow"
              >
                {text}
              </a>
            );
        }
        return <span key={key}>{text}</span>;
      }
      case 'paragraph':
        return <p key={key}>{children}</p>;
      case 'heading':
        return node.attrs?.level === 2 ? (
          <h2 key={key}>{children}</h2>
        ) : (
          <h3 key={key}>{children}</h3>
        );
      case 'bulletList':
        return <ul key={key}>{children}</ul>;
      case 'orderedList':
        return <ol key={key}>{children}</ol>;
      case 'listItem':
        return <li key={key}>{children}</li>;
      case 'blockquote':
        return <blockquote key={key}>{children}</blockquote>;
      case 'codeBlock':
        return (
          <pre key={key}>
            <code>{children}</code>
          </pre>
        );
      case 'hardBreak':
        return <br key={key} />;
      case 'horizontalRule':
        return <hr key={key} />;
      case 'table':
        return (
          <div key={key} className="table-scroll">
            <table>
              <tbody>{children}</tbody>
            </table>
          </div>
        );
      case 'tableRow':
        return <tr key={key}>{children}</tr>;
      case 'tableHeader':
        return <th key={key}>{children}</th>;
      case 'tableCell':
        return <td key={key}>{children}</td>;
      case 'image':
        return /^\/anexos\/\d+(?:\?inline=1)?$/.test(
          String(node.attrs?.src),
        ) ? (
          <img
            key={key}
            src={String(node.attrs?.src).split('?')[0] + '?inline=1'}
            alt={String(node.attrs?.alt ?? 'Imagem anexada')}
            loading="lazy"
            style={{ maxWidth: '100%' }}
          />
        ) : null;
      case 'inlineMath':
      case 'blockMath': {
        let html = '';
        try {
          html = katex.renderToString(String(node.attrs?.latex ?? ''), {
            throwOnError: false,
            trust: false,
            strict: 'error',
            displayMode: node.type === 'blockMath',
            maxExpand: 100,
            maxSize: 10,
          });
        } catch {
          return <code key={key}>Fórmula inválida</code>;
        }
        return <span key={key} dangerouslySetInnerHTML={{ __html: html }} />;
      }
      default:
        return null;
    }
  }
  return render(document, 0);
}
