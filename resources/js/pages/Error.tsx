import { Head, Link } from '@inertiajs/react';
import { Button } from '../components/ui/button';
export default function Error({ status }: { status: number }) {
  const message: Record<number, string> = {
    403: 'Você não tem acesso a este conteúdo.',
    404: 'Este conteúdo não foi encontrado.',
    429: 'Muitas solicitações. Aguarde um momento e tente novamente.',
    500: 'Não foi possível concluir a operação. Tente novamente.',
    503: 'Estamos realizando uma manutenção. Volte em alguns instantes.',
  };
  return (
    <div className="public-container narrow">
      <Head title={String(status)}>
        <meta name="robots" content="noindex,nofollow" />
      </Head>
      <span className="eyebrow">Phronesis · {status}</span>
      <h1>{message[status] ?? 'Ocorreu um erro.'}</h1>
      <div className="actions">
        <Button asChild>
          <Link href="/">Ir para o início</Link>
        </Button>
        <Button variant="outline" onClick={() => window.location.reload()}>
          Tentar novamente
        </Button>
      </div>
    </div>
  );
}
