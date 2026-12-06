import { Head, Link } from '@inertiajs/react';
export function AdminNav() {
  return (
    <nav className="admin-nav" aria-label="Administração">
      {Object.entries({
        '': 'Visão geral',
        usuarios: 'Usuários',
        categorias: 'Áreas',
        comunidades: 'Comunidades',
        'revisao-comunidades': 'Revisão das comunidades',
        publicacoes: 'Publicações',
        livros: 'Livros',
        edicoes: 'Edições',
        autores: 'Autores',
        anuncios: 'Anúncios',
        tags: 'Tags',
        denuncias: 'Denúncias',
        paginas: 'Páginas',
        auditoria: 'Auditoria',
        configuracoes: 'Configurações',
      }).map(([v, l]) => (
        <Link key={v} href={'/admin' + (v ? '/' + v : '')}>
          {l}
        </Link>
      ))}
    </nav>
  );
}
export default function Admin({
  metrics,
  days,
}: {
  metrics: Record<string, number>;
  days: number;
}) {
  return (
    <>
      <Head title="Administração" />
      <div className="page-heading">
        <div>
          <span className="eyebrow">Cuidado com a comunidade</span>
          <h1>Administração</h1>
        </div>
      </div>
      <AdminNav />
      <form action="/admin" className="filters">
        <label className="field">
          Período de novos cadastros
          <select name="days" defaultValue={days}>
            <option value={7}>7 dias</option>
            <option value={30}>30 dias</option>
            <option value={90}>90 dias</option>
          </select>
        </label>
        <button className="button button-outline">Atualizar</button>
      </form>
      <div className="metrics">
        {Object.entries(metrics).map(([key, value]) => (
          <article className="panel" key={key}>
            <strong>{value}</strong>
            <small>{key}</small>
          </article>
        ))}
      </div>
      <p className="muted" style={{ marginTop: 20 }}>
        Usuário ativo: conta habilitada com acesso registrado nos últimos 30
        dias.
      </p>
    </>
  );
}
