import { createHash } from 'node:crypto';
import { fileURLToPath } from 'node:url';

import { expect, test } from '@playwright/test';

import { addToBag, expectAccessible, fillCheckout, signIn } from './support';

const md5 = (value: string) =>
    createHash('md5').update(value).digest('hex').toUpperCase();

test('1. a visitor buys with cash on delivery on a phone-sized screen', async ({
    page,
}) => {
    await page.setViewportSize({ width: 360, height: 780 });

    await page.goto('/');
    await expectAccessible(page);

    await addToBag(page, 'satin-wrap-dress');
    await expectAccessible(page);

    await page.goto('/checkout');
    await expectAccessible(page);
    await fillCheckout(page, 'Cash on delivery');
    await page.getByRole('button', { name: /Place order, LKR 13,950/ }).click();

    await expect(
        page.getByRole('heading', {
            level: 1,
            name: 'Thank you for your order',
        }),
    ).toBeVisible();
    await expect(page.getByText('12 Galle Road')).toBeVisible();
    await expect(page.getByText('LKR 13,950').first()).toBeVisible();
    await expectAccessible(page);
});

test('2. a visitor pays by card, PayHere confirms with a signed message, and the order shows paid', async ({
    page,
    request,
}) => {
    // PayHere's own site is never contacted in a test. The stand-in keeps
    // the fields the store posted, as PayHere would receive them.
    let posted = new URLSearchParams();
    await page.route('**/*payhere.lk/**', async (route) => {
        posted = new URLSearchParams(route.request().postData() ?? '');
        await route.fulfill({
            status: 200,
            contentType: 'text/html',
            body: '<p>PayHere sandbox stand-in</p>',
        });
    });

    await addToBag(page, 'oversized-linen-shirt');
    await page.goto('/checkout');
    await fillCheckout(page, 'Credit or debit card');
    await page.getByRole('button', { name: /Place order/ }).click();

    await expect(page.getByText('PayHere sandbox stand-in')).toBeVisible();
    const [merchant, number, amount, currency, returnUrl] = [
        'merchant_id',
        'order_id',
        'amount',
        'currency',
        'return_url',
    ].map((name) => posted.get(name));
    expect(posted.get('card_no')).toBeNull();
    expect(posted.get('hash')).toBe(
        md5(
            `${merchant}${number}${amount}${currency}${md5(process.env.PAYHERE_MERCHANT_SECRET ?? '')}`,
        ),
    );

    // The shopper's return alone never marks the order paid.
    await page.goto(returnUrl!);
    await expect(
        page.getByRole('heading', {
            level: 1,
            name: 'Confirming your payment',
        }),
    ).toBeVisible();

    const secret = process.env.PAYHERE_MERCHANT_SECRET ?? '';
    const response = await request.post('/webhooks/payhere', {
        form: {
            merchant_id: merchant!,
            order_id: number!,
            payment_id: '320025071278',
            payhere_amount: amount!,
            payhere_currency: currency!,
            status_code: '2',
            md5sig: md5(
                `${merchant}${number}${amount}${currency}2${md5(secret)}`,
            ),
        },
    });
    expect(response.status()).toBe(200);

    await expect(
        page.getByRole('heading', {
            level: 1,
            name: 'Thank you for your order',
        }),
    ).toBeVisible({ timeout: 10_000 });
    await expectAccessible(page);
});

test('3. a visitor fills a bag, signs in, and the bag is kept', async ({
    page,
}) => {
    await addToBag(page, 'satin-slip-maxi-dress');
    await addToBag(page, 'woven-leather-tote', 'One size');

    await signIn(page, 'customer.a@example.com');

    await page.goto('/bag');
    await expect(
        page.getByRole('heading', { name: 'Satin slip maxi dress' }),
    ).toBeVisible();
    await expect(
        page.getByRole('heading', { name: 'Woven leather tote' }),
    ).toBeVisible();
    await expectAccessible(page);
});

test('4. an admin adds a product with images and stock, and it appears in the store', async ({
    page,
}) => {
    await signIn(page, 'admin@example.com');

    await page.goto('/admin/products/create');
    await expectAccessible(page);
    await page.getByLabel('Product name').fill('Journey linen kaftan');
    await page
        .getByLabel('Description')
        .fill('A long, loose kaftan in washed linen.');
    await page.getByLabel('Visibility').selectOption('published');
    await page.getByLabel('Price (LKR)').fill('11900');
    await page.getByLabel('Category').selectOption({ label: 'Dresses' });
    await page.getByRole('button', { name: 'Create product' }).click();
    await expect(page.getByText('Product created.')).toBeVisible();

    await page.getByRole('radio', { name: 'A new colour' }).check();
    await page.getByLabel('Colour name').fill('Journey sand');
    await page.getByRole('button', { name: 'Add colour' }).click();
    await expect(page.getByText('Journey sand added.')).toBeVisible();

    await page.getByLabel('Journey sand, size M').fill('4');
    await page.getByRole('button', { name: 'Save stock' }).click();
    await expect(page.getByText('Stock saved.')).toBeVisible();

    const photo = fileURLToPath(
        new URL(
            '../../database/seeders/photos/QpvMdWqFe1s.jpg',
            import.meta.url,
        ),
    );
    await page.locator('input[type="file"]').setInputFiles(photo);
    await page.getByRole('button', { name: 'Upload', exact: true }).click();
    await expect(page.getByText('Image added.')).toBeVisible();

    await page.goto('/products/journey-linen-kaftan');
    await expect(
        page.getByRole('heading', { level: 1, name: 'Journey linen kaftan' }),
    ).toBeVisible();
    await expect(page.getByText('LKR 11,900')).toBeVisible();
    await expect(
        page.getByRole('button', { name: 'M', exact: true }),
    ).toBeEnabled();
});

test('5. an admin moves an order to Delivered, and the customer sees it', async ({
    browser,
}) => {
    const shopper = await (await browser.newContext()).newPage();
    await signIn(shopper, 'customer.b@example.com');
    await addToBag(shopper, 'printed-silk-scarf', 'One size');
    await shopper.goto('/checkout');
    await fillCheckout(shopper, 'Cash on delivery');
    await shopper.getByRole('button', { name: /Place order/ }).click();
    await expect(
        shopper.getByRole('heading', {
            level: 1,
            name: 'Thank you for your order',
        }),
    ).toBeVisible();
    const number = (await shopper
        .getByText(/^Order LF-\d+$/)
        .textContent())!.replace('Order ', '');

    const admin = await (await browser.newContext()).newPage();
    await signIn(admin, 'admin@example.com');
    await admin.goto(`/admin/orders/${number}`);
    await expectAccessible(admin);

    for (const status of ['Confirmed', 'Packed', 'Shipped', 'Delivered']) {
        await admin
            .getByRole('button', { name: `Mark as ${status.toLowerCase()}` })
            .click();
        await expect(
            admin.getByText(`Order ${number} is now ${status}.`),
        ).toBeVisible();
    }

    await shopper.goto('/account');
    const row = shopper.getByRole('link', { name: new RegExp(number) });
    await expect(row).toContainText('Delivered');
    await expectAccessible(shopper);
});
