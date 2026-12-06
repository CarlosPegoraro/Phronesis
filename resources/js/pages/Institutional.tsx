import { Head } from '@inertiajs/react';
export default function Institutional({
  document,
  supportEmail,
}: {
  supportEmail?: string | null;
  document: {
    title: string;
    version: string;
    body: string;
    requires_review: boolean;
  };
}) {
  return (
    <article className="public-container narrow">
      <Head title={document.title} />
      <span className="eyebrow">Phronesis</span>
      <h1>{document.title}</h1>
      {document.requires_review && (
        <p className="notice" style={{ marginTop: 25 }}>
          Texto provisório, pendente de revisão jurídica antes da produção.
          Versão {document.version}.
        </p>
      )}
      <div className="prose" style={{ whiteSpace: 'pre-wrap', marginTop: 30 }}>
        {document.body}
      </div>
      {supportEmail && (
        <p className="panel">
          <a className="text-button" href={'mailto:' + supportEmail}>
            Fale com o suporte: {supportEmail}
          </a>
        </p>
      )}
    </article>
  );
}
