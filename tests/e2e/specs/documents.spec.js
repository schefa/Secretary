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

test("each status of the statistics filters the list, a second click shows every status again", async ({
    db,
    adminPage: page,
}) => {
    await db.run("UPDATE #__secretary_documents SET state = 6 WHERE id = 2");
    await page.secretary("view=documents");
    const statistics = page.locator(".documents-sidebar-stats-status");
    const status = (title) => statistics.getByRole("button", { name: new RegExp(`^${title}:`) });
    const rows = page.locator("#documentsList tbody tr");
    await expect(rows).toHaveCount(3);

    await status("Done").click();
    await expect(rows).toHaveCount(1);
    await expect(rows).toContainText("R-2");
    await expect(status("Done")).toHaveAttribute("aria-pressed", "true");
    // The other statuses stay, to switch to
    await expect(status("Open")).toHaveAttribute("aria-pressed", "false");
    await expect(page.locator("#filter_published")).toHaveValue("6");

    await status("Open").click();
    await expect(rows).toHaveCount(2);
    await expect(status("Open")).toHaveAttribute("aria-pressed", "true");

    // The sums asked for again after a status button keep the filter
    await page.locator('.secretary-status-button[data-id="1"]').click();
    await expect(status("Done")).toContainText("357.00");
    await expect(status("Open")).toHaveAttribute("aria-pressed", "true");

    await status("Open").click();
    await expect(rows).toHaveCount(3);
    await expect(statistics.locator('[aria-pressed="true"]')).toHaveCount(0);
    await expect(page.locator("#filter_published")).toHaveValue("");
});

test("a contact's page lists all of its documents, whatever the documents list shows", async ({
    db,
    adminPage: page,
}) => {
    // Of an earlier year, before the documents list's date range
    await db.run("UPDATE #__secretary_documents SET created = '2020-05-04' WHERE id = 3");
    // The documents list by status, search and dates, one per page, its second page
    await page.secretary(
        "view=documents&filter_published=6&filter_search=Staff&start_date=2000-01-01&end_date=2000-01-02&limit=1&limitstart=1",
    );

    await page.secretary("view=subject&id=3");
    const documents = page.locator("#documents tbody tr");
    await expect(documents).toHaveCount(2);
    expect(await documents.locator("td:nth-child(4)").allTextContents()).toEqual(["R-1", "7"]);
    await expect(page.locator("#documents")).toContainText("Open: 178.50");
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

test("the discount's switch takes the discount off the total and brings it back", async ({ db, adminPage: page }) => {
    const discount = page.locator("#document-toggle-rabatt");
    const total = page.locator(".document-total");

    await page.secretary("task=document.add&catid=2");
    await page.fill("#jform_title", "Discount switched off");
    await page.fill("#jform_subject_name", "Walk-in Customer");
    await page.fill('input[name="jform[items][0][title]"]', "Consulting");
    await page.fill('input[name="jform[items][0][quantity]"]', "1");
    await page.fill('input[name="jform[items][0][price]"]', "100");
    await page.locator('input[name="jform[items][0][price]"]').press("Tab");
    await expect(total).toHaveValue("100.00");

    await discount.check();
    await page.fill("#jform_rabatt_proz", "10");
    await page.locator("#jform_rabatt_proz").press("Tab");
    await expect(total).toHaveValue("90.00");

    await discount.uncheck();
    await expect(page.locator(".table-rabatt-row")).toBeHidden();
    await expect(total).toHaveValue("100.00");

    await discount.check();
    await expect(page.locator("#jform_rabatt")).toHaveValue("10.00");
    await expect(total).toHaveValue("90.00");

    await discount.uncheck();
    expect(await apply(page)).toContain("Successfully saved");
    const id = await db.value("SELECT id FROM #__secretary_documents WHERE title = 'Discount switched off'");
    expect(Number(await db.field("documents", id, "rabatt"))).toBe(0);
    expect((await stored(db, id)).total).toBe(100);
    await expect(discount).not.toBeChecked();
});

test("documents saved unchanged keep their totals and line items", async ({ db, adminPage: page }) => {
    for (const id of [1, 2, 3]) {
        const before = await stored(db, id);
        await page.secretary(`task=document.edit&id=${id}&catid=2`);
        expect(await apply(page), `document ${id}`).toContain("Successfully saved");
        expect(await stored(db, id), `document ${id}`).toEqual(before);
    }
});

test("the office chosen for a document stays chosen, also through the next save", async ({ db, adminPage: page }) => {
    const office = page.locator("#jform_office");

    await page.secretary("task=document.edit&id=2&catid=2");
    await page.locator('a.secretary-tab[href="#more"]').click();
    await page.selectOption("#jform_office", "1");
    expect(await apply(page)).toContain("Successfully saved");
    await expect(office).toHaveValue("1");

    expect(await apply(page)).toContain("Successfully saved");
    await expect(office).toHaveValue("1");
    expect(Number(await db.field("documents", 2, "office"))).toBe(1);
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
