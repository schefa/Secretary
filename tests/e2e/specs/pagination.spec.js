// The lists' footers: the item counter, the page links and the list's own
// limit, sort and filter controls, on one line below the list.
const { test, expect } = require("../support/test");

/** A box's vertical middle. */
const middle = (box) => box.y + box.height / 2;

/** Layout positions agree to within a pixel. */
const near = (actual, expected) => expect(Math.abs(actual - expected)).toBeLessThan(1);

test("a list's footer counts its items and pages through them on one line", async ({ adminPage: page }) => {
    await page.secretary("view=items&extension=currencies&limit=5&limitstart=0");
    const footer = page.locator(".secretary-list-footer");
    const counter = footer.locator(".pagination__wrapper > .text-end");
    const links = footer.locator("ul.pagination");
    const limit = footer.getByLabel("Limit");

    // Joomla pads the counter, which a pattern, unlike a string, does not ignore.
    await expect(counter).toHaveText(/^\s*1 - 5 \/ \d+ items\s*$/);
    const total = (await counter.innerText()).match(/(\d+) items/)[1];

    // The counter, then the page links, and the controls at the far end, all
    // centred on one line, the links as tall as the selects.
    const [box, counterBox, linksBox, limitBox, sortBox] = await Promise.all(
        [footer, counter, links, limit, footer.locator("#sortTable")].map((element) => element.boundingBox()),
    );
    near(counterBox.x, box.x);
    expect(linksBox.x).toBeGreaterThan(counterBox.x + counterBox.width);
    expect(limitBox.x).toBeGreaterThan(linksBox.x + linksBox.width);
    near(sortBox.x + sortBox.width, box.x + box.width);
    for (const part of [counterBox, linksBox, sortBox]) {
        near(middle(part), middle(limitBox));
    }
    near(linksBox.height, limitBox.height);

    await Promise.all([page.waitForEvent("load"), footer.getByLabel("Go to page 2").click()]);
    await expect(counter).toHaveText(`6 - 10 / ${total} items`);

    await Promise.all([page.waitForEvent("load"), limit.selectOption("10")]);
    await expect(counter).toHaveText(`1 - 10 / ${total} items`);
});

test("an empty list counts nothing but keeps its controls", async ({ adminPage: page }) => {
    await page.secretary("view=products&filter_search=no-such-product");
    const footer = page.locator(".secretary-list-footer");

    await expect(footer.locator(".pagination__wrapper")).toHaveCount(0);
    await expect(footer.getByLabel("Limit")).toBeVisible();
    await expect(footer.locator("#filter_published")).toBeVisible();
});

test("the lists' footers follow their tables", async ({ adminPage: page }) => {
    for (const list of [
        "view=documents&catid=0",
        "view=subjects",
        "view=folders&extension=documents",
        "view=templates",
        "view=locations&extension=documents",
        "view=items&extension=status",
        "view=documents&layout=modal&tmpl=component",
    ]) {
        await page.secretary(list);
        // Not inside the table, whose last column it would stretch.
        await expect(page.locator("table .pagination__wrapper"), list).toHaveCount(0);
        await expect(page.locator(".secretary-list-footer .pagination__wrapper"), list).toHaveCount(1);
    }
});
