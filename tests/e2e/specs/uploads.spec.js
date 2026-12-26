// Files saved with a record: who may open them, and what saving, replacing
// and deleting do to them.
const fs = require("node:fs");
const { test, expect, pdfFile, uploads } = require("../support/test");

const file = (business, title) => `${uploads("site")}/${business}/document/${title}`;

/** Saves a document's form with a file, as its user would; returns the upload's id. */
async function attach(client, db, id, name = "receipt.pdf") {
    const reply = await client.save(
        `task=document.edit&id=${id}&catid=2`,
        "document.apply",
        {},
        { file: pdfFile(name) },
    );
    expect(reply.messages).toContain("Upload successful");
    expect(reply.html).not.toContain("<img src=x");

    return db.field("documents", id, "upload");
}

/**
 * What a user gets for an upload, from its preview, its download and its PDF
 * view: "PDF", "denied" (an error page or message) or "missing".
 */
async function opened(client, upload) {
    const answer = (reply) => {
        if (reply.isPdf) {
            return "PDF";
        }

        if (reply.status === 403 || reply.messages.includes("Permission failed")) {
            return "denied";
        }

        return reply.status === 404 || reply.messages.includes("Resource not found")
            ? "missing"
            : `${reply.status} ${reply.messages}`;
    };

    return [
        answer(await client.get(`task=item.openFile&id=${upload}`)),
        answer(await client.get(`task=item.openFileDownload&id=${upload}`)),
        answer(await client.get(`view=item&format=pdf&id=${upload}`)),
    ];
}

test("a file saved with a document is stored under the document", async ({ as, db }) => {
    const upload = await attach(await as("admin"), db, 1);
    expect(
        await db.run("SELECT business, extension, itemID, folder, title FROM #__secretary_uploads WHERE id = ?", [
            upload,
        ]),
    ).toEqual([{ business: 1, extension: "documents", itemID: 1, folder: "document", title: "1_receipt.pdf" }]);
    expect(fs.existsSync(file(1, "1_receipt.pdf"))).toBe(true);
});

test("a file is shown to those who may see its document", async ({ as, db }) => {
    const admin = await as("admin");
    const staff = await as("staff");
    const secret = await attach(admin, db, 1);
    const own = await attach(staff, db, 2);

    expect(await opened(admin, secret)).toEqual(["PDF", "PDF", "PDF"]);
    expect(await opened(staff, own)).toEqual(["PDF", "PDF", "PDF"]);
    expect(await opened(staff, secret)).toEqual(["denied", "denied", "denied"]);
    expect((await staff.get("view=document&format=pdf&id=1")).status).toBe(403);
});

test("a file is not shown without Show on documents", async ({ as, db, seed }) => {
    const staff = await as("staff");
    const own = await attach(staff, db, 2);
    await db.rules("com_secretary.document", { "core.show": { [seed.group.Staff]: 0 } });

    expect(await opened(staff, own)).toEqual(["denied", "denied", "denied"]);
});

test("a file of another business is not shown and not listed", async ({ as, db }) => {
    const admin = await as("admin");
    const ours = await attach(admin, db, 1);
    fs.mkdirSync(`${uploads("site")}/2/document`, { recursive: true });
    fs.writeFileSync(file(2, "100_beta.pdf"), pdfFile().content);
    const theirs = await db.insert("uploads", {
        business: 2,
        extension: "documents",
        itemID: 100,
        folder: "document",
        title: "100_beta.pdf",
        description: "",
    });
    await db.run("UPDATE #__secretary_documents SET upload = ? WHERE id = 100", [theirs]);

    expect(await opened(admin, theirs)).toEqual(["denied", "denied", "denied"]);
    expect((await admin.get("view=document&format=pdf&id=100")).status).toBe(403);

    const list = await admin.get("view=items&extension=uploads");
    expect(list.shown("1_receipt.pdf", "100_beta.pdf")).toEqual(["1_receipt.pdf"]);
    expect(await opened(admin, ours)).toEqual(["PDF", "PDF", "PDF"]);
});

