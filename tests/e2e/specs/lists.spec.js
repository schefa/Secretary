// The lists: sorting by each column, keeping the sorting once it is chosen,
// naming the columns, and the buttons for the selected rows.
const { test, expect } = require("../support/test");

// A list and a column to sort it by
const LISTS = [
    ["view=products", "a.total"],
    ["view=subjects", "a.lastname"],
    ["view=folders&extension=documents", "a.title"],
    ["view=times&extension=events", "ordering"],
    ["view=documents&catid=0", "a.created"],
    ["view=templates", "a.title"],
    ["view=locations&extension=documents", "a.title"],
    ...["status", "fields", "currencies", "entities", "uploads"].map((name) => [
        `view=items&extension=${name}`,
        "a.id",
    ]),
    ["view=items&extension=plugins", "a.title"],
];

const ids = (reply) => [...reply.html.matchAll(/name="cid(?:\[\w+\])?\[\]" value="(\d+)"/g)].map(([, id]) => id);

/** The value a list's form sends for a field: a hidden input or a select box. */
function formValue(html, name) {
    const input = html.match(new RegExp(`<input[^>]*name="${name}"[^>]*>`));

    if (input) {
        return input[0].match(/value="([^"]*)"/)?.[1];
    }

    const select = html.match(new RegExp(`<select[^>]*name="${name}"[\\s\\S]*?</select>`));

    const option = select?.[0].match(/<option\b[^>]*\bselected\b[^>]*>/)?.[0];

    return option?.match(/value="([^"]*)"/)?.[1];
}

const sorting = (reply) => ["filter_order", "filter_order_Dir"].map((name) => formValue(reply.html, name));

test("a list keeps the sorting chosen for it", async ({ as }) => {
    const admin = await as("admin");

    for (const [list, column] of LISTS) {
        const sorted = await admin.send(list, {
            filter_order: column,
            filter_order_Dir: "desc",
            limit: 20,
            task: "",
            [await admin.token()]: 1,
        });
        const later = await admin.get(list);
        expect.soft(sorting(later), list).toEqual([column, "desc"]);
        expect.soft(ids(later), list).toEqual(ids(sorted));
    }
});

test("every column of every list sorts it, both ways", async ({ as }) => {
    const admin = await as("admin");

    for (const [list] of LISTS) {
        const columns = [
            ...new Set(
                [...(await admin.get(list)).html.matchAll(/Joomla\.tableOrdering\('([^']+)'/g)].map(
                    ([, column]) => column,
                ),
            ),
        ];

        for (const column of columns) {
            for (const direction of ["asc", "desc"]) {
                const reply = await admin.send(list, {
                    filter_order: column,
                    filter_order_Dir: direction,
                    task: "",
                    [await admin.token()]: 1,
                });
                expect.soft(reply.status, `${list} by ${column} ${direction}`).toBe(200);
                expect.soft(reply.messages, `${list} by ${column} ${direction}`).toBe("");
            }
        }
    }
});

test("the reports draw their charts, also for printing", async ({ adminPage: page }) => {
    for (const query of ["view=reports", "view=reports&layout=modal&tmpl=component&print=1"]) {
        await page.secretary(query);
        // The documents' chart needs the categories chosen in the business's settings.
        await expect(page.locator("#secretary-chart-documents"), query).toContainText("insufficient data");

        for (const chart of ["growth", "genders", "categories", "locations"]) {
            await expect(page.locator(`#secretary-chart-contacts-${chart} svg`), `${query}: ${chart}`).toBeAttached();
        }
    }
});

test("the contacts list names its columns", async ({ adminPage: page }) => {
    await page.secretary("view=subjects");
    const headers = await page.locator("#documentsList thead").innerText();
    expect(headers).toContain("Postcode");
    expect(headers).not.toContain("COM_SECRETARY_");
    expect((await page.locator(".chk_items_container label").allInnerTexts()).join(" ")).not.toContain(
        "COM_SECRETARY_",
    );
});

test("the buttons for selected rows show only while a row is selected", async ({ adminPage: page }) => {
    // Both lists have a column picker, whose chosen columns are checked boxes too.
    for (const [list, labels] of [
        ["view=subjects", ["Create Document", "Delete", "Batch"]],
        ["view=products", ["Delete", "Batch"]],
    ]) {
        await page.secretary(list);
        const buttons = labels.map((label) => page.locator(".secretary-toolbar button", { hasText: label }));
        const row = page.locator('input[name="cid[]"]').first();
        const all = page.locator('input[name="checkall-toggle"]');
        const shown = async (visible, step) => {
            for (const [i, button] of buttons.entries()) {
                await (visible
                    ? expect(button, `${list} ${step}: ${labels[i]}`).toBeVisible()
                    : expect(button, `${list} ${step}: ${labels[i]}`).toBeHidden());
            }
        };

        await shown(false, "nothing selected");
        await row.click({ force: true });
        await shown(true, "a row selected");
        await row.click({ force: true });
        await shown(false, "the row deselected");
        await all.click({ force: true });
        await shown(true, "all selected");
        await all.click({ force: true });
        await shown(false, "all deselected");
    }
});
