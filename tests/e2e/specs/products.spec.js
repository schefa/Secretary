// How documents count their line items into products: sold (quantity,
// total), bought (quantityBought, totalBought) or not at all, by the
// document's product usage (1, 2, 0). Each document is saved through its form.
const { test, expect } = require("../support/test");

const line = (title, quantity, price) => ({
    title,
    description: "",
    pno: "",
    quantity,
    entity: "",
    price,
    total: quantity * price,
    taxRate: 0,
});

/** Saves a document's form with these line items; returns its id. */
async function saveDocument(client, db, { id = 0, lines, usage, query = "" }) {
    const form = id ? `task=document.edit&id=${id}&catid=2` : `view=document&layout=edit&id=0&catid=2${query}`;
    const values = { title: "Counted", taxtype: 0, currency: "EUR", subject: { 1: "Carol Customer" }, items: lines };

    if (usage !== undefined) {
        values.fields = { pUsage: usage };
    }

    if (!id) {
        await client.get("task=document.add&catid=2");
    }

    const reply = await client.save(form, "document.apply", values);
    expect(reply.messages).toMatch(/Successfully saved|Documents created/);

    return id || db.value("SELECT MAX(id) FROM #__secretary_documents");
}

/** A product's counts: [sold, sold total, bought, bought total]. */
async function counts(db, title) {
    const [row] = await db.run(
        "SELECT quantity, total, quantityBought, totalBought FROM #__secretary_products WHERE title = ?",
        [title],
    );

    return row
        ? [row.quantity, row.total, row.quantityBought, row.totalBought].map((value) => Number(value ?? 0))
        : null;
}

/**
 * Two documents that share their key (createdEntry), as release 4.4.0 left
 * them: the later one took over the earlier one's counting.
 */
async function sharedKey(admin, db) {
    const first = await saveDocument(admin, db, { lines: [line("Count Alpha", 2, 10)] });
    const second = await saveDocument(admin, db, { lines: [line("Count Beta", 3, 5)] });
    const [a, b] = [
        await db.field("documents", first, "createdEntry"),
        await db.field("documents", second, "createdEntry"),
    ];
    await db.run("UPDATE #__secretary_documents SET createdEntry = ? WHERE id = ?", [a, second]);
    await db.run(
        "UPDATE #__secretary_products SET items = REPLACE(items, ?, ?), history = REPLACE(history, ?, ?) WHERE title = 'Count Beta'",
        [b, a, b, a],
    );
    await db.run(
        "UPDATE #__secretary_products SET items = '[]', history = '[]', quantity = 0, total = 0 WHERE title = 'Count Alpha'",
    );

    return first;
}

test.describe("documents that share their key, as an older release left them", () => {
    test("saving the first counts both again", async ({ as, db }) => {
        const admin = await as("admin");
        const first = await sharedKey(admin, db);
        await saveDocument(admin, db, { id: first, lines: [line("Count Alpha", 2, 10)] });
        expect(await counts(db, "Count Alpha")).toEqual([2, 20, 0, 0]);
        expect(await counts(db, "Count Beta")).toEqual([3, 15, 0, 0]);
    });

    test("deleting the first leaves the second's count", async ({ as, db }) => {
        const admin = await as("admin");
        const first = await sharedKey(admin, db);
        await admin.post("view=documents&catid=2", "documents.delete", { "cid[]": first });
        expect(await counts(db, "Count Alpha")).toEqual([0, 0, 0, 0]);
        expect(await counts(db, "Count Beta")).toEqual([3, 15, 0, 0]);
    });

    test("updating the products of one gives each document its own key", async ({ as, db }) => {
        const admin = await as("admin");
        const first = await sharedKey(admin, db);
        const reply = await admin.post("view=documents&catid=2", "documents.updateProducts", { "cid[]": first });
        expect(reply.messages).toContain("The following products were updated");
        expect(await counts(db, "Count Alpha")).toEqual([2, 20, 0, 0]);
        expect(await counts(db, "Count Beta")).toEqual([3, 15, 0, 0]);
        expect(
            await db.value("SELECT COUNT(DISTINCT createdEntry) FROM #__secretary_documents WHERE title = 'Counted'"),
        ).toBe(2);
    });
});

