// Repetitions: the copies a repeated document or event makes when they are
// due, from the popups of the documents' and the events' lists. The seed
// repeats "Staff invoice" (R-2, repetition 3) weekly since three weeks ago.
const { test, expect } = require("../support/test");

const WEEK = 7 * 24 * 3600;

/** The numbers of the copies of "Staff invoice", in the order they were made. */
const copies = (db) => db.column("SELECT nr FROM #__secretary_documents WHERE nr LIKE 'R-2-%' ORDER BY id");

/** Opens the repetitions popup from the sidebar of a list. */
async function openPopup(page, view) {
    await page.secretary(`view=${view}`);
    await page.locator(".documents-sidebar-repetitions a[data-joomla-dialog]").click();
    const dialog = page.locator("joomla-dialog");
    const popup = page.frameLocator("joomla-dialog iframe");
    await popup.locator(".secretary-modal-content").waitFor();

    return {
        dialog,
        popup,
        button: (text) => dialog.locator(".joomla-dialog-footer button", { hasText: text }),
        // Where the box is drawn: the user's click lands on the invisible checkbox above it.
        tick: (title) =>
            popup.locator(".secretary-repetitions tbody tr", { hasText: title }).locator(".lbl").click({ force: true }),
    };
}

test.describe("the documents' popup", () => {
    test("makes the copies of the ticked repetitions", async ({ db, adminPage: page }) => {
        const { dialog, popup, button, tick } = await openPopup(page, "documents");
        const create = button("Create copies");
        const row = popup.locator(".secretary-repetitions tbody tr", { hasText: "Staff invoice" });

        // Nothing ticked: nothing to make, and the popup says why. A ticked box shows its tick.
        const hint = dialog.locator("[data-selection-hint]");
        await expect(create).toBeDisabled();
        await expect(hint).toHaveText("Please first make a selection from the list.");
        await tick("Staff invoice");
        await expect(create).toBeEnabled();
        await expect(hint).toBeHidden();
        await expect(row.locator('input[name="cid[]"]')).toBeChecked();
        expect(await row.locator(".lbl").evaluate((box) => getComputedStyle(box, "::before").content)).toBe('"✓"');
        await create.click();

        await expect(popup.locator("joomla-alert")).toContainText("Repetitions saved");
        await expect(popup.locator(".secretary-repetitions-none")).toHaveText("No repetition is due.");
        await expect(dialog.locator(".joomla-dialog-footer button")).toHaveText(["Close"]);
        // One a week, from the week after it began up to this one
        expect((await copies(db)).slice(0, 2)).toEqual(["R-2-1", "R-2-2"]);

        // Closed, it leaves the list showing what it made.
        await Promise.all([page.waitForEvent("load"), button("Close").click()]);
        await expect(page.locator("#documentsList")).toContainText("R-2-1");
        await expect(page.locator(".documents-sidebar-repetitions")).toHaveText("None");
    });

    test("stops a repetition only when confirmed, and keeps its document", async ({ db, adminPage: page }) => {
        const { popup, button, tick } = await openPopup(page, "documents");
        const stop = button("Stop repeating");
        await tick("Staff invoice");

        page.once("dialog", (confirm) => confirm.dismiss());
        await stop.click();
        await expect(stop).toBeEnabled();
        expect(await db.count("repetition", "id = 3")).toBe(1);

        page.once("dialog", (confirm) => confirm.accept());
        await stop.click();
        await expect(popup.locator("joomla-alert")).toContainText("Repetitions stopped: 1");
        expect(await db.count("repetition", "id = 3")).toBe(0);
        expect(await db.field("documents", 2, "title")).toBe("Staff invoice");
    });
});

test("a popup's buttons answer a selection of nothing, as without its script", async ({ as, db }) => {
    const admin = await as("admin");
    const documents = await db.count("documents");

    for (const task of ["documents.updateRepetitions", "documents.deleteRepetitions"]) {
        const reply = await admin.post("view=documents&layout=repetition&tmpl=component", task);
        expect(reply.messages, task).toBe("Please first make a selection from the list.");
    }
    expect(await db.count("documents")).toBe(documents);
    expect(await db.count("repetition")).toBe(4);
});

test("the events' popup makes the due events", async ({ db, adminPage: page }) => {
    const times = await db.count("times", "title = 'Weekly event'");
    const { button } = await openPopup(page, "times");

    // Its form goes with the button: the list behind is the page that answers.
    await Promise.all([page.waitForEvent("load"), button("Create copies").click()]);
    expect(await page.messages()).toContain("Repetitions saved");
    expect(await db.count("times", "title = 'Weekly event'")).toBeGreaterThan(times);
});

test("a repetition run again later numbers its copies on", async ({ as, db }) => {
    const admin = await as("admin");
    await admin.post("view=documents", "documents.updateRepetitions", { "cid[]": 3 });
    const made = await copies(db);

    // A week later, as far as the repetition can tell: one more copy is due.
    await db.run("UPDATE #__secretary_repetition SET startTime = startTime - ?, nextTime = nextTime - ? WHERE id = 3", [
        WEEK,
        WEEK,
    ]);
    const reply = await admin.post("view=documents", "documents.updateRepetitions", { "cid[]": 3 });

    // Was "R-2-1: Number is taken": every run counted from 1 again.
    expect(reply.messages).toContain("Repetitions saved");
    expect(reply.messages).not.toContain("Number is taken");
    const all = await copies(db);
    expect(all.length).toBeGreaterThan(made.length);
    expect(all).toEqual(all.map((nr, i) => `R-2-${i + 1}`));
});

test("each repetition is made up to today, whatever the end of another", async ({ as, db }) => {
    // "Invoice seven" (7) repeated weekly from a week before the seed's, and ended a week after it began:
    // run first, its end used to stop the ones after it too.
    const start = await db.field("repetition", 3, "startTime");
    const ended = await db.insert("repetition", {
        extension: "documents",
        time_id: 3,
        startTime: start - WEEK,
        nextTime: start,
        endTime: start + WEEK,
        intervall: WEEK,
        int_in_words: "+1 week",
    });

    const admin = await as("admin");
    await admin.post("view=documents", "documents.updateRepetitions", { "cid[]": [ended, 3] });

    expect(await db.column("SELECT nr FROM #__secretary_documents WHERE nr LIKE '7-%' ORDER BY id")).toEqual([
        "7-1",
        "7-2",
    ]);
    expect((await copies(db)).length).toBeGreaterThan(1);
    // Neither is due now: the one has ended, the other is made up to today.
    expect(
        (await admin.get("view=documents&layout=repetition&tmpl=component")).shown("Invoice seven", "Staff invoice"),
    ).toEqual([]);
});
