// Take the screenshots used in the docs. Runs inside the "capture" container.
import { chromium } from 'playwright';
import sharp from 'sharp';

const base = 'http://demo.example.com';
const browser = await chromium.launch();
const context = () => browser.newContext({ viewport: { width: 1280, height: 900 }, colorScheme: 'light' });

// One image covering all given locators, plus padding.
const shoot = async (page, name, locators, pad = 16) => {
	await page.evaluate(() => {
		document.activeElement?.blur();
		window.scrollTo(0, 0);
	});
	await page.waitForTimeout(400);
	const boxes = [];
	for (const locator of locators) {
		// Document coordinates, because the checkout may still be scrolling to an error.
		boxes.push(
			await locator.evaluate((element) => {
				const { x, y, width, height } = element.getBoundingClientRect();
				return { x: x + window.scrollX, y: y + window.scrollY, width, height };
			})
		);
	}
	const x = Math.max(0, Math.min(...boxes.map((b) => b.x)) - pad);
	const y = Math.max(0, Math.min(...boxes.map((b) => b.y)) - pad);
	const right = Math.min(1280, Math.max(...boxes.map((b) => b.x + b.width)) + pad);
	const bottom = Math.max(...boxes.map((b) => b.y + b.height)) + pad;
	const buffer = await page.screenshot({ fullPage: true, clip: { x, y, width: right - x, height: bottom - y } });
	await sharp(buffer).png({ palette: true, quality: 90, effort: 10 }).toFile(`/images/${name}.png`);
	console.log(name);
};

// Admin.
const admin = await (await context()).newPage();
await admin.goto(`${base}/wp-login.php`);
await admin.fill('#user_login', 'demo');
await admin.fill('#user_pass', 'demo');
await admin.click('#wp-submit');
await admin.waitForURL('**/wp-admin/**');
const plain = () =>
	admin.addStyleTag({ content: '#wpadminbar,.notice,#wpfooter,.woocommerce-layout__header{display:none!important}' });
const openTab = async (id) => {
	await admin.goto(`${base}/wp-admin/admin.php?page=casoware-commerce-components&tab=${id}`);
	await plain();
};
const saveTab = async (id) => {
	await admin.click('#submit');
	await admin.waitForURL('**settings-updated=true**');
	await openTab(id);
};
const form = admin.locator('.cwcomp-module');
const setting = (key) => admin.locator(`[name$="[${key}]"]`).last();

for (const id of ['dummy_shipping_postcode', 'checkout_blocklist', 'shipping_address_characters']) {
	await openTab(id);
	await admin.check('.cwcomp-toggle input');
	if (id === 'checkout_blocklist') {
		await setting('blocked_emails').fill('# Repeated chargebacks\nblocked@example.com\n@blocked.example');
		await setting('blocked_addresses').fill('742 Invented Street');
	}
	await saveTab(id);
}
await openTab('recipient_tax_id');
await shoot(admin, 'settings-page', [admin.locator('#toplevel_page_casoware'), admin.locator('.wrap h1'), admin.locator('.nav-tab').last(), form], 0);
await admin.check('.cwcomp-list-only');
await shoot(admin, 'settings-tax-id', [form]);
await openTab('dummy_shipping_postcode');
await admin.check('.cwcomp-list-only');
await shoot(admin, 'settings-dummy-postcode', [form]);
await openTab('checkout_blocklist');
await shoot(admin, 'settings-blocklist', [form]);
await openTab('shipping_address_characters');
await shoot(admin, 'settings-address-characters', [form]);

// Shopper.
const states = { US: 'Illinois', MX: 'Jalisco' };
const checkout = async ({ country, email = 'alex@example.com', first = 'Alex', last = 'Example', street, city, postcode }) => {
	const page = await (await context()).newPage();
	await page.goto(`${base}/product/ceramic-mug/`);
	await page.click('button.single_add_to_cart_button');
	await page.waitForLoadState('networkidle');
	await page.goto(`${base}/checkout/`);
	await page.fill('#email', email);
	await page.selectOption('#shipping-country', country);
	await page.fill('#shipping-first_name', first);
	await page.fill('#shipping-last_name', last);
	await page.fill('#shipping-address_1', street);
	await page.fill('#shipping-city', city);
	if (states[country]) await page.selectOption('#shipping-state', { label: states[country] });
	await page.fill('#shipping-postcode', postcode);
	await page.locator('#shipping-postcode').blur();
	await page.waitForTimeout(3000);
	await page.waitForLoadState('networkidle');
	return page;
};
const placeOrder = (page) => page.click('.wc-block-components-checkout-place-order-button');
const orderPlaced = async (page) => {
	await page.waitForURL('**/order-received/**');
	return new URL(page.url()).pathname.match(/order-received\/(\d+)/)[1];
};
const openOrder = async (id) => {
	await admin.goto(`${base}/wp-admin/admin.php?page=wc-orders&action=edit&id=${id}`);
	await plain();
};
const us = { country: 'US', street: '200 Sample Avenue', city: 'Springfield', postcode: '62701' };
const taxId = '#order-casoware-commerce-components-recipient-tax-id';
const step = (page, input) => page.locator('fieldset').filter({ has: page.locator(input) });

// Required destination: the empty field is refused, then the order is placed with a value.
let shop = await checkout({ country: 'MX', street: '200 Calle Ejemplo', city: 'Guadalajara', postcode: '44100' });
await placeOrder(shop);
await step(shop, taxId).locator('.wc-block-components-validation-error').waitFor();
await shoot(shop, 'tax-id-required', [step(shop, taxId)]);
await shop.fill(taxId, 'EXAE800101AB1');
await placeOrder(shop);
await openOrder(await orderPlaced(shop));
await shoot(admin, 'tax-id-order', [admin.locator('#order_data')], 0);

// Optional destination.
shop = await checkout({ country: 'NO', street: 'Eksempelveien 20', city: 'Oslo', postcode: '0150' });
await shoot(shop, 'tax-id-optional', [step(shop, taxId)]);

// Blocked email.
shop = await checkout({ ...us, email: 'blocked@example.com' });
await placeOrder(shop);
await shop.getByText('unable to accept this order').first().waitFor();
await shoot(shop, 'blocklist-checkout', [shop.locator('.wp-block-woocommerce-checkout')]);
await admin.goto(`${base}/wp-admin/admin.php?page=wc-orders&status=wc-checkout-draft`);
await admin.locator('#the-list a.order-view').first().click();
await admin.waitForSelector('#woocommerce-order-notes');
await plain();
await shoot(admin, 'blocklist-order-note', [admin.locator('#woocommerce-order-notes')], 8);

// Address that a label cannot print.
shop = await checkout({ ...us, first: 'Алекс', last: 'Пример', city: 'Спрингфилд' });
await shop.getByText('Not accepted:').first().waitFor();
await shoot(shop, 'address-characters-error', [step(shop, '#shipping-address_1')]);

await browser.close();