test("a missing upload or file is not found", async ({ as, db }) => {
    const admin = await as("admin");
    expect(await opened(admin, 99999)).toEqual(["missing", "missing", "missing"]);

    const upload = await attach(admin, db, 1);
    fs.rmSync(file(1, "1_receipt.pdf"));
    expect(await opened(admin, upload)).toEqual(["missing", "missing", "missing"]);
});

test("a deleted document's file is kept, for the Super User only", async ({ as, db }) => {
    const admin = await as("admin");
    const staff = await as("staff");
    const upload = await attach(staff, db, 2);

    const reply = await admin.post("view=documents", "documents.delete", { "cid[]": 2 });
    expect(reply.messages).toContain("1 deleted");
    expect(await db.count("uploads", `id = ${upload}`)).toBe(1);
    expect(fs.existsSync(file(1, "2_receipt.pdf"))).toBe(true);

    expect(await opened(admin, upload)).toEqual(["PDF", "PDF", "PDF"]);
    expect(await opened(staff, upload)).toEqual(["denied", "denied", "denied"]);
});

test("the delete box deletes the record's own file only", async ({ as, db }) => {
    const admin = await as("admin");
    const staff = await as("staff");
    const secret = await attach(admin, db, 1);

    await staff.save(
        "task=document.edit&id=2&catid=2",
        "document.apply",
        { upload_title: secret },
        { extra: { deleteDocument: "on" } },
    );
    expect(await db.count("uploads", `id = ${secret}`)).toBe(1);
    expect(fs.existsSync(file(1, "1_receipt.pdf"))).toBe(true);

    await staff.save(
        "task=document.edit&id=2&catid=2",
        "document.apply",
        { upload_title: secret },
        { file: pdfFile("mine.pdf") },
    );
    expect(await db.count("uploads", `id = ${secret}`)).toBe(1);
    expect(
        await db.value(
            "SELECT u.title FROM #__secretary_uploads u JOIN #__secretary_documents d ON d.upload = u.id WHERE d.id = 2",
        ),
    ).toBe("2_mine.pdf");

    const reply = await admin.save(
        "task=document.edit&id=1&catid=2",
        "document.apply",
        {},
        { extra: { deleteDocument: "on" } },
    );
    expect(reply.messages).toContain("File deleted from server: 1_receipt.pdf");
    expect(await db.count("uploads", `id = ${secret}`)).toBe(0);
    expect(fs.existsSync(file(1, "1_receipt.pdf"))).toBe(false);
    expect(await db.field("documents", 1, "upload")).toBeFalsy();
});

test("a new file replaces the old one", async ({ as, db }) => {
    const admin = await as("admin");
    const old = await attach(admin, db, 1);
    const replaced = await attach(admin, db, 1, "new.pdf");

    expect(replaced).not.toBe(old);
    expect(await db.count("uploads", `id = ${old}`)).toBe(0);
    expect(fs.existsSync(file(1, "1_receipt.pdf"))).toBe(false);
    expect(await db.value("SELECT title FROM #__secretary_uploads WHERE id = ?", [replaced])).toBe("1_new.pdf");
});

test("a file name with markup is shown as text, in a real browser", async ({ adminPage: page }) => {
    const name = "<img src=x onerror=alert(1)>.pdf";
    const injected = page.locator('img[src="x"]');
    const save = async () => {
        const posted = page.waitForResponse((response) => response.request().method() === "POST");
        await page.evaluate(() => Joomla.submitbutton("document.apply"));
        await posted;
        await page.locator("joomla-alert").first().waitFor();
    };

    await page.secretary("task=document.edit&id=1&catid=2");
    const { type, content } = pdfFile();
    await page.locator('input[name="jform[upload]"]').setInputFiles({ name, mimeType: type, buffer: content });
    await save();
    expect(await page.messages()).toMatch(/Upload successful:\s*<img src=x onerror=alert\(1\)>\.pdf/);
    expect(await injected.count()).toBe(0);

    await page.reload();
    expect(await page.content()).toContain("onerror=alert(1)&gt;.pdf");
    expect(await injected.count()).toBe(0);

    await page.secretary("view=items&extension=uploads");
    expect(await injected.count()).toBe(0);

    await page.secretary("task=document.edit&id=1&catid=2");
    await page.locator('a.secretary-tab[href="#more"]').click();
    await page.locator('input[name="deleteDocument"]').check();
    await save();
    expect(await page.messages()).toMatch(/File deleted from server:\s*1_<img src=x onerror=alert\(1\)>\.pdf/);
    expect(await injected.count()).toBe(0);
});

