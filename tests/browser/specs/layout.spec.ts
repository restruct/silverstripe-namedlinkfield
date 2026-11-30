import { test, expect, MODES, chooseMode, linkField, openRecord, part } from './support';
import type { Page } from '@playwright/test';

// The field's layout (client/src/scss/namedlinkfield.scss): the type dropdown shows its selected
// option in full and its label on one line, next to the title; the page tree is wider than the
// type dropdown. Measured in the rendered page, at the harness's default viewport.

test.describe('Layout', () => {
    test('the type dropdown shows every option in full, its label on one line', async ({ page }) => {
        await openRecord(page, 'Switch record');
        const chosen = page.locator('#Form_ItemEditForm_LinkLinkmode_chosen');
        const label = linkField(page).locator('.LinkFormFieldLinkmode label').first();
        for (const mode of MODES) {
            await chooseMode(page, mode);
            // chosen cuts a too long selected value off with an ellipsis: its span then scrolls
            const cut = await chosen.locator('a.chosen-single span').evaluate((el) => el.scrollWidth > el.clientWidth);
            expect(cut, `${mode} is shown in full`).toBe(false);
        }
        const lines = await label.evaluate((el) => {
            const style = getComputedStyle(el);
            const lineHeight = parseFloat(style.lineHeight) || parseFloat(style.fontSize) * 1.5;
            return Math.round(el.getBoundingClientRect().height / lineHeight);
        });
        expect(lines, 'the type label on one line').toBeLessThanOrEqual(1);
    });

    test('the title and the type share the first row, the page tree is wider than the type', async ({ page }) => {
        await openRecord(page, 'Switch record');
        await chooseMode(page, 'Page');
        const title = await linkField(page).locator('.LinkFormFieldTitle').boundingBox();
        const type = await linkField(page).locator('.LinkFormFieldLinkmode').boundingBox();
        expect(title && type, 'both are laid out').toBeTruthy();
        expect(Math.abs(title!.y - type!.y), 'on one row').toBeLessThan(4);
        const tree = await part(page, 'PageID').boundingBox();
        const chosen = await page.locator('#Form_ItemEditForm_LinkLinkmode_chosen').boundingBox();
        expect(tree!.width, 'the page tree is at least as wide as the type dropdown').toBeGreaterThanOrEqual(chosen!.width);
    });
});

// The product owner's review of 2026-11-30: in a field without a title input and with two types
// (shaped like a canonical page/URL picker), the type label wrapped, the type dropdown was cut off
// and the page tree dropped to its own row, left of and wider than the dropdown. Expected: the
// field's parts in TWO stacked rows, each as wide as the field's description and aligned with it
// (the type, with the title when there is one; then the chosen target), no label wrapping, no
// option cut off, at a ~1200 and a ~1650 px wide window. Checked for the full field (title, five
// types, target) and for that shape (fixtures/NlBTargetLinkFormField.php).

/** The two window widths of the review. */
const WIDTHS = [1200, 1650];

/** The two fields: the record to open, from which ModelAdmin list, its name, the types to try. */
const SHAPES = [
    { what: 'the full field', list: 'records', record: 'Switch record', name: 'Link', modes: [...MODES] as string[] },
    { what: 'a field without title, two types', list: 'targets', record: 'Target record', name: 'Target', modes: ['Page', 'URL'] },
];

/** Open a record from one of the fixture ModelAdmin's lists (openRecord() opens "records" only). */
async function openFrom(page: Page, list: string, title: string, name: string): Promise<void> {
    await page.goto(`/admin/nl-browser/${list}`);
    const row = page.locator(`#Form_EditForm_${list} tr.ss-gridfield-item`).filter({
        has: page.locator('td.col-Title', { hasText: new RegExp(`^\\s*${title}\\s*$`) }),
    });
    await expect(row).toHaveCount(1);
    await row.click();
    await expect(page.locator(`#Form_ItemEditForm_${name}_Holder .LinkFormField`)).toBeVisible();
}

