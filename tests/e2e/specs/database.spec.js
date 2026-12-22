// The Database page's import of an uploaded SQL file: what it tells its user
// is what happened.
const { test, expect } = require("../support/test");

/** Uploads a SQL file on the Database page, as its user would; returns the messages shown after. */
async function importFile(page, name, sql) {
    await page.secretary("view=database");
    const form = page.locator('form:has(input[name="jform[import]"])');
    await form
        .locator('input[name="jform[import]"]')
        .setInputFiles({ name, mimeType: "application/sql", buffer: Buffer.from(sql) });

    const posted = page.waitForResponse((response) => response.request().method() === "POST");
    await form.locator('button[name="import"]').click();
    await posted;
    await page.locator("joomla-alert").first().waitFor();

    return page.messages();
}

test("an uploaded SQL file that runs is reported as imported", async ({ adminPage: page, db }) => {
    const messages = await importFile(
        page,
        "rename.sql",
        "UPDATE #__secretary_currencies SET title = 'Imported' WHERE id = 1;",
    );

    expect(messages).toContain("rename.sql executed");
    expect(messages).toContain("Import successful");
    expect(messages).not.toContain("Import failed");
    expect(await db.value("SELECT title FROM #__secretary_currencies WHERE id = 1")).toBe("Imported");
});

test("an uploaded SQL file that fails is reported as failed", async ({ adminPage: page }) => {
    const messages = await importFile(page, "broken.sql", "UPDATE #__secretary_no_such_table SET title = 'x';");

    expect(messages).toContain("Import failed");
    expect(messages).not.toContain("executed");
});
