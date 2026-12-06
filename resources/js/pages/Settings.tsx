import { Head, Link, useForm, router } from '@inertiajs/react';
import type { User, Area, Community } from '../types';
import { Field, Errors } from '../components/common';
import { Button } from '../components/ui/button';
import CommunityPicker, { CourseInput } from '../components/CommunityPicker';
export default function Settings({
  profile,
  areas,
  interests,
  communities,
  joined,
  onboarding,
  blocked = [],
}: {
  profile: User & {
    email: string;
    searchable: boolean;
    show_location: boolean;
    notifications_enabled: boolean;
  };
  areas: Area[];
  interests: number[];
  communities: Community[];
  joined: number[];
  onboarding: boolean;
  blocked?: User[];
}) {
  const form = useForm({
    name: profile.name,
    username: profile.username,
    bio: profile.bio ?? '',
    academic_type: profile.academic_type ?? 'undergraduate',
    institution: profile.institution ?? '',
    course: profile.course ?? '',
    education: profile.education ?? '',
    location: profile.location ?? '',
    lattes_url: profile.lattes_url ?? '',
    orcid: profile.orcid ?? '',
    website: profile.website ?? '',
    searchable: profile.searchable,
    show_location: profile.show_location,
    notifications_enabled: profile.notifications_enabled,
    interests,
    communities: joined,
    sync_communities: true,
    avatar: null as File | null,
  });
  const security = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
  });
  const deletion = useForm({ password: '' });
  const emailChange = useForm({ email: profile.email, password: '' });
  const sessions = useForm({ password: '' });
  function toggle(key: 'interests' | 'communities', id: number) {
    form.setData(
      key,
      form.data[key].includes(id)
        ? form.data[key].filter((v) => v !== id)
        : [...form.data[key], id],
    );
  }
  return (
    <div className="narrow">
      <Head title={onboarding ? 'Construa seu perfil' : 'Configurações'} />
      <div className="page-heading">
        <div>
          <span className="eyebrow">
            {onboarding ? 'Seu primeiro encontro' : 'Sua conta'}
          </span>
          <h1>
            {onboarding ? 'Construa seu perfil acadêmico' : 'Configurações'}
          </h1>
          <p>
            Você pode complementar estas informações depois. Vínculos são
            autodeclarados.
          </p>
        </div>
      </div>
      <form
        onSubmit={(e) => {
          e.preventDefault();
          form.post('/configuracoes', { forceFormData: true });
        }}
      >
        <Errors errors={form.errors} />
        <section className="panel">
          <h2>1. Sua identidade</h2>
          <div className="form-grid" style={{ marginTop: 20 }}>
            <Field label="Nome">
              <input
                required
                value={form.data.name}
                onChange={(e) => form.setData('name', e.target.value)}
              />
            </Field>
            <Field label="Nome de usuário">
              <input
                required
                pattern="[a-z0-9_]{3,30}"
                value={form.data.username}
                onChange={(e) => form.setData('username', e.target.value)}
              />
            </Field>
          </div>
          <Field label="Foto de perfil (opcional)">
            <input
              type="file"
              accept=".png,.jpg,.jpeg,.webp"
              onChange={(e) =>
                form.setData('avatar', e.target.files?.[0] ?? null)
              }
            />
          </Field>
          <Field label="Breve apresentação">
            <textarea
              value={form.data.bio}
              maxLength={1500}
              onChange={(e) => form.setData('bio', e.target.value)}
            />
          </Field>
        </section>
        <section className="panel">
          <h2>2. Caminho acadêmico</h2>
          <p className="muted" style={{ margin: '10px 0 20px' }}>
            Informações autodeclaradas, sem verificação de credenciais.
          </p>
          <Field label="Seu vínculo">
            <select
              value={form.data.academic_type}
              onChange={(e) => form.setData('academic_type', e.target.value)}
            >
              {Object.entries({
                undergraduate: 'Estudante de graduação',
                postgraduate: 'Estudante de pós-graduação',
                professor: 'Professor',
                researcher: 'Pesquisador',
                professional: 'Profissional',
                other: 'Outro',
              }).map(([v, l]) => (
                <option value={v} key={v}>
                  {l}
                </option>
              ))}
            </select>
          </Field>
          <div className="form-grid">
            <CourseInput
              value={form.data.course}
              onChange={(value) => form.setData('course', value)}
            />
            {(
              [
                'institution',
                'education',
                'location',
                'lattes_url',
                'orcid',
                'website',
              ] as const
            ).map((key) => (
              <Field
                key={key}
                label={
                  {
                    institution: 'Instituição',
                    course: 'Curso',
                    education: 'Formação',
                    location: 'Cidade / estado (opcional)',
                    lattes_url: 'Currículo Lattes (https://lattes.cnpq.br/...)',
                    orcid: 'ORCID (0000-0000-0000-0000)',
                    website: 'Site pessoal (https://)',
                  }[key]
                }
              >
                <input
                  value={form.data[key]}
                  onChange={(e) => form.setData(key, e.target.value)}
                />
              </Field>
            ))}
          </div>
        </section>
        <section className="panel">
          <h2>3. Áreas de interesse</h2>
          <p className="muted" style={{ margin: '10px 0 20px' }}>
            Selecione os temas que despertam sua curiosidade.
          </p>
          {areas.map((a) => (
            <label className="check" key={a.id}>
              <input
                type="checkbox"
                checked={form.data.interests.includes(a.id)}
                onChange={() => toggle('interests', a.id)}
              />
              {a.name}
            </label>
          ))}
        </section>
        <section className="panel">
          <h2>4. Suas comunidades</h2>
          <p className="muted" style={{ margin: '10px 0 20px' }}>
            Escolha onde começar a participar.
          </p>
          <CommunityPicker
            areas={areas}
            initialChoices={communities}
            selectedIds={form.data.communities}
            onToggle={(id) => toggle('communities', id)}
            interests={form.data.interests}
            course={form.data.course}
          />
        </section>
        <section className="panel">
          <h2>Privacidade e preferências</h2>
          {(
            [
              ['searchable', 'Permitir que meu perfil apareça na pesquisa'],
              ['show_location', 'Exibir minha cidade no perfil'],
              ['notifications_enabled', 'Receber notificações de atividades'],
            ] as const
          ).map(([key, label]) => (
            <label className="check" key={key}>
              <input
                type="checkbox"
                checked={form.data[key]}
                onChange={(e) => form.setData(key, e.target.checked)}
              />
              {label}
            </label>
          ))}
          <Button disabled={form.processing}>
            {form.processing ? 'Salvando…' : 'Salvar e ir para a Ágora'}
          </Button>
          {onboarding && (
            <Link
              className="text-button"
              style={{ marginLeft: 15 }}
              href="/agora"
            >
              Completar depois
            </Link>
          )}
        </section>
      </form>
      {!onboarding && (
        <>
          <section className="panel">
            <h2>Segurança da conta</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                emailChange.post('/configuracoes/email', {
                  onSuccess: () => emailChange.reset('password'),
                });
              }}
            >
              <Errors errors={emailChange.errors} />
              <Field label="Novo e-mail">
                <input
                  type="email"
                  required
                  value={emailChange.data.email}
                  onChange={(e) => emailChange.setData('email', e.target.value)}
                />
              </Field>
              <Field label="Senha para alterar e-mail">
                <input
                  type="password"
                  required
                  autoComplete="current-password"
                  value={emailChange.data.password}
                  onChange={(e) =>
                    emailChange.setData('password', e.target.value)
                  }
                />
              </Field>
              <Button disabled={emailChange.processing}>
                Alterar e-mail e verificar
              </Button>
            </form>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                sessions.post('/configuracoes/sessoes', {
                  onSuccess: () => sessions.reset(),
                });
              }}
              style={{ margin: '25px 0' }}
            >
              <Errors errors={sessions.errors} />
              <Field label="Senha para encerrar outras sessões">
                <input
                  type="password"
                  required
                  autoComplete="current-password"
                  value={sessions.data.password}
                  onChange={(e) => sessions.setData('password', e.target.value)}
                />
              </Field>
              <Button variant="outline" disabled={sessions.processing}>
                Encerrar outras sessões
              </Button>
            </form>
            <p className="muted">{profile.email}</p>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                security.post('/configuracoes/senha', {
                  onSuccess: () => security.reset(),
                });
              }}
            >
              <Errors errors={security.errors} />
              <Field label="Senha atual">
                <input
                  type="password"
                  required
                  autoComplete="current-password"
                  value={security.data.current_password}
                  onChange={(e) =>
                    security.setData('current_password', e.target.value)
                  }
                />
              </Field>
              <Field label="Nova senha">
                <input
                  type="password"
                  required
                  minLength={10}
                  autoComplete="new-password"
                  value={security.data.password}
                  onChange={(e) => security.setData('password', e.target.value)}
                />
              </Field>
              <Field label="Confirmar nova senha">
                <input
                  type="password"
                  required
                  autoComplete="new-password"
                  value={security.data.password_confirmation}
                  onChange={(e) =>
                    security.setData('password_confirmation', e.target.value)
                  }
                />
              </Field>
              <Button disabled={security.processing}>
                Alterar senha e revogar outras sessões
              </Button>
            </form>
          </section>
          <section className="panel">
            <h2>Usuários bloqueados</h2>
            {blocked.length ? (
              blocked.map((u) => (
                <p key={u.id}>
                  {u.name}{' '}
                  <button
                    className="text-button"
                    onClick={() =>
                      router.delete('/usuarios/' + u.id + '/bloquear')
                    }
                  >
                    Desbloquear
                  </button>
                </p>
              ))
            ) : (
              <p className="muted">Você não bloqueou nenhum usuário.</p>
            )}
          </section>
          <section className="panel">
            <h2>Seus dados</h2>
            <p className="muted" style={{ margin: '12px 0' }}>
              Exporte seus dados pessoais em JSON. Ao excluir a conta, o perfil
              será anonimizado; contribuições já publicadas e mensagens
              permanecem para integridade das conversas, conforme a política
              provisória.
            </p>
            <a className="button button-outline" href="/configuracoes/exportar">
              Exportar meus dados
            </a>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                if (
                  window.confirm(
                    'Excluir sua conta e anonimizar seu perfil? Esta ação é irreversível.',
                  )
                )
                  deletion.delete('/configuracoes');
              }}
              style={{ marginTop: 25 }}
            >
              <Errors errors={deletion.errors} />
              <Field label="Confirme sua senha para excluir a conta">
                <input
                  type="password"
                  autoComplete="current-password"
                  required
                  value={deletion.data.password}
                  onChange={(e) => deletion.setData('password', e.target.value)}
                />
              </Field>
              <Button variant="destructive" disabled={deletion.processing}>
                Excluir minha conta
              </Button>
            </form>
          </section>
        </>
      )}
    </div>
  );
}
