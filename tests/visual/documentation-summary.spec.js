const { test, expect } = require('@playwright/test');

test.describe('Documentation summary', () => {
    test('keeps the topbar visible while the mobile documentation scrolls', async({ page }, testInfo) => {
        test.skip(testInfo.project.name !== 'mobile', 'Runs only on mobile project.');

        await page.goto('/itapiru/readme');
        await page.waitForLoadState('networkidle');
        await page.evaluate(() => window.scrollTo(0, 700));

        const topbar = page.locator('.db-navbar');
        await expect.poll(async() => {
            const box = await topbar.boundingBox();
            return box ? Math.round(box.y) : null;
        }).toBe(0);
    });

    test('keeps the target heading below the sticky topbar on desktop', async({ page }, testInfo) => {
        test.skip(testInfo.project.name !== 'desktop', 'Runs only on desktop project.');

        await page.goto('/itapiru/readme');
        await page.waitForLoadState('networkidle');

        await page.getByRole('link', { name: 'Execução e testes', exact: true }).click();

        const topbar = page.locator('.db-navbar');
        const heading = page.locator('#execução-e-testes');
        await expect(page).toHaveURL(/#execu%C3%A7%C3%A3o-e-testes$/);

        const [topbarBox, headingBox] = await Promise.all([
            topbar.boundingBox(),
            heading.boundingBox(),
        ]);

        if (!topbarBox || !headingBox) {
            throw new Error('Barra superior ou título de documentação não está disponível.');
        }

        expect(headingBox.y).toBeGreaterThanOrEqual(topbarBox.height);
    });
});
