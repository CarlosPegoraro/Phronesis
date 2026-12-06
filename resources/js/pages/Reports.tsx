import { Head, useForm } from '@inertiajs/react';
import type { Pagination } from '../types';
import { statusLabels } from '../types';
import { Errors, Field, Empty, Pager } from '../components/common';
import { Button } from '../components/ui/button';
interface Report {
  id: number;
  target_type: string;
  target_id: number;
  target_preview: string;
  reason: string;
  description: string;
  status: string;
  decision?: string;
}
const reasons: Record<string, string> = {
  spam: 'Spam',
  harassment: 'Assédio',
  discrimination: 'Discriminação',
  personal_attack: 'Ataque pessoal',
  copyright: 'Direitos autorais',
  fraud: 'Fraude',
  inappropriate: 'Conteúdo impróprio',
  privacy: 'Exposição de dados',
  other: 'Outro',
};
export default function Reports({ reports }: { reports: Pagination<Report> }) {
  return (
    <>
      <Head title="Denúncias" />
      <div className="page-heading">
        <div>
          <span className="eyebrow">Moderação humana</span>
          <h1>Denúncias</h1>
          <p>Decisões exigem justificativa e são registradas na auditoria.</p>
        </div>
      </div>
      {reports.data.map((r) => (
        <ReportRow key={r.id} report={r} />
      ))}
      {!reports.data.length && (
        <Empty>Nenhuma denúncia disponível no seu escopo.</Empty>
      )}
      <Pager page={reports} />
    </>
  );
}
function ReportRow({ report }: { report: Report }) {
  const form = useForm({ action: 'review', reason: '' });
  return (
    <article className="panel">
      <span className="badge">{statusLabels[report.status]}</span>
      <h2 style={{ margin: '15px 0' }}>
        Denúncia #{report.id} · {reasons[report.reason] ?? report.reason}
      </h2>
      <small>
        Conteúdo #{report.target_id} ·{' '}
        {
          (
            {
              post: 'Publicação',
              comment: 'Comentário',
              listing: 'Anúncio',
              message: 'Mensagem',
              user: 'Usuário',
            } as Record<string, string>
          )[report.target_type]
        }
      </small>
      <blockquote
        style={{
          padding: 15,
          background: 'var(--color-muted)',
          margin: '15px 0',
          whiteSpace: 'pre-wrap',
          maxHeight: 250,
          overflow: 'auto',
        }}
      >
        {report.target_preview}
      </blockquote>
      <p>{report.description}</p>
      {report.decision && (
        <p className="notice">Decisão anterior: {report.decision}</p>
      )}
      <form
        onSubmit={(e) => {
          e.preventDefault();
          if (window.confirm('Registrar esta decisão de moderação?'))
            form.post('/admin/denuncias/' + report.id, {
              preserveScroll: true,
              onSuccess: () => form.reset('reason'),
            });
        }}
      >
        <Errors errors={form.errors} />
        <div className="form-grid">
          <Field label="Decisão">
            <select
              value={form.data.action}
              onChange={(e) => form.setData('action', e.target.value)}
            >
              {Object.entries({
                review: 'Iniciar análise',
                dismiss: 'Descartar denúncia',
                hide: 'Ocultar conteúdo',
                restore: 'Restaurar conteúdo',
                warn: 'Advertir usuário',
                suspend: 'Suspender por 7 dias (administrador)',
              }).map(([v, l]) => (
                <option value={v} key={v}>
                  {l}
                </option>
              ))}
            </select>
          </Field>
          <Field label="Justificativa">
            <textarea
              required
              minLength={10}
              value={form.data.reason}
              onChange={(e) => form.setData('reason', e.target.value)}
            />
          </Field>
        </div>
        <Button disabled={form.processing}>Registrar decisão</Button>
      </form>
    </article>
  );
}
