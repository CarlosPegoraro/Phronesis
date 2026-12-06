import { Link, router, usePage } from '@inertiajs/react';
import {
  Landmark,
  LayoutGrid,
  Users,
  BookOpen,
  Store,
  MessageSquare,
  Bell,
  User,
  Settings,
  Search,
  Menu,
  X,
  Bookmark,
  LogOut,
  Shield,
  PenLine,
} from 'lucide-react';
import { useState, type ReactNode } from 'react';
import type { Shared } from '../types';
import { Button } from './ui/button';
import ThemeToggle from './ThemeToggle';
export function Brand() {
  return (
    <Link href="/" className="brand">
      <img src="/logo.svg" alt="" width={40} height={40} />
      <span>
        Phronesis<small>COMUNIDADE ACADÊMICA</small>
      </span>
    </Link>
  );
}
const nav = [
  ['/agora', 'Ágora', LayoutGrid],
  ['/comunidades', 'Comunidades', Users],
  ['/estudos', 'Estudos', BookOpen],
  ['/sebo', 'Sebo acadêmico', Store],
  ['/mensagens', 'Mensagens', MessageSquare],
  ['/notificacoes', 'Notificações', Bell],
  ['/salvos', 'Itens salvos', Bookmark],
] as const;
export default function Layout({ children }: { children: ReactNode }) {
  const { auth, flash, myCommunities } = usePage<Shared>().props;
  const { url } = usePage();
  const [open, setOpen] = useState(false);
  const internal =
    Boolean(auth.user) &&
    url !== '/' &&
    !['/sobre', '/diretrizes', '/termos', '/privacidade', '/contato'].includes(
      url.split('?')[0],
    );
  return (
    <>
      <a href="#main" className="skip-link">
        Ir para o conteúdo
      </a>
      <header className="topbar">
        <Brand />
        <form className="global-search" action="/pesquisa">
          <Search size={18} />
          <input
            aria-label="Pesquisar no Phronesis"
            name="q"
            placeholder="O que você quer descobrir?"
          />
          <button type="submit" aria-label="Pesquisar">
            <ArrowIcon />
          </button>
        </form>
        <div className="header-actions">
          <ThemeToggle />
          {auth.user ? (
            <>
              <Link
                href="/notificacoes"
                className="notification-link"
                aria-label={auth.unread + ' notificações não lidas'}
              >
                <Bell size={20} />
                {auth.unread > 0 && <span>{auth.unread}</span>}
              </Link>
              <Link
                href={'/perfil/' + auth.user.username}
                className="account-name"
              >
                {auth.user.name.split(' ')[0]}
              </Link>
              <button
                className="mobile-menu"
                aria-expanded={open}
                aria-label="Abrir navegação"
                onClick={() => setOpen(!open)}
              >
                {open ? <X /> : <Menu />}
              </button>
            </>
          ) : (
            <>
              <Link href="/entrar">Entrar</Link>
              <Button asChild>
                <Link href="/cadastro">Criar conta</Link>
              </Button>
            </>
          )}
        </div>
      </header>
      {flash.success && (
        <div className="toast" role="status">
          {flash.success}
        </div>
      )}
      {flash.error && (
        <div className="error-box" role="alert">
          {flash.error}
        </div>
      )}
      {internal ? (
        <div className="app-grid">
          <aside className={'sidebar ' + (open ? 'is-open' : '')}>
            <nav aria-label="Principal">
              {nav.map(([href, label, Icon]) => (
                <Link
                  onClick={() => setOpen(false)}
                  href={href}
                  key={href}
                  className={url.startsWith(href) ? 'selected' : ''}
                >
                  <Icon size={19} />
                  {label}
                  {href === '/notificacoes' && auth.unread > 0 && (
                    <span className="count">{auth.unread}</span>
                  )}
                </Link>
              ))}
              <Link href={'/perfil/' + auth.user?.username}>
                <User size={19} />
                Meu perfil
              </Link>
              <Link href="/configuracoes">
                <Settings size={19} />
                Configurações
              </Link>
              {['admin', 'moderator'].includes(auth.user?.role ?? '') && (
                <Link
                  href={
                    auth.user?.role === 'admin' ? '/admin' : '/admin/denuncias'
                  }
                >
                  <Shield size={19} />
                  Administração
                </Link>
              )}
            </nav>
            <div className="sidebar-section">
              <small>MINHAS COMUNIDADES</small>
              {myCommunities.map((c) => (
                <Link key={c.id} href={'/comunidades/' + c.slug}>
                  <span className="community-dot" />
                  {c.name}
                </Link>
              ))}
              {myCommunities.length === 0 && (
                <p>Encontre seu espaço de diálogo.</p>
              )}
            </div>
            <Button asChild className="full">
              <Link href="/publicacoes/criar">
                <PenLine size={16} /> Nova publicação
              </Link>
            </Button>
            <button
              className="logout text-button"
              onClick={() => router.post('/sair')}
            >
              <LogOut size={16} />
              Sair da conta
            </button>
            <p className="sidebar-motto">
              Conhecimento que se constrói
              <br />
              em comunidade.
            </p>
          </aside>
          <main id="main" className="app-main">
            {!auth.user?.email_verified_at && (
              <div className="notice">
                Verifique seu e-mail para publicar e conversar.{' '}
                <Link href="/email/verificar">Verificar e-mail</Link>
              </div>
            )}
            {children}
          </main>
        </div>
      ) : (
        <main id="main">{children}</main>
      )}
      {!internal && (
        <footer>
          <Brand />
          <p>Conhecimento que se constrói em comunidade.</p>
          <nav>
            {[
              ['sobre', 'Sobre'],
              ['diretrizes', 'Diretrizes'],
              ['termos', 'Termos de uso'],
              ['privacidade', 'Privacidade'],
              ['contato', 'Contato e suporte'],
            ].map(([href, label]) => (
              <Link key={href} href={'/' + href}>
                {label}
              </Link>
            ))}
          </nav>
          <small>© {new Date().getFullYear()} Phronesis</small>
        </footer>
      )}
    </>
  );
}
function ArrowIcon() {
  return <Landmark size={17} />;
}
