// The Database page's imports: what they tell their user is what happened,
// and they run no file but the one uploaded or a sample the page offers.
const fs = require("node:fs");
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

test("sample data is only what the page offers, no other SQL file of the server", async ({ as, db }) => {
    const admin = await as("admin");
    const elsewhere = "/sites/site/tmp/elsewhere.sql";
    const title = () => db.value("SELECT title FROM #__secretary_currencies WHERE id = 1");
    const importSample = (name) =>
        admin.post("view=database", "database.submit", { "jform[import][]": name, import: "" });
    fs.writeFileSync(elsewhere, "UPDATE #__secretary_currencies SET title = 'Elsewhere' WHERE id = 1;");

    // The site runs on MySQL
    const page = await admin.get("view=database");
    expect(page.html).toContain('value="sample_business.mysql.sql"');
    expect(page.html).not.toContain("sample_business.postgre.sql");

    try {
        // From the samples' folder up to the site's root
        const reply = await importSample("../../../../../../tmp/elsewhere.sql");
        expect(reply.messages).toContain("Import failed");
        expect(reply.messages).not.toContain("executed");
        expect(await title()).not.toBe("Elsewhere");
    } finally {
        fs.rmSync(elsewhere);
    }

    expect((await importSample("sample_business.mysql.sql")).messages).toContain("sample_business.mysql.sql executed");
});
