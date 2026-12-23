import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { readFile } from 'node:fs/promises';

const HANDBOOK = 'resources/samples/employee-handbook.pdf';
const LEAVE_QUESTION = 'How many days of leave do I get per year?';

test('the sample handbook answers a question and shows where it says so', async ({ page, isMobile }) => {
    await openSample(page);
    await page.getByRole('button', { name: LEAVE_QUESTION }).click();
    await expect(page.getByText(/27 days of paid leave/).first()).toBeVisible();

    await page.getByRole('button', { name: 'Show the source on page 5' }).click();

    const viewer = page.getByRole('region', { name: 'Document' });
    await expect(page.getByText('Page 5 of 13')).toBeVisible();
    await expect(page.getByTestId('highlight').first()).toBeInViewport();
    await expect(viewer.getByText(/Full-time employees have 27 days/)).toBeVisible();

    // The mark lies on the sentence it belongs to.
    const mark = await page.getByTestId('highlight').first().boundingBox();
    const sentence = await viewer.getByText(/Full-time employees have 27 days/).boundingBox();
    expect(Math.abs((mark?.y ?? 0) - (sentence?.y ?? 100))).toBeLessThan(8);

    // Another page has nothing to mark.
    await page.getByRole('button', { name: 'Next page' }).click();
    await expect(page.getByText('Page 6 of 13')).toBeVisible();
    await expect(page.getByTestId('highlight')).toHaveCount(0);

    if (isMobile) {
        await page.getByRole('button', { name: 'Questions', exact: true }).click();
    }

    await expect(page.getByRole('heading', { name: LEAVE_QUESTION })).toBeVisible();
});

test('a question the document does not answer is declined', async ({ page }) => {
    await openSample(page);
    await ask(page, 'Which football club won yesterday?');

    await expect(page.getByText('Not in this document')).toBeVisible();
    await expect(page.getByRole('button', { name: /Show the source/ })).toHaveCount(0);
});

test('an own file can be uploaded, asked, found again and deleted', async ({ page }) => {
    await page.goto('/');
    await page.locator('input[type=file]').setInputFiles({
        name: 'House rules.pdf',
        mimeType: 'application/pdf',
        buffer: await readFile(HANDBOOK),
    });
    await expect(page.getByRole('heading', { name: 'House rules.pdf' })).toBeVisible();
    await ask(page, 'What is the limit for gifts from a customer or supplier?');
    await expect(page.getByRole('button', { name: 'Show the source on page 11' })).toBeVisible();

    await page.reload();
    await expect(page.getByRole('button', { name: 'Show the source on page 11' })).toBeVisible();

    await page.getByRole('link', { name: 'All documents' }).click();
    await expect(page.getByRole('link', { name: /House rules\.pdf 13 pages.*Ready/ })).toBeVisible();
    await page.getByRole('button', { name: 'Delete House rules.pdf' }).click();
    await page.getByRole('button', { name: 'Delete', exact: true }).click();
    await expect(page.getByText('House rules.pdf')).toHaveCount(0);
});

test('a file that is not a PDF is refused with the reason', async ({ page }) => {
    await page.goto('/');
    await page.locator('input[type=file]').setInputFiles({
        name: 'notes.pdf',
        mimeType: 'application/pdf',
        buffer: Buffer.from('These are only notes.'),
    });

    await expect(page.getByRole('alert')).toHaveText('The file is not a PDF.');
});

test('when the AI service is down, the question can be asked again', async ({ page }) => {
    await openSample(page);
    await ask(page, 'Please simulate an outage');

    await expect(page.getByRole('alert')).toContainText('The answer could not be finished.');
    await page.getByRole('button', { name: 'Try again' }).click();
    await expect(page.getByRole('alert')).toContainText('The answer could not be finished.');

    await ask(page, LEAVE_QUESTION);
    await expect(page.getByRole('button', { name: 'Show the source on page 5' })).toBeVisible();
    await expect(page.getByRole('alert')).toHaveCount(0);
});

test('a document of someone else does not open', async ({ page }) => {
    await page.goto('/documents/0192f0c5-0000-7000-8000-000000000000');

    await expect(page.getByRole('heading', { name: 'This document cannot be opened' })).toBeVisible();
    await expect(page.getByRole('alert')).toContainText('This document does not exist in your workspace.');
});

test('the quality page shows the measurement and explains a failure', async ({ page }) => {
    await page.goto('/quality');

    await expect(page.getByText('Right page named as source').locator('..')).toContainText('1 of 2');
    await page.getByText('When do I need a note from a doctor?').click();
    await expect(page.getByText('The right page is not named as the source.')).toBeVisible();
    await expect(page.getByText('Missing in the answer: fourth.')).toBeVisible();
    await expectAccessible(page);
});

test('the pages are accessible', async ({ page, isMobile }) => {
    await page.goto('/');
    await expect(page.getByRole('heading', { name: 'Ask your PDF a question' })).toBeFocused();
    await expectAccessible(page);

    await openSample(page);
    await expectAccessible(page);

    await page.getByRole('button', { name: LEAVE_QUESTION }).click();
    await expect(page.getByRole('button', { name: 'Show the source on page 5' })).toBeVisible();
    await expectAccessible(page);

    if (isMobile) {
        await page.getByRole('button', { name: 'Document', exact: true }).click();
    }

    await expect(page.getByTestId('highlight').first()).toBeVisible();
    await expectAccessible(page);
});

async function openSample(page: Page) {
    await page.goto('/');
    await page.getByRole('button', { name: 'Try the sample handbook' }).click();
    await expect(page.getByRole('heading', { name: 'What do you want to know?' })).toBeVisible({ timeout: 40_000 });
}

async function ask(page: Page, question: string) {
    const field = page.getByRole('textbox', { name: 'Your question' });
    // The field appears when the document is ready.
    await field.fill(question, { timeout: 40_000 });
    await field.press('Enter');
    await expect(field).toHaveValue('');
}

async function expectAccessible(page: Page) {
    const { violations } = await new AxeBuilder({ page }).analyze();

    expect(violations.map(({ id, nodes }) => `${id}: ${nodes.map(({ html }) => html).join(' ')}`)).toEqual([]);
}
