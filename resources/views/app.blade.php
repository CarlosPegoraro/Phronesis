<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#FAF9F6">
<script>
(() => {
  let preference = null;
  try { preference = localStorage.getItem('phronesis-theme'); } catch {}
  const theme = preference === 'light' || preference === 'dark'
    ? preference
    : window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  document.documentElement.dataset.theme = theme;
  document.querySelector('meta[name="theme-color"]').content = theme === 'dark' ? '#121016' : '#faf9f6';
})();
</script>
<meta name="description" content="Phronesis: conhecimento que se constrói em comunidade. Debates, estudos e livros para a comunidade acadêmica.">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:title" content="{{ config('app.name') }}">
<meta property="og:description" content="Conhecimento que se constrói em comunidade.">
<link rel="icon" type="image/svg+xml" href="/logo.svg">
@if(request()->user() || request()->is('admin*','mensagens*','configuracoes*','onboarding','email/*','publicacoes/*/editar','publicacoes/criar','anuncios/*'))
<meta name="robots" content="noindex,nofollow">
@endif
@viteReactRefresh
@vite('resources/js/app.tsx')
@inertiaHead
</head>
<body>@inertia</body>
</html>
