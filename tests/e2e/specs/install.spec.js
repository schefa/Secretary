// The packages on a fresh Joomla. The tests build on each other, and the last
// one puts the records in place that all tests of the component start from.
const fs = require("node:fs");
const { test, expect, runOn, uploads, SEED } = require("../support/test");
const {
    fileVersions,
    installPackages,
    newestScript,
    recordedVersions,
    schemaVersion,
} = require("../support/installer");
const { NEW_RECORDS, PAGES } = require("../support/pages");

test.describe.configure({ mode: "serial" });

test("both packages install through Joomla's installer", async ({ adminPage, db }) => {
    test.setTimeout(240_000);
    await installPackages(adminPage, "site", "new");

    expect(await recordedVersions(db)).toEqual(fileVersions("site"));
    expect(await schemaVersion(db)).toBe(newestScript("site"));
    expect(await runOn("site", "database")).toMatchObject({
        code: 0,
        output: expect.not.stringContaining("com_secretary"),
    });
});

test("nobody can fetch stored files past the component", async ({ request }) => {
    expect(fs.existsSync(`${uploads("site")}/.htaccess`)).toBe(true);
    fs.writeFileSync(`${uploads("site")}/probe.txt`, "secret");
    const response = await request.get("/administrator/components/com_secretary/uploads/probe.txt");
    fs.rmSync(`${uploads("site")}/probe.txt`);

    expect(response.status()).toBe(403);
});

test("the first page offers sample data and loads it", async ({ adminPage, db }) => {
    await adminPage.secretary("view=dashboard");
    await Promise.all([adminPage.waitForEvent("load"), adminPage.locator('a[href*="csample"]').click()]);

    for (const table of ["businesses", "folders", "subjects"]) {
        expect(await db.count(table), table).toBeGreaterThan(0);
    }
});

test("the templates come in German and in English, and a new invoice takes those of the user's language", async ({
    as,
    db,
}) => {
    expect(
        await db.rows("SELECT language, COUNT(*) FROM #__secretary_templates GROUP BY language ORDER BY language"),
    ).toEqual([
        ["de-DE", 9],
        ["en-GB", 9],
    ]);
    // Each English one is a translation of the German one of its section
    expect(
        await db.count(
            "templates t",
            `t.language = 'en-GB' AND EXISTS (SELECT 1 FROM #__secretary_templates g
                WHERE g.id = t.translation_of AND g.language = 'de-DE' AND g.extension = t.extension)`,
        ),
    ).toBe(9);

    // The sample invoices name the German invoice and e-mail
    const chosen = async () => {
        const form = await (await as("admin")).get("task=document.add&catid=2");

        return [form.selected("jform[template]"), form.selected("jform[fields][message][template]")];
    };
    const user = await db.value("SELECT id FROM #__users WHERE username = 'admin'");
    const params = await db.value("SELECT params FROM #__users WHERE id = ?", [user]);

    expect(await chosen()).toEqual(["10", "15"]);
    await db.run("UPDATE #__users SET params = ? WHERE id = ?", [JSON.stringify({ admin_language: "de-DE" }), user]);
    expect(await chosen()).toEqual(["1", "6"]);
    await db.run("UPDATE #__users SET params = ? WHERE id = ?", [params, user]);
});

test("every page opens", async ({ as }) => {
    const admin = await as("admin");

    for (const query of PAGES) {
        expect.soft((await admin.get(query)).status, query).toBe(200);
    }
});

for (const { name, task, query, table, field, values } of NEW_RECORDS) {
    test(`a new ${name} is saved`, async ({ as, db }) => {
        const admin = await as("admin");
        const title = `First ${name}`;
        const reply = await admin.save(`task=${task}.add${query}`, `${task}.apply`, { ...values, [field]: title });

        expect(await db.count(table, `${field} = '${title}'`), reply.messages).toBe(1);
    });
}

test("the tests' records are in place", async ({ db }) => {
    const { code, output } = await runOn("site", "seed");
    expect(code, output).toBe(0);

    fs.writeFileSync(SEED, output);
    fs.rmSync(`${uploads("site")}/1`, { recursive: true, force: true });
    await db.snapshot();
});