test("a document's usage moves its count from sold to bought, then out", async ({ as, db }) => {
    const admin = await as("admin");
    const lines = [line("Count Gamma", 4, 2)];
    const id = await saveDocument(admin, db, { lines, usage: 1 });
    expect(await counts(db, "Count Gamma")).toEqual([4, 8, 0, 0]);

    await saveDocument(admin, db, { id, lines, usage: 2 });
    expect(await counts(db, "Count Gamma")).toEqual([0, 0, 4, 8]);

    await saveDocument(admin, db, { id, lines, usage: 0 });
    expect(await counts(db, "Count Gamma")).toEqual([0, 0, 0, 0]);
});

test("of three documents, deleting the newest and the oldest leaves the middle one's count", async ({ as, db }) => {
    const admin = await as("admin");
    const ids = [];

    for (let n = 0; n < 3; n++) {
        ids.push(await saveDocument(admin, db, { lines: [line("Count Delta", 1, 7)] }));
    }

    expect(await counts(db, "Count Delta")).toEqual([3, 21, 0, 0]);
    await admin.post("view=documents&catid=2", "documents.delete", { "cid[]": ids[2] });
    await admin.post("view=documents&catid=2", "documents.delete", { "cid[]": ids[0] });
    expect(await counts(db, "Count Delta")).toEqual([1, 7, 0, 0]);
});

test("a document that lists another document counts nothing twice", async ({ as, db }) => {
    const admin = await as("admin");
    const listed = await saveDocument(admin, db, { lines: [line("Count Eps", 1, 9)] });
    const listing = await saveDocument(admin, db, {
        lines: [{ id: listed, subjectid: 0, title: "Listed document", created: "2026-12-01", deadline: "" }],
        usage: 1,
    });
    await admin.post("view=documents&catid=2", "documents.updateProducts", { "cid[]": listing });
    expect(await counts(db, "Count Eps")).toEqual([1, 9, 0, 0]);
});

test("a document for two contacts is two documents, each counted", async ({ as, db }) => {
    const admin = await as("admin");
    const last = await db.value("SELECT MAX(id) FROM #__secretary_documents");
    await saveDocument(admin, db, { lines: [line("Count Zeta", 2, 3)], query: "&subject=%5B1,2%5D" });

    expect(await db.column("SELECT subjectid FROM #__secretary_documents WHERE id > ? ORDER BY id", [last])).toEqual([
        1, 2,
    ]);
    expect(await counts(db, "Count Zeta")).toEqual([4, 12, 0, 0]);
});

test("a line without a quantity is saved and counts nothing", async ({ as, db }) => {
    const admin = await as("admin");
    await saveDocument(admin, db, { lines: [line("Count Eta", 0, 5), line("Count Theta", 1, 4)] });
    expect(await counts(db, "Count Eta")).toEqual([0, 0, 0, 0]);
    expect(await counts(db, "Count Theta")).toEqual([1, 4, 0, 0]);
});

test("a new document in a category without product usage counts nothing", async ({ as, db }) => {
    const admin = await as("admin");

    for (const fields of [null, "[]"]) {
        await db.run("UPDATE #__secretary_folders SET fields = ? WHERE id = 2", [fields]);
        await saveDocument(admin, db, { lines: [line("Count Iota", 1, 3)] });
        expect(await counts(db, "Count Iota"), `category fields ${fields}`).toBeNull();
    }
});

test("a new document takes its category's product usage", async ({ as, db }) => {
    const admin = await as("admin");
    await admin.get("task=document.add&catid=2");
    const form = await admin.get("view=document&layout=edit&id=0&catid=2");
    const usage = form.html.match(/<select name="jform\[fields\]\[pUsage\]"[\s\S]*?<\/select>/);
    expect(usage?.[0]).toMatch(/<option value="1" selected="selected">/);

    await saveDocument(admin, db, { lines: [line("Count Kappa", 1, 3)], usage: 0 });
    expect(await counts(db, "Count Kappa")).toBeNull();
});
