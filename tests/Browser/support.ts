import AxeBuilder from '@axe-core/playwright';
import { expect } from '@playwright/test';
import type { Page } from '@playwright/test';

/** Every journey page must pass an automated WCAG 2.2 AA check (DESIGN section 9). */
export async function expectAccessible(page: Page): Promise<void> {
    const results = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
        .analyze();

    const serious = results.violations
        .filter(
            (violation) =>
                violation.impact === 'serious' ||
                violation.impact === 'critical',
        )
        .map(
            (violation) =>
                `${violation.id}: ${violation.help} (${violation.nodes
                    .map((node) => node.target.join(' '))
                    .slice(0, 3)
                    .join(', ')})`,
        );

    expect(serious, `Accessibility problems on ${page.url()}`).toEqual([]);
}

export async function signIn(
    page: Page,
    email: string,
    password = 'password',
): Promise<void> {
    await page.goto('/login');
    await page.getByLabel('Email address', { exact: true }).fill(email);
    await page.getByLabel('Password', { exact: true }).fill(password);
    await page.getByRole('button', { name: 'Log in', exact: true }).click();
    await page.waitForURL((url) => !url.pathname.startsWith('/login'));
}

export async function addToBag(
    page: Page,
    slug: string,
    size = 'S',
): Promise<void> {
    await page.goto(`/products/${slug}`);

    // A one-size piece has no size buttons; its only size is chosen for you.
    if (size !== 'One size') {
        await page.getByRole('button', { name: size, exact: true }).click();
    }

    await page.getByRole('button', { name: 'Add to bag' }).last().click();
    await expect(page.getByRole('dialog', { name: /Your bag/ })).toBeVisible();
}

export async function fillCheckout(
    page: Page,
    payment: 'Cash on delivery' | 'Credit or debit card',
): Promise<void> {
    await page.getByLabel('Full name').fill('Nethmi Perera');
    await page.getByLabel('Email', { exact: true }).fill('nethmi@example.com');
    await page.getByLabel('Phone number').fill('077 123 4567');
    await page.getByLabel('Address', { exact: true }).fill('12 Galle Road');
    await page
        .getByLabel('District', { exact: true })
        .selectOption({ label: 'Colombo' });
    await page
        .getByLabel('City', { exact: true })
        .selectOption({ label: 'Colombo 03' });
    await page.getByRole('radio', { name: new RegExp(payment) }).check();
}
