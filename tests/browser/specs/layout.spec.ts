import { test, expect, MODES, chooseMode, linkField, openRecord, part } from './support';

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
