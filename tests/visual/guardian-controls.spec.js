const { test, expect } = require('@playwright/test');

test.describe('Guardian floating controls', () => {
    test('starts collapsed in the desktop card-request form', async({ page }, testInfo) => {
        test.skip(testInfo.project.name !== 'desktop', 'Runs only on desktop project.');

        await page.goto('/itapiru/solicitar-card');
        await page.waitForLoadState('networkidle');

        const assistant = page.locator('.db-floating-assistant');
        const collapseButton = page.locator('[data-assistant-collapse]');
        await expect(assistant).toHaveClass(/is-collapsed/);
        await expect(assistant.locator('.db-floating-assistant-avatar')).toBeVisible();
        await expect(assistant.locator('.db-floating-assistant-full')).toBeHidden();

        await collapseButton.click();
        await expect(assistant).not.toHaveClass(/is-collapsed/);
        await expect(collapseButton).toHaveAttribute('aria-label', 'Recolher Guardião');
    });

    test('starts collapsed on mobile and moves only through its drag handle', async({ page }, testInfo) => {
        test.skip(testInfo.project.name !== 'mobile', 'Runs only on mobile project.');

        await page.goto('/itapiru/');
        await page.waitForLoadState('networkidle');

        const assistant = page.locator('.db-floating-assistant');
        const collapseButton = page.locator('[data-assistant-collapse]');
        await expect(assistant).toHaveClass(/is-collapsed/);
        await expect(assistant.locator('.db-floating-assistant-avatar')).toBeVisible();
        await expect(assistant.locator('.db-floating-assistant-full')).toBeHidden();

        await collapseButton.click();
        await expect(assistant).not.toHaveClass(/is-collapsed/);
        await expect(collapseButton).toHaveAttribute('aria-label', 'Recolher Guardião');

        const dragHandle = page.locator('[data-assistant-drag]');
        const handleBox = await dragHandle.boundingBox();
        if (!handleBox) {
            throw new Error('Alça de arraste do Guardião não está disponível.');
        }

        const initialLeft = await assistant.evaluate((element) => element.getBoundingClientRect().left);
        await page.mouse.move(handleBox.x + (handleBox.width / 2), handleBox.y + (handleBox.height / 2));
        await page.mouse.down();
        await page.mouse.move(handleBox.x - 80, handleBox.y - 120, { steps: 8 });
        await page.mouse.up();

        await expect.poll(async() => assistant.evaluate((element) => element.getBoundingClientRect().left)).not.toBe(initialLeft);
        await expect(page).toHaveURL(/\/itapiru\/$/);
    });
});
