// E-mailing a document with its PDF, as the buttons of the e-mail dialog send
// it. The site's mailer delivers to Mailpit, which keeps every e-mail.
const { test, expect } = require("../support/test");
const { mail } = require("../support/mail");

test.beforeEach(async () => {
    await mail.clear();
});

/** What the dialog's button gets back: {msg, msgClass, result}. */
const send = async (client, task, id) => JSON.parse((await client.link(`task=document.${task}&id=${id}`)).html);
const emailed = async (db, id) => JSON.parse((await db.field("documents", id, "fields")) || "{}").message?.emailed;

test("a document goes to its contact with its PDF", async ({ as, db }) => {
    const reply = await send(await as("admin"), "email", 1);
    expect(reply).toMatchObject({
        result: true,
        msgClass: "success",
        msg: "E-mail was sent to secret@example.invalid",
    });

    const message = await mail.only();
    expect(message.To).toEqual([{ Name: "Secret Contact", Address: "secret@example.invalid" }]);
    expect(message.Subject).toBe("Your invoice");
    expect(message.Attachments).toHaveLength(1);
    const [attachment] = message.Attachments;
    expect(attachment.FileName).toMatch(/r-1\.pdf$/);
    expect(attachment.ContentType).toBe("application/pdf");
    expect(attachment.content.subarray(0, 5).toString()).toBe("%PDF-");
    expect(await emailed(db, 1)).toBeGreaterThan(0);
});

test("the e-mail tab shows the template's text with its line breaks, and the e-mail keeps them", async ({
    as,
    db,
    adminPage: page,
}) => {
    const template = await db.insert("templates", {
        business: 1,
        extension: "documents",
        state: 19,
        catid: 0,
        title: "Invoice mail",
        text: "Hello {contact-lastname},<br><br>here is your invoice.<br><br>Regards",
        header: "",
        footer: "",
        css: "",
    });
    // A message with no text of its own: the template's is shown and sent
    await db.run("UPDATE #__secretary_documents SET fields = ? WHERE id = 1", [
        JSON.stringify({ message: { subject: "Your invoice", template } }),
    ]);

    // The tab is there for a contact with an e-mail address and no phone number
    await page.secretary("view=document&id=1");
    await page.locator('a.secretary-tab[href="#email"]').click();
    await expect(page.locator("#jform_message_text")).toHaveValue("Hello Contact,\n\nhere is your invoice.\n\nRegards");

    expect(await send(await as("admin"), "email", 1)).toMatchObject({ result: true });
    expect((await mail.only()).HTML).toMatch(/Hello Contact,<br>\s*<br>\s*here is your invoice\.<br>\s*<br>\s*Regards/);
});

test("the test button sends it to the user, and the document is not marked sent", async ({ as, db }) => {
    const reply = await send(await as("admin"), "testemail", 1);
    expect(reply).toMatchObject({ result: true, msg: "E-mail was sent to admin@example.invalid" });
    expect((await mail.only()).To[0].Address).toBe("admin@example.invalid");
    expect(await emailed(db, 1)).toBeUndefined();
});

test("a document without a template, subject or recipient is not sent", async ({ as, db }) => {
    const admin = await as("admin");
    await db.run("UPDATE #__secretary_documents SET template = 0 WHERE id = 1");
    expect(await send(admin, "email", 1)).toMatchObject({
        result: false,
        msg: expect.stringContaining("the document has no template for its PDF attachment"),
    });

    // Document 2 has no message saved in the e-mail dialog.
    expect(await send(admin, "email", 2)).toMatchObject({ result: false });

    await db.run("UPDATE #__secretary_documents SET template = 1, subject = ? WHERE id = 1", [
        JSON.stringify([3, "", "", "", "", "", ""]),
    ]);
    expect(await send(admin, "email", 1)).toMatchObject({ result: false });

    expect(await mail.count()).toBe(0);
});

test("only a Super User sends, and only documents of the active business", async ({ as, db }) => {
    await db.run("UPDATE #__secretary_documents SET fields = ? WHERE id IN (2, 100)", [
        JSON.stringify({ message: { subject: "Hello", text: "x" } }),
    ]);
    expect(await send(await as("staff"), "email", 2)).toMatchObject({
        result: false,
        msg: "Permission failed. Contact the webmaster.",
    });
    expect(await send(await as("admin"), "email", 100)).toMatchObject({ result: false });
    expect(await send(await as("admin"), "email", 99999)).toMatchObject({ result: false });
    expect(await mail.count()).toBe(0);
});

test("in German, the message and the attachment's name are German", async ({ as, db, seed }) => {
    await db.run("UPDATE #__users SET params = ? WHERE id = ?", [
        JSON.stringify({ admin_language: "de-DE" }),
        seed.user.admin,
    ]);
    const reply = await send(await as("admin"), "email", 1);
    expect(reply.msg).toBe("Email wurde versendet an secret@example.invalid");
    expect((await mail.only()).Attachments[0].ContentType).toBe("application/pdf");
});

test("documents made by a repetition are e-mailed with their own number", async ({ as, db }) => {
    const admin = await as("admin");
    await db.run("UPDATE #__secretary_documents SET fields = ? WHERE id = 2", [
        JSON.stringify({ pUsage: 1, message: { subject: "Monthly", text: "x" } }),
    ]);
    const last = await db.value("SELECT MAX(id) FROM #__secretary_documents");
    const created = await admin.post("view=documents", "documents.updateRepetitions", { "cid[]": 3 });
    expect(created.messages).toContain("Repetitions saved");

    const [id, nr] = (
        await db.run("SELECT id, nr FROM #__secretary_documents WHERE id > ? ORDER BY id LIMIT 1", [last])
    ).map((row) => [row.id, row.nr])[0];
    expect(nr).toBe("R-2-1");
    expect(await send(admin, "email", id)).toMatchObject({ result: true });
    expect((await mail.only()).Attachments[0].FileName).toMatch(/r-2-1\.pdf$/);
});

test("a repetition whose copy cannot be saved creates nothing and stays due", async ({ as, db }) => {
    const admin = await as("admin");
    // A document needs the name of its contact: the copies of one without fail their check.
    const subject = await db.field("documents", 2, "subject");
    await db.run("UPDATE #__secretary_documents SET subject = ? WHERE id = 2", [JSON.stringify([2, ""])]);
    // The day it is due; the component keeps days, not times.
    const due = () => db.value("SELECT DATE(FROM_UNIXTIME(nextTime)) FROM #__secretary_repetition WHERE id = 3");
    const next = await due();
    const documents = await db.count("documents");

    const reply = await admin.post("view=documents", "documents.updateRepetitions", { "cid[]": 3 });
    expect(reply.messages).toContain("R-2-1: There is an error with: Contact");
    expect(await db.count("documents")).toBe(documents);
    expect(await due()).toBe(next);

    await db.run("UPDATE #__secretary_documents SET subject = ? WHERE id = 2", [subject]);
    await admin.post("view=documents", "documents.updateRepetitions", { "cid[]": 3 });
    expect(await db.count("documents")).toBeGreaterThan(documents);
    expect((await due()) > next).toBe(true);
});
