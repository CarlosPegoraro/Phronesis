import { expect, test } from '@playwright/test';

test('comunidades paginam em ordem alfabética e preservam filtros', async ({ page }) => {
  await page.goto('/comunidades');
  const cards = page.locator('.community-card');
  const status = page.getByRole('status');
  await expect(cards).toHaveCount(12);
  await expect(status).toContainText('Ordem alfabética (A–Z) · Página 1 de');
  const names = await cards.locator('h2').allTextContents();
  expect(names).toEqual([...names].sort((a, b) => a.localeCompare(b, 'pt-BR')));
  const first = names[0];
  await page.getByRole('navigation', { name: 'Paginação' }).first().getByRole('link', { name: 'Próxima', exact: true }).click();
  await expect(page).toHaveURL((url) => url.searchParams.get('page') === '2');
  await expect(status).toContainText('Página 2 de');
  await expect(cards.first().locator('h2')).not.toHaveText(first);
  await expect(page.getByRole('navigation', { name: 'Paginação' }).first().getByRole('link', { name: 'Página 2', exact: true })).toHaveAttribute('aria-current', 'page');

  await page.getByLabel('Comunidades por página').selectOption('24');
  await page.getByLabel('Pesquisar comunidade').fill('engenharia');
  await page.getByLabel('Área acadêmica').selectOption({ label: 'Engenharias' });
  await page.getByRole('button', { name: 'Filtrar', exact: true }).click();
  await expect(page).toHaveURL((url) => !url.searchParams.has('page'));
  await expect(cards).toHaveCount(24);
  await page.getByRole('navigation', { name: 'Paginação' }).first().getByRole('link', { name: 'Próxima', exact: true }).click();
  await expect(page).toHaveURL((url) => url.searchParams.get('page') === '2');
  const url = new URL(page.url());
  expect(url.searchParams.get('q')).toBe('engenharia');
  expect(url.searchParams.get('per_page')).toBe('24');
  expect(url.searchParams.get('area')).toBeTruthy();
  await expect(page.getByLabel('Pesquisar comunidade')).toHaveValue('engenharia');
  await expect(page.getByLabel('Comunidades por página')).toHaveValue('24');
  await expect(cards).toHaveCount(24);
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);

  await page.getByLabel('Pesquisar comunidade').fill('curso inexistente xyz');
  await page.getByRole('button', { name: 'Filtrar', exact: true }).click();
  await expect(cards).toHaveCount(0);
  await expect(status).toContainText('Nenhuma comunidade encontrada');
  await expect(page.getByRole('navigation', { name: 'Paginação' })).toHaveCount(0);
});
