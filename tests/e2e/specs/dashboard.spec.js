// The overview: this month's figures for those who may open the reports, and
// the overdue invoices and the events and tasks of the next days, as far as
// the user may see them. The users and their rights are described in
// site/seed.php.
const { test, expect } = require("../support/test");

/** The text of every element of a page that a selector finds. */
const texts = (page, html, selector) =>
    page.evaluate(
        ([source, query]) =>
            [...new DOMParser().parseFromString(source, "text/html").querySelectorAll(query)].map((element) =>
                element.textContent.replace(/\s+/g, " ").trim(),
            ),
        [html, selector],
    );

/** The dashboard of a user ("admin" side unless given), as texts of a selector. */
const dashboard = async (as, page, selector, user, side = "admin") =>
    texts(page, (await (await as(user, side)).get("view=dashboard")).html, selector);

/** Alpha counts its category Invoices as earnings, and a new one as spendings. */
async function categories(db) {
    const costs = await db.insert("folders", {
        business: 1,
        extension: "documents",
        title: "Costs",
        alias: "costs",
        parent_id: 1,
        level: 1,
        state: 24,
        description: "",
        number: "",
        fields: "",
    });
    // Beta's category, too: Alpha counts no document of Beta all the same
    await db.run("UPDATE #__secretary_businesses SET guv1 = ?, guv2 = ? WHERE id = 1", [
        JSON.stringify(["2", "100"]),
        JSON.stringify([String(costs)]),
    ]);

    return costs;
}

/** A copy of the Super User's invoice 1, with some of its columns changed. */
async function copyInvoice(db, changes) {
    const [invoice] = await db.run("SELECT * FROM #__secretary_documents WHERE id = 1");
    delete invoice.id;

    return db.insert("documents", { ...invoice, asset_id: 0, ...changes });
}

test("the figures count this month's and this year's documents as the reports do, and what the invoices lack", async ({
    as,
    db,
    page,
}) => {
    const costs = await categories(db);
    const today = await db.value("SELECT DATE_FORMAT(created, '%Y-%m-%d') FROM #__secretary_documents WHERE id = 1");
    const [year, month] = today.split("-").map(Number);
    // Invoice 1 is overdue, invoice 2 paid in part, invoice 3 cancelled
    await db.run("UPDATE #__secretary_documents SET deadline = DATE_SUB(created, INTERVAL 1 DAY) WHERE id = 1");
    await db.run("UPDATE #__secretary_documents SET paid = 38 WHERE id = 2");
    await db.run("UPDATE #__secretary_documents SET state = 8 WHERE id = 3");
    // Done in January: earned this year, and owes nothing, though no payment is recorded
    await copyInvoice(db, { created: `${year}-01-01`, state: 6, paid: 0, subtotal: 10, total: 11.9 });
    // Last year's and still open: owed, but earned in another year
    await copyInvoice(db, { created: `${year - 1}-06-30`, subtotal: 1000, total: 1190, deadline: null });
    // A bill of this month
    await copyInvoice(db, { catid: costs, created: today, state: 6, subtotal: 40, total: 47.6 });

    const january = month === 1 ? 10 : 0;
    expect(await dashboard(as, page, "[data-figure]", "admin")).toEqual([
        `result +${260 + january}.00 EUR ${year}: +270.00 EUR`,
        `Earnings ${300 + january}.00 EUR ${year}: 310.00 EUR`,
        `Spendings 40.00 EUR ${year}: 40.00 EUR`,
        "Outstanding 1,509.00 EUR 3 invoices, 1 overdue",
    ]);
});

test("only those who may open the reports see the figures", async ({ as, db, page }) => {
    await categories(db);

    for (const [user, side, tiles] of [
        ["admin", "admin", 4],
        ["editor", "admin", 4],
        ["staff", "admin", 0],
        ["carol", "site", 0],
        [null, "site", 0],
    ]) {
        expect((await dashboard(as, page, "[data-figure]", user, side)).length, `${user} ${side}`).toBe(tiles);
    }
});

test("the overdue invoices are those the user may see, the longest overdue first", async ({ as, db, page }) => {
    const costs = await categories(db);
    await db.run("UPDATE #__secretary_documents SET deadline = DATE_SUB(CURDATE(), INTERVAL 3 DAY)");
    await db.run("UPDATE #__secretary_documents SET deadline = DATE_SUB(CURDATE(), INTERVAL 4 DAY) WHERE id = 2");
    // Not overdue: paid, done, cancelled, due today, or a bill
    const overdue = { deadline: await db.value("SELECT DATE_SUB(CURDATE(), INTERVAL 5 DAY)") };
    await copyInvoice(db, { ...overdue, nr: "R-paid", paid: 119 });
    await copyInvoice(db, { ...overdue, nr: "R-done", state: 6 });
    await copyInvoice(db, { ...overdue, nr: "R-cancelled", state: 8 });
    await copyInvoice(db, { deadline: await db.value("SELECT CURDATE()"), nr: "R-today" });
    await copyInvoice(db, { ...overdue, nr: "C-bill", catid: costs });

    const numbers = (user, side) =>
        dashboard(as, page, ".secretary-dashboard-overdue tbody td:first-child", user, side);
    expect(await numbers("admin")).toEqual(["R-2", "R-1", "7"]);
    expect(await numbers("staff")).toEqual(["R-2"]);
    expect(await numbers("carol", "site")).toEqual([]);
    expect(await numbers(null, "site")).toEqual([]);
});

test("the next seven days list the events and tasks the user may see", async ({ as, db, page }) => {
    /** Midnight of today, and so many days and hours later. */
    const at = (days, hours) => `DATE_ADD(CURDATE(), INTERVAL ${days * 24 + hours} HOUR)`;
    // The Super User's weekly event and Beta's event tomorrow, an internal event after the seven days
    await db.run(`UPDATE #__secretary_times SET startDate = ${at(1, 10)}, endDate = ${at(1, 11)} WHERE id IN (2, 101)`);
    await db.run(`UPDATE #__secretary_times SET startDate = ${at(8, 10)}, endDate = ${at(8, 11)} WHERE id = 13`);
    // An event open to everyone that began yesterday and runs on
    await db.run(`UPDATE #__secretary_times SET startDate = ${at(-1, 10)}, endDate = ${at(3, 10)} WHERE id = 14`);
    // Tasks due the day after tomorrow, one of them done
    await db.run(`UPDATE #__secretary_tasks SET endDate = ${at(2, 17)} WHERE id IN (1, 2, 100)`);
    await db.run(`UPDATE #__secretary_tasks SET endDate = ${at(2, 17)}, progress = 100 WHERE id = 15`);

    const titles = (user, side) =>
        dashboard(as, page, ".secretary-dashboard-upcoming tbody td:nth-child(2)", user, side);
    const all = ["Event without places", "Weekly event", "Secret task", "Staff task"];
    expect(await titles("admin")).toEqual(all);
    expect(await titles("editor")).toEqual(all);
    expect(await titles("staff")).toEqual(["Event without places", "Staff task"]);
    expect(await titles("carol", "site")).toEqual(["Event without places"]);
    expect(await titles(null, "site")).toEqual([]);
});
