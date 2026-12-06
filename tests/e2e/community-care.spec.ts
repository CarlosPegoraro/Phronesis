import { expect, test, type Page } from '@playwright/test';

async function login(page: Page, user: string) {
  await page.goto('/entrar');
  await page
    .getByLabel('E-mail', { exact: true })
    .fill(user + '@phronesis.test');
  await page.getByLabel('Senha', { exact: true }).fill('Phronesis123!');
  await page.getByRole('button', { name: 'Entrar', exact: true }).click();
  await expect(page).toHaveURL(/agora/);
}

test('onboarding busca, recomenda, mantém escolhas e permite limpar todas', async ({
  page,
}) => {
  const username = 'care_' + Date.now();
  await page.goto('/cadastro');
  await page
    .getByLabel('Seu nome', { exact: true })
    .fill('Pessoa de teste do onboarding');
  await page.getByLabel('Nome de usuário', { exact: true }).fill(username);
  await page
    .getByLabel('E-mail', { exact: true })
    .fill(username + '@example.test');
  await page.getByLabel('Senha', { exact: true }).fill('SecureE2E123!');
  await page
    .getByLabel('Confirmar senha', { exact: true })
    .fill('SecureE2E123!');
  await page.getByRole('checkbox').check();
  await page.getByRole('button', { name: 'Criar conta', exact: true }).click();
  await expect(page).toHaveURL(/onboarding/);
  await page.getByLabel('Curso', { exact: true }).fill('Ciência da Computação');
  await page.getByLabel('Curso', { exact: true }).press('Tab');
  await page.getByLabel('Ciências Exatas e da Terra', { exact: true }).check();
  const suggestions = page.getByRole('region', { name: 'Sugestões para você' });
  await expect(
    suggestions.getByText('Relacionado ao seu curso', { exact: false }),
  ).toBeVisible();
  await suggestions
    .getByRole('checkbox', { name: 'Ciência da Computação', exact: true })
    .check();
  const chosen = page.locator('[aria-label="Comunidades escolhidas"]');
  await expect(
    chosen.getByRole('button', {
      name: 'Remover Ciência da Computação',
      exact: true,
    }),
  ).toBeVisible();
  await page
    .getByLabel('Buscar comunidades por curso ou tema')
    .fill('biologia');
  const results = page.locator('[aria-label="Resultados da busca"]');
  await results
    .getByRole('checkbox', { name: 'Ciências Biológicas', exact: true })
    .check();
  await page
    .getByLabel('Buscar comunidades por curso ou tema')
    .fill('engenharia');
  await expect(results).toHaveAttribute('aria-busy', 'false');
  await expect(results.getByRole('checkbox').first()).toHaveAccessibleName(
    /Engenharia/,
  );
  const pagination = page.getByRole('navigation', {
    name: 'Páginas da busca de comunidades',
  });
  await pagination
    .getByRole('button', { name: 'Próxima', exact: true })
    .click();
  await expect(pagination).toContainText('Página 2 de');
  await expect(chosen.getByRole('button')).toHaveCount(2);
  await page.screenshot({
    path: test.info().outputPath('onboarding.png'),
    fullPage: true,
  });
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBe(true);
  await page.route('**/descobrir-comunidades*', (route) => route.abort());
  await page
    .getByLabel('Buscar comunidades por curso ou tema')
    .fill('erro de rede');
  await expect(page.getByRole('alert')).toContainText('Tente novamente');
  await expect(chosen.getByRole('button')).toHaveCount(2);
  await page.unroute('**/descobrir-comunidades*');
  await page
    .getByRole('button', { name: 'Tentar novamente', exact: true })
    .click();
  await expect(
    page.getByText(
      'Nenhuma comunidade encontrada. Experimente outro nome ou área.',
    ),
  ).toBeVisible();
  await page
    .getByRole('button', { name: 'Salvar e ir para a Ágora', exact: true })
    .click();
  await expect(page).toHaveURL(/agora/);
  await page.goto('/configuracoes');
  await expect(chosen.getByRole('button')).toHaveCount(2);
  await expect(page.getByLabel('Curso', { exact: true })).toHaveValue(
    'Ciência da Computação',
  );
  await chosen
    .getByRole('button', { name: 'Remover Ciência da Computação', exact: true })
    .click();
  await chosen
    .getByRole('button', { name: 'Remover Ciências Biológicas', exact: true })
    .click();
  await page
    .getByRole('button', { name: 'Salvar e ir para a Ágora', exact: true })
    .click();
  await expect(page).toHaveURL(/agora/);
  await page.goto('/configuracoes');
  await expect(chosen.getByRole('button')).toHaveCount(0);
});

