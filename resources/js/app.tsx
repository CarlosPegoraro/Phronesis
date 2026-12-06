import '../css/app.css';
import '@fontsource/inter/latin-400.css';
import '@fontsource/inter/latin-500.css';
import '@fontsource/inter/latin-600.css';
import '@fontsource/cormorant-garamond/latin-500.css';
import '@fontsource/cormorant-garamond/latin-600.css';
import 'katex/dist/katex.min.css';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import type { ReactElement, ReactNode } from 'react';
import Layout from './components/Layout';
const pages = import.meta.glob<{
  default: ((props: never) => ReactElement) & {
    layout?: (page: ReactElement) => ReactNode;
  };
}>('./pages/*.tsx');
createInertiaApp({
  title: (title) => (title ? title + ' · Phronesis' : 'Phronesis'),
  resolve: async (name) => {
    const load = pages['./pages/' + name + '.tsx'];
    if (!load) throw new Error('Página não encontrada: ' + name);
    const page = await load();
    page.default.layout ??= (page: ReactElement) => <Layout>{page}</Layout>;
    return page;
  },
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
  progress: { color: '#8E7445' },
});
