import { Head, Link, useForm } from '@inertiajs/react';
import { Button } from '../components/ui/button';
import { Field, Errors } from '../components/common';
export default function Auth({
  mode,
  token = '',
  email = '',
  status,
}: {
  mode: string;
  token?: string;
  email?: string;
  status?: string;
}) {
  const form = useForm({
    name: '',
    username: '',
    email,
    password: '',
    password_confirmation: '',
    remember: false,
    terms: false,
    token,
  });
  const title = (
    {
      login: 'Bem-vindo de volta',
      register: 'Faça parte do Phronesis',
      forgot: 'Recuperar senha',
      reset: 'Crie uma nova senha',
      verify: 'Verifique seu e-mail',
    } as Record<string, string>
  )[mode];
  return (
    <div className="auth-wrap">
      <Head title={title} />
      <h1>{title}</h1>
      <p>Conhecimento que se constrói em comunidade.</p>
      <section className="panel">
        {status && (
          <div role="status" className="notice">
            {status}
          </div>
        )}
        <Errors errors={form.errors} />
        {mode === 'verify' ? (
          <>
            <p>
              Enviamos um link para seu e-mail. A verificação é necessária para
              publicar, comentar, anunciar e enviar mensagens.
            </p>
            <Button
              disabled={form.processing}
              onClick={() => form.post('/email/reenviar')}
            >
              Reenviar e-mail de verificação
            </Button>
            <p className="auth-link">
              <Link href="/agora">Continuar explorando</Link>
            </p>
          </>
        ) : (
          <form
            onSubmit={(e) => {
              e.preventDefault();
              form.post(
                (
                  {
                    login: '/entrar',
                    register: '/cadastro',
                    forgot: '/recuperar-senha',
                    reset: '/redefinir-senha',
                  } as Record<string, string>
                )[mode],
                {
                  onFinish: () =>
                    form.reset('password', 'password_confirmation'),
                },
              );
            }}
          >
            {mode === 'register' && (
              <>
                <Field label="Seu nome">
                  <input
                    autoComplete="name"
                    required
                    value={form.data.name}
                    onChange={(e) => form.setData('name', e.target.value)}
                  />
                </Field>
                <Field label="Nome de usuário">
                  <input
                    autoComplete="username"
                    required
                    pattern="[a-z0-9_]{3,30}"
                    value={form.data.username}
                    onChange={(e) => form.setData('username', e.target.value)}
                    placeholder="seu_nome"
                  />
                  <small>
                    De 3 a 30 letras minúsculas, números ou sublinhado.
                  </small>
                </Field>
              </>
            )}
            <Field label="E-mail">
              <input
                type="email"
                autoComplete="email"
                required
                value={form.data.email}
                onChange={(e) => form.setData('email', e.target.value)}
              />
            </Field>
            {mode !== 'forgot' && (
              <Field label="Senha">
                <input
                  type="password"
                  autoComplete={
                    mode === 'login' ? 'current-password' : 'new-password'
                  }
                  minLength={mode === 'login' ? undefined : 10}
                  required
                  value={form.data.password}
                  onChange={(e) => form.setData('password', e.target.value)}
                />
                {mode !== 'login' && (
                  <small>
                    No mínimo 10 caracteres, incluindo letras e números.
                  </small>
                )}
              </Field>
            )}
            {['register', 'reset'].includes(mode) && (
              <Field label="Confirmar senha">
                <input
                  type="password"
                  autoComplete="new-password"
                  required
                  value={form.data.password_confirmation}
                  onChange={(e) =>
                    form.setData('password_confirmation', e.target.value)
                  }
                />
              </Field>
            )}
            {mode === 'login' && (
              <label className="check">
                <input
                  type="checkbox"
                  checked={form.data.remember}
                  onChange={(e) => form.setData('remember', e.target.checked)}
                />
                Manter conectado
              </label>
            )}
            {mode === 'register' && (
              <label className="check">
                <input
                  type="checkbox"
                  required
                  checked={form.data.terms}
                  onChange={(e) => form.setData('terms', e.target.checked)}
                />
                <span>
                  Li e aceito os <Link href="/termos">termos de uso</Link> e a{' '}
                  <Link href="/privacidade">política de privacidade</Link>.
                </span>
              </label>
            )}
            <Button className="full" disabled={form.processing}>
              {form.processing
                ? 'Aguarde…'
                : (
                    {
                      login: 'Entrar',
                      register: 'Criar conta',
                      forgot: 'Enviar link',
                      reset: 'Redefinir senha',
                    } as Record<string, string>
                  )[mode]}
            </Button>
          </form>
        )}
      </section>
      <div className="auth-link">
        {mode === 'login' ? (
          <>
            <Link href="/recuperar-senha">Esqueci minha senha</Link>
            <p>
              Ainda não tem conta? <Link href="/cadastro">Cadastre-se</Link>
            </p>
          </>
        ) : (
          <Link href="/entrar">Voltar para entrar</Link>
        )}
      </div>
    </div>
  );
}