test('admin atribui equipe e o moderador edita apenas sua comunidade', async ({
  page,
  browser,
}) => {
  await login(page, 'admin');
  await page.goto('/comunidades/engenharia-acustica');
  await page
    .getByRole('link', { name: 'Gerenciar regras e moderação', exact: true })
    .click();
  await expect(page).toHaveURL(/\/gestao$/);
  const managementUrl = page.url();
  const oldRules = await page
    .getByLabel('Regras da comunidade', { exact: true })
    .inputValue();
  const oldDescription = await page
    .getByLabel('Descrição da comunidade', { exact: true })
    .inputValue();
  await page.getByLabel('Pesquisar moderador').fill('moderator_demo');
  const responsible = page.getByLabel('Responsável', { exact: true });
  await expect(
    responsible.locator('option').filter({ hasText: 'moderator_demo' }),
  ).toHaveCount(1);
  await responsible.selectOption({ label: 'Moderador Demo · @moderator_demo' });
  await page
    .getByLabel('Motivo da atribuição')
    .fill('Atribuição temporária para validar a gestão da comunidade.');
  await page
    .getByRole('button', { name: 'Atribuir moderador', exact: true })
    .click();
  await expect(
    page.getByText('Equipe de moderação atualizada.', { exact: true }),
  ).toBeVisible();
  await expect(
    page.getByLabel('Motivo para remover Moderador Demo', { exact: true }),
  ).toBeVisible();
  const moderatorPage = await browser.newPage();
  await page.screenshot({
    path: test.info().outputPath('community-management.png'),
    fullPage: true,
  });
  await login(moderatorPage, 'moderator');
  await moderatorPage.goto(managementUrl);
  await expect(
    moderatorPage.getByRole('heading', {
      name: 'Descrição e regras',
      exact: true,
    }),
  ).toBeVisible();
  await expect(
    moderatorPage.getByRole('button', {
      name: 'Atribuir moderador',
      exact: true,
    }),
  ).toHaveCount(0);
  const rules =
    'Respeite as pessoas e cite as fontes. Diretriz validada no teste ' +
    Date.now() +
    '.';
  await moderatorPage
    .getByLabel('Regras da comunidade', { exact: true })
    .fill(rules);
  await moderatorPage
    .getByLabel('Motivo da alteração das regras')
    .fill('Revisão temporária para validar a edição por responsável.');
  await moderatorPage
    .getByRole('button', { name: 'Salvar descrição e regras', exact: true })
    .click();
  await expect(
    moderatorPage.getByText('Descrição e regras atualizadas.', { exact: true }),
  ).toBeVisible();
  await moderatorPage
    .getByRole('link', { name: 'Voltar à comunidade', exact: true })
    .click();
  await expect(
    moderatorPage.getByRole('region', { name: 'Regras da comunidade' }),
  ).toContainText(rules);
  await expect(
    moderatorPage.getByRole('region', { name: 'Equipe de moderação' }),
  ).toContainText('Moderador Demo');
  await page.goto(managementUrl);
  await page
    .getByLabel('Descrição da comunidade', { exact: true })
    .fill(oldDescription);
  await page.getByLabel('Regras da comunidade', { exact: true }).fill(oldRules);
  await page
    .getByLabel('Motivo da alteração das regras')
    .fill('Restauração das diretrizes após a verificação automatizada.');
  await page
    .getByRole('button', { name: 'Salvar descrição e regras', exact: true })
    .click();
  await expect(
    page.getByText('Descrição e regras atualizadas.', { exact: true }),
  ).toBeVisible();
  await page
    .getByLabel('Motivo para remover Moderador Demo', { exact: true })
    .fill('Remoção da atribuição temporária após o teste.');
  await page
    .getByRole('button', { name: 'Remover da equipe', exact: true })
    .click();
  await expect(
    page.getByLabel('Motivo para remover Moderador Demo', { exact: true }),
  ).toHaveCount(0);
  await moderatorPage.close();
  await page.goto('/admin/revisao-comunidades?q=acustica');
  await expect(
    page.getByRole('heading', { name: 'Revisão das comunidades', exact: true }),
  ).toBeVisible();
  const card = page
    .locator('article')
    .filter({ hasText: 'Engenharia Acústica' });
  await card
    .getByLabel('Motivo da revisão de Engenharia Acústica', { exact: true })
    .fill('Conferência da classificação acadêmica da comunidade.');
  await card
    .getByRole('button', { name: 'Salvar área acadêmica', exact: true })
    .click();
  await expect(
    page.getByText('Área acadêmica revisada.', { exact: true }),
  ).toBeVisible();
});