test("a task's file is the task's own, not that of the event or project with its number", async ({ as, db }) => {
    const admin = await as("admin");
    const staff = await as("staff");
    const times = () => db.rows("SELECT id, upload, fields FROM #__secretary_times ORDER BY id");
    const before = await times();

    const save = async (client, id, project) => {
        const reply = await client.save(
            `task=time.edit&id=${id}&extension=tasks&pid=${project}`,
            "time.apply",
            {},
            { file: pdfFile(`plan${id}.pdf`) },
        );
        expect(reply.messages, `task ${id}`).toContain("Upload successful");

        return db.field("tasks", id, "upload");
    };
    // Event 2, the Super User's, has the number of staff's task 2
    const secret = await save(admin, 1, 1);
    const own = await save(staff, 2, 3);

    const stored = await db.run(
        "SELECT extension, itemID, folder, title FROM #__secretary_uploads WHERE id IN (?, ?) ORDER BY id",
        [secret, own],
    );
    expect.soft(stored).toEqual([
        { extension: "tasks", itemID: 1, folder: "task", title: "1_plan1.pdf" },
        { extension: "tasks", itemID: 2, folder: "task", title: "2_plan2.pdf" },
    ]);
    expect.soft(await times()).toEqual(before);

    expect(await opened(admin, secret)).toEqual(["PDF", "PDF", "PDF"]);
    expect(await opened(staff, own)).toEqual(["PDF", "PDF", "PDF"]);
    expect(await opened(staff, secret)).toEqual(["denied", "denied", "denied"]);
});

test("a new record takes over only a file of no record that the user may open", async ({ as, db }) => {
    // Files of no record, each of which the uploads list offers for a new document
    const unassigned = async (business) => {
        fs.mkdirSync(`${uploads("site")}/${business}/document`, { recursive: true });
        fs.writeFileSync(file(business, `scan${business}.pdf`), pdfFile().content);

        return db.insert("uploads", {
            business,
            title: `scan${business}.pdf`,
            extension: "documents",
            itemID: 0,
            folder: "document",
            description: "",
        });
    };
    const alpha = await unassigned(1);
    const beta = await unassigned(2);
    const record = (upload) => db.field("uploads", upload, "itemID");
    const create = async (client, upload, title) => {
        const reply = await client.save(`task=document.add&catid=2&secf=${upload}`, "document.apply", {
            title,
            subject: { 0: 2, 1: "Stan Staff" },
        });
        expect(reply.messages, title).toContain("Successfully saved");

        return db.value("SELECT id FROM #__secretary_documents WHERE title = ?", [title]);
    };

    // Staff may open neither, and gets neither with a new document
    const staff = await as("staff");
    await create(staff, alpha, "Staff with the Alpha scan");
    await create(staff, beta, "Staff with the Beta scan");
    expect([await record(alpha), await record(beta)]).toEqual([0, 0]);
    expect(await opened(staff, alpha)).toEqual(["denied", "denied", "denied"]);
    expect(await opened(staff, beta)).toEqual(["denied", "denied", "denied"]);

    // The Super User gets the active business's file, not the other one's
    const admin = await as("admin");
    await create(admin, beta, "Admin with the Beta scan");
    expect(await record(beta)).toBe(0);
    const taken = await create(admin, alpha, "Admin with the Alpha scan");
    expect(await record(alpha)).toBe(taken);
});