/** chooseMode() for a field of any name. */
async function chooseModeOf(page: Page, name: string, mode: string): Promise<void> {
    const chosen = page.locator(`#Form_ItemEditForm_${name}Linkmode_chosen`);
    await chosen.locator('a.chosen-single').click();
    await chosen.locator('li.active-result', { hasText: new RegExp(`^\\s*${mode}\\s*$`) }).click();
    await expect(page.locator(`#Form_ItemEditForm_${name}Linkmode`)).toHaveValue(mode);
}

/** The shown parts of each row, the description's edges, the labels and the chosen widgets, measured in the page. */
async function measure(page: Page, name: string) {
    return page.locator(`#Form_ItemEditForm_${name}_Holder`).evaluate((holder) => {
        const shown = (el: Element) => {
            const r = el.getBoundingClientRect();
            return getComputedStyle(el).display !== 'none' && r.width > 0 && r.height > 0;
        };
        const box = (el: Element) => {
            const r = el.getBoundingClientRect();
            return { left: r.left, right: r.right, top: r.top, width: r.width };
        };
        const description = holder.querySelector('.form__field-description');
        return {
            description: description ? box(description) : null,
            rows: [...holder.querySelectorAll('.namedlink-row')]
                .map((row) => [...row.children].filter(shown).map((el) => ({ part: el.className, ...box(el) })))
                .filter((parts) => parts.length > 0),
            labels: [...holder.querySelectorAll('.namedlink-row label.form__fieldgroup-label')].filter(shown).map((el) => {
                const style = getComputedStyle(el);
                const lineHeight = parseFloat(style.lineHeight) || parseFloat(style.fontSize) * 1.5;
                return { text: (el.textContent ?? '').trim(), lines: Math.round(el.getBoundingClientRect().height / lineHeight) };
            }),
            // chosen cuts a too long selected value off with an ellipsis: its span then scrolls
            chosen: [...holder.querySelectorAll('.namedlink-row .chosen-container')].filter(shown).map((el) => {
                const span = el.querySelector('a.chosen-single span');
                return { id: el.id, cut: span ? span.scrollWidth > span.clientWidth : false, width: el.getBoundingClientRect().width };
            }),
            // The inputs editors type into or pick from: none squeezed to a sliver
            controls: [...holder.querySelectorAll('.namedlink-row input.text, .namedlink-row .TreeDropdownField')]
                .filter(shown)
                .map((el) => ({ id: el.id, width: el.getBoundingClientRect().width })),
        };
    });
}

test.describe('Layout: two rows aligned with the description', () => {
    for (const shape of SHAPES) {
        for (const width of WIDTHS) {
            test(`${shape.what} at ${width}px`, async ({ page }) => {
                await page.setViewportSize({ width, height: 1000 });
                await openFrom(page, shape.list, shape.record, shape.name);
                for (const mode of shape.modes) {
                    await chooseModeOf(page, shape.name, mode);
                    const m = await measure(page, shape.name);
                    const at = `${mode} at ${width}px`;
                    expect(m.description, `${at}: the field has a description`).not.toBeNull();
                    expect(m.rows.length, `${at}: two rows`).toBe(2);
                    m.rows.forEach((parts, i) => {
                        const row = `${at}, row ${i + 1} (${parts.map((p) => p.part).join(' | ')})`;
                        // One line of parts: nothing wrapped under another part
                        for (const p of parts) {
                            expect(Math.abs(p.top - parts[0].top), `${row}: ${p.part} on the row's line`).toBeLessThan(4);
                        }
                        // As wide as the description, edge to edge
                        expect(Math.abs(parts[0].left - m.description!.left), `${row}: starts where the description starts`).toBeLessThanOrEqual(2);
                        expect(Math.abs(parts[parts.length - 1].right - m.description!.right), `${row}: ends where the description ends`).toBeLessThanOrEqual(2);
                    });
                    for (const label of m.labels) {
                        expect(label.lines, `${at}: "${label.text}" on one line`).toBeLessThanOrEqual(1);
                    }
                    for (const c of m.chosen) {
                        expect(c.cut, `${at}: ${c.id} shows its selected option in full`).toBe(false);
                    }
                    for (const c of m.controls) {
                        expect(c.width, `${at}: ${c.id} is not squeezed`).toBeGreaterThanOrEqual(120);
                    }
                }
            });
        }
    }
});
