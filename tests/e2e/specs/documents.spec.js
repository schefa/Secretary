// Documents saved through their form: in a real browser with its scripts,
// which compute the line items' totals, and as requests that went wrong.
const { test, expect, phpErrors } = require("../support/test");

/** What a save must keep of a document: its totals and line items. */
async function stored(db, id) {
    const [row] = await db.run("SELECT subtotal, total, taxtotal, items FROM #__secretary_documents WHERE id = ?", [
        id,
    ]);
    const items = (JSON.parse(row.items || "[]") || []).map(({ title, quantity, price, total, taxRate }) =>
        [title, quantity, price, total, taxRate].map(String),
    );

    return {
        subtotal: Number(row.subtotal),
        total: Number(row.total),
        taxtotal: JSON.parse(row.taxtotal || "{}"),
        items,
    };
}

/** Clicks the toolbar's Save and waits for the page it leads to. */
async function apply(page, task = "document.apply") {
    const posted = page.waitForResponse((response) => response.request().method() === "POST");
    await page.locator(`joomla-toolbar-button[task="${task}"] button, button[onclick*="${task}"]`).first().click();
    await posted;
    await page.waitForLoadState("load");

    return page.messages();
}

test("a status button changes the sums beside the list at once", async ({ db, adminPage: page }) => {
    await page.secretary("view=documents");
    const sums = page.locator(".documents-sidebar-stats-status");
    await expect(sums).not.toContainText("Done");

    await page.locator('.secretary-status-button[data-id="1"]').click();
    await expect(sums).toContainText("Done: 119.00");
    expect(await db.field("documents", 1, "state")).toBe(6);

    // As the page shows them when loaded anew
    const shown = await sums.innerText();
    await page.reload();
    expect(await sums.innerText()).toBe(shown);
});

test("a new document with a line item is saved with its totals", async ({ db, adminPage: page }) => {
    await page.secretary("task=document.add&catid=2");
    await page.fill("#jform_title", "Typed in the browser");
    await page.fill("#jform_subject_name", "Walk-in Customer");
    // Net prices, the tax on top (the business's default is no tax)
    await page.selectOption("#jform_taxtype", "2");
    await page.fill('input[name="jform[items][0][title]"]', "Consulting");
    await page.fill('input[name="jform[items][0][quantity]"]', "2");
    await page.fill('input[name="jform[items][0][price]"]', "50");
    await page.fill('input[name="jform[items][0][taxRate]"]', "19");
    await page.locator('input[name="jform[items][0][taxRate]"]').press("Tab");

    expect(await apply(page)).toContain("Successfully saved");
    const id = await db.value("SELECT id FROM #__secretary_documents WHERE title = 'Typed in the browser'");
    const document = await stored(db, id);
    expect(document.items).toEqual([["Consulting", "2", "50", "100", "19"]]);
    expect(document.subtotal).toBe(100);
    expect(document.total).toBe(119);
});

test("documents saved unchanged keep their totals and line items", async ({ db, adminPage: page }) => {
    for (const id of [1, 2, 3]) {
        const before = await stored(db, id);
        await page.secretary(`task=document.edit&id=${id}&catid=2`);
        expect(await apply(page), `document ${id}`).toContain("Successfully saved");
        expect(await stored(db, id), `document ${id}`).toEqual(before);
    }
});

test("a document without line items is saved with totals of 0", async ({ as, db }) => {
    const reply = await (
        await as("admin")
    ).save("task=document.add&catid=2", "document.apply", {
        title: "Nothing to bill",
        subject: { 1: "Walk-in Customer" },
        subtotal: "",
        total: "",
    });
    expect(reply.messages).toContain("Successfully saved");
    const id = await db.value("SELECT id FROM #__secretary_documents WHERE title = 'Nothing to bill'");
    expect(await stored(db, id)).toMatchObject({ subtotal: 0, total: 0, items: [] });
});

test("a form that arrived incomplete is not taken for saved", async ({ as, db }) => {
    const admin = await as("admin");
    await admin.get("task=document.edit&id=2&catid=2");

    // More fields than PHP takes (max_input_vars): it drops the rest, the task with them.
    const fields = [
        ["jform[id]", 2],
        ["jform[title]", "Changed"],
    ];

    for (let n = 0; n < 1100; n++) {
        fields.push([`jform[items][${n}][title]`, "x"]);
    }

    const reply = await admin.send("view=document&layout=edit&id=2", [
        ...fields,
        ["task", "document.apply"],
        [await admin.token(), 1],
    ]);
    expect(reply.messages).toContain("The form did not arrive completely, so nothing was saved.");
    expect(await db.field("documents", 2, "title")).toBe("Staff invoice");
    expect(phpErrors("site").join("\n")).toContain("Input variables exceeded 1000");
});
