import { test, expect } from '@playwright/test';
import { readFile } from 'node:fs/promises';

test.use({ ignoreHTTPSErrors: process.env.E2E_SELF_SIGNED === '1' });

for (const authenticated of [false, true]) {
  test(`link por e-mail redefine a senha ${authenticated ? 'com sessão aberta' : 'como visitante'}`, async ({
    page,
    browser,
    request,
    baseURL,
  }) => {
    const insecureRequests: string[] = [];
    page.on('request', (request) => {
      if (baseURL?.startsWith('https:') && request.url().startsWith('http:')) {
        insecureRequests.push(request.url());
      }
    });
    const username = 'reset_' + Date.now();
    const email = username + '@example.test';
    const originalPassword = 'OriginalE2E123!';
    const newPassword = 'ChangedE2E123!';
    await page.goto('/cadastro');
    await page.getByLabel('Seu nome').fill('Recuperação E2E');
    await page.getByLabel('Nome de usuário').fill(username);
    await page.getByLabel('E-mail', { exact: true }).fill(email);
    await page.getByLabel('Senha', { exact: true }).fill(originalPassword);
    await page.getByLabel('Confirmar senha').fill(originalPassword);
    await page.getByRole('checkbox').check();
    await page
      .getByRole('button', { name: 'Criar conta', exact: true })
      .click();
    await expect(page).toHaveURL(/onboarding/);

    const guest = await browser.newPage({ baseURL });
    try {
      await guest.goto('/recuperar-senha');
      await guest.getByLabel('E-mail', { exact: true }).fill(email);
      await guest.getByRole('button', { name: 'Enviar link' }).click();
      await expect(guest.getByRole('status')).toContainText(
        'Se a conta existir',
      );

      let link = '';
      await expect
        .poll(async () => {
          let body: string;
          if (process.env.E2E_MAIL_LOG) {
            body = await readFile(process.env.E2E_MAIL_LOG, 'utf8');
          } else {
            const mailpit =
              process.env.E2E_MAILPIT_URL ?? 'http://127.0.0.1:5102';
            const messages = (await (
              await request.get(mailpit + '/api/v1/messages')
            ).json()) as {
              messages: { ID: string; To: { Address: string }[] }[];
            };
            const message = messages.messages.find((mail) =>
              mail.To.some((to) => to.Address === email),
            );
            if (!message) return '';
            const mail = (await (
              await request.get(mailpit + '/api/v1/message/' + message.ID)
            ).json()) as { Text: string; HTML: string };
            body = mail.Text || mail.HTML;
          }
          link =
            [
              ...body
                .replace(/&amp;/g, '&')
                .matchAll(/https?:\/\/[^\s"<]+\/redefinir-senha\/[^\s"<]+/g),
            ]
              .map((match) => match[0])
              .find(
                (url) => new URL(url).searchParams.get('email') === email,
              ) ?? '';
          return link;
        })
        .not.toBe('');

      const reset = new URL(link);
      expect(reset.origin).toBe(new URL(baseURL!).origin);
      if (!authenticated) await page.context().clearCookies();
      await page.goto(reset.pathname + reset.search);
      await expect(
        page.getByRole('heading', { name: 'Crie uma nova senha' }),
      ).toBeVisible();
      await expect(page.getByLabel('E-mail', { exact: true })).toHaveValue(
        email,
      );
      await page.getByLabel('Senha', { exact: true }).fill(newPassword);
      await page.getByLabel('Confirmar senha').fill(newPassword);
      await page
        .getByRole('button', { name: 'Redefinir senha', exact: true })
        .click();
      await expect(page).toHaveURL(/entrar/);
      expect(new URL(page.url()).origin).toBe(new URL(baseURL!).origin);
      await expect(
        page.getByText('Senha redefinida.', { exact: true }),
      ).toBeVisible();

      await page.getByLabel('E-mail', { exact: true }).fill(email);
      await page.getByLabel('Senha', { exact: true }).fill(originalPassword);
      await page.getByRole('button', { name: 'Entrar', exact: true }).click();
      await expect(
        page.getByText('Credenciais inválidas.', { exact: true }),
      ).toBeVisible();
      await page.getByLabel('Senha', { exact: true }).fill(newPassword);
      await page.getByRole('button', { name: 'Entrar', exact: true }).click();
      await expect(page).toHaveURL(/agora/);
      expect(insecureRequests).toEqual([]);
    } finally {
      await guest.close();
    }
  });
}
