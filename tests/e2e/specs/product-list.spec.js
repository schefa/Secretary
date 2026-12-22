// The products list: its amounts in the number format of the settings, the
// stock and its value, the sorting by each column, and its width.
const { test, expect } = require("../support/test");

/** Changes the stored settings, as saving them would. */
async function settings(db, changes) {
    const params = JSON.parse(await db.value("SELECT params FROM #__secretary_settings WHERE id = 1"));
    await db.run("UPDATE #__secretary_settings SET params = ? WHERE id = 1", [
        JSON.stringify({ ...params, ...changes }),
    ]);
}

/** Adds a product like the seed's, as the product form stores it. */
const product = async (db, values) =>
    db.insert("products", {
        business: 1,
        catid: 0,
        state: await db.field("products", 1, "state"),
        year: new Date().getFullYear(),
        nr: "",
        description: "",
        entity: "",
        items: "[]",
        history: "[]",
        taxRate: 19,
        ...values,
    });

const row = (page, title) => page.locator("#documentsList tbody tr", { hasText: title });
// The value of goods: the stock and its value, the last two columns
const stock = (page, title) => row(page, title).locator("td:nth-last-child(2)");
const value = (page, title) => row(page, title).locator("td:nth-last-child(1)");

test("the products list shows every amount in the number format of the settings", async ({ db, adminPage: page }) => {
    // Nothing bought: the counters of purchases are null
    await db.run(
        `UPDATE #__secretary_products SET priceSale = 1234.5, priceCost = NULL, quantityBought = 3.5,
         totalBought = NULL, quantity = 1, total = 1234.5 WHERE id = 1`,
    );

    await page.secretary("view=products");
    await expect(stock(page, "Alpha product")).toHaveText("2.5");
    await expect(value(page, "Alpha product")).toHaveText(/^\s*3,086\.25 \S+\s*$/);
    const cells = (await row(page, "Alpha product").locator("td").allInnerTexts()).map((cell) => cell.trim());
    expect(cells.filter((cell) => /^1,234\.50 \S+$/.test(cell))).toHaveLength(2);
    // A counter nothing was booked on shows zero, as the others do
    expect(cells.filter((cell) => /^0\.00 \S+$/.test(cell))).toHaveLength(2);

    await settings(db, { numberformat: "2" });
    await page.secretary("view=products");
    await expect(stock(page, "Alpha product")).toHaveText("2,5");
    await expect(value(page, "Alpha product")).toHaveText(/^\s*3\.086,25 \S+\s*$/);
});

test("the value of goods needs a sales price, and shows it also with no stock", async ({ db, adminPage: page }) => {
    await db.run("UPDATE #__secretary_products SET priceSale = 10, quantityBought = 2, quantity = 2 WHERE id = 1");
    await product(db, { title: "Unpriced product", priceSale: null, quantityBought: 1 });

    await page.secretary("view=products");
    await expect(stock(page, "Alpha product")).toHaveText("0");
    await expect(value(page, "Alpha product")).toHaveText(/^\s*0\.00 \S+\s*$/);
    await expect(value(page, "Unpriced product")).toHaveText("No sales price");
});

test("every column of the products list sorts it by what it shows", async ({ as, db }) => {
    const admin = await as("admin");
    // Every column chosen
    const columns = ["id", "nr", "category", "location", "year", "entity", "taxRate", "quantityMin", "quantityMax"];
    await admin.post("view=products", "products.applyColumns", {
        "chk_group[]": [...columns, "priceCost", "quantityBought", "totalBought", "priceSale", "quantity", "total"],
    });

    const sorting = (reply) => reply.html.match(/<input type="hidden" name="filter_order" value="([^"]*)"/)?.[1];
    const keys = [
        ...new Set(
            [...(await admin.get("view=products")).html.matchAll(/Joomla\.tableOrdering\('([^']+)'/g)].map(
                ([, key]) => key,
            ),
        ),
    ];
    expect(keys).toEqual(expect.arrayContaining(["category", "l.title", "a.entity", "stock", "stockValue"]));

    for (const key of keys) {
        const reply = await admin.send("view=products", {
            filter_order: key,
            filter_order_Dir: "asc",
            task: "",
            [await admin.token()]: 1,
        });
        expect.soft(sorting(reply), key).toBe(key);
    }

    // The stock is bought less sold: the sold quantity alone orders these the other way round
    await db.run("UPDATE #__secretary_products SET priceSale = 1, quantityBought = 10, quantity = 1 WHERE id = 1");
    const oversold = String(
        await product(db, { title: "Oversold product", priceSale: 1, quantityBought: 0, quantity: 5 }),
    );
    const order = async (key, direction) =>
        [
            ...(
                await admin.send("view=products", {
                    filter_order: key,
                    filter_order_Dir: direction,
                    task: "",
                    [await admin.token()]: 1,
                })
            ).html.matchAll(/name="cid\[\]" value="(\d+)"/g),
        ].map(([, id]) => id);

    for (const key of ["stock", "stockValue"]) {
        expect(await order(key, "asc"), key).toEqual([oversold, "1"]);
        expect(await order(key, "desc"), key).toEqual(["1", oversold]);
    }
});

test("the products list fits a narrow window", async ({ adminPage: page }) => {
    await page.setViewportSize({ width: 1100, height: 900 });
    await page.secretary("view=products");
    const {
        table,
        box,
        page: width,
    } = await page.evaluate(() => ({
        table: document.querySelector("#documentsList").scrollWidth,
        box: document.querySelector(".secretary-responsive").clientWidth,
        page: document.documentElement.scrollWidth,
    }));
    expect(table).toBeLessThanOrEqual(box);
    expect(width).toBeLessThanOrEqual(1100);
});

test("a letter keeps the category, is removed by a second click, and searching keeps it", async ({
    db,
    adminPage: page,
}) => {
    await db.run("UPDATE #__secretary_products SET catid = 7 WHERE id = 1");
    await product(db, { title: "Another product", catid: 0 });
    await product(db, { title: "Basic product", catid: 7 });
    const letter = (initial) => page.locator("a.letter", { hasText: new RegExp(`^${initial}$`) });
    const go = (action) => Promise.all([page.waitForNavigation(), action()]);
    const listed = async () =>
        (await page.locator("#documentsList tbody tr td:nth-child(3)").allInnerTexts())
            .map((title) => title.trim())
            .sort();

    await page.secretary("view=products&catid=7");
    await go(() => letter("A").click());
    expect(await listed()).toEqual(["Alpha product"]);
    await go(() => letter("A").click());
    expect(await listed()).toEqual(["Alpha product", "Basic product"]);

    await go(() => letter("A").click());
    await page.fill("#filter_search", "product");
    await go(() => page.press("#filter_search", "Enter"));
    expect(await listed()).toEqual(["Alpha product"]);
});
