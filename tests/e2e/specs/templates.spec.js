// Templates in more than one language. A template can be the translation of
// another one, and a new record takes, of the template its category names and
// that template's translations, the one in the language of the user. A
// template chosen for the record itself stays.
const { test, expect } = require("../support/test");

/** A template of a section in a language, a translation of another one or not. */
const template = (db, title, language, translation_of = 0, extension = "documents") =>
    db.insert("templates", {
        business: 0,
        extension,
        state: 19,
        catid: 0,
        title,
        text: `<p>${title}</p>`,
        header: "",
        footer: "",
        css: "",
        language,
        translation_of,
    });

/** The admin, with the backend in a language. */
async function admin(as, db, seed, language) {
    await db.run("UPDATE #__users SET params = ? WHERE id = ?", [
        JSON.stringify({ admin_language: language }),
        seed.user.admin,
    ]);

    return as("admin");
}

test.describe("the templates a category names", () => {
    let ids;

    test.beforeEach(async ({ db }) => {
        ids = { de: await template(db, "Rechnung", "de-DE"), deMail: await template(db, "Ihre Rechnung", "de-DE") };
        ids.en = await template(db, "Invoice", "en-GB", ids.de);
        ids.enMail = await template(db, "Your invoice", "en-GB", ids.deMail);

        // As the category form stores them: the German ones
        await db.run("UPDATE #__secretary_folders SET fields = ? WHERE id = 2", [
            JSON.stringify([
                [2, "COM_SECRETARY_TEMPLATE", String(ids.de), "template"],
                [13, "COM_SECRETARY_EMAIL_TEMPLATE", String(ids.deMail), "emailtemplate"],
                [1, "COM_SECRETARY_PRODUCT_USAGE", "1", "pUsage"],
            ]),
        ]);
    });

    test("a new document takes them in the language of the user", async ({ as, db, seed }) => {
        const chosen = async (client) => {
            const form = await client.get("task=document.add&catid=2");

            return [form.selected("jform[template]"), form.selected("jform[fields][message][template]")];
        };

        expect(await chosen(await admin(as, db, seed, "en-GB"))).toEqual([String(ids.en), String(ids.enMail)]);
        expect(await chosen(await admin(as, db, seed, "de-DE"))).toEqual([String(ids.de), String(ids.deMail)]);
    });

    test("a template chosen for the document stays", async ({ as, db, seed }) => {
        const client = await admin(as, db, seed, "en-GB");
        const reply = await client.save("task=document.add&catid=2", "document.apply", {
            title: "Chosen",
            subjectid: 1,
            subject: { 1: "Carol Customer" },
            template: ids.de,
            items: [
                { title: "Item", description: "", pno: "", quantity: 1, entity: "", price: 10, taxRate: 19, total: 10 },
            ],
        });
        const id = await db.value("SELECT id FROM #__secretary_documents WHERE title = 'Chosen'");

        expect(await db.field("documents", id, "template"), reply.messages).toBe(ids.de);
        expect((await client.get(`task=document.edit&id=${id}`)).selected("jform[template]")).toBe(String(ids.de));
    });
});

test("a new contact takes its category's template in the language of the user", async ({ as, db, seed }) => {
    const de = await template(db, "Kontaktblatt", "de-DE", 0, "subjects");
    const en = await template(db, "Contact sheet", "en-GB", de, "subjects");
    const category = await db.insert("folders", {
        business: 1,
        extension: "subjects",
        parent_id: 1,
        level: 1,
        state: 24,
        title: "Customers",
        alias: "customers",
        description: "",
        number: "",
        created_by: seed.user.admin,
        fields: JSON.stringify([[2, "COM_SECRETARY_TEMPLATE", String(de), "template"]]),
    });

    const form = await (await admin(as, db, seed, "en-GB")).get(`task=subject.add&catid=${category}`);
    expect(form.selected("jform[template]")).toBe(String(en));
});

test.describe("the template form", () => {
    const REFUSED = "A template can be the translation of a template that is no translation itself";

    test("makes a template the translation of another one", async ({ as, db }) => {
        const de = await template(db, "Rechnung", "de-DE");
        const reply = await (
            await as("admin")
        ).save("task=template.add&extension=documents", "template.apply", {
            title: "Invoice",
            language: "en-GB",
            translation_of: de,
        });

        expect(
            await db.value("SELECT translation_of FROM #__secretary_templates WHERE title = 'Invoice'"),
            reply.messages,
        ).toBe(de);
    });

    test("refuses a translation of a translation, and a template with translations as one", async ({ as, db }) => {
        const de = await template(db, "Rechnung", "de-DE");
        const en = await template(db, "Invoice", "en-GB", de);
        const quote = await template(db, "Angebot", "de-DE");
        const client = await as("admin");

        const ofATranslation = await client.save("task=template.add&extension=documents", "template.apply", {
            title: "Facture",
            language: "en-GB",
            translation_of: en,
        });
        expect(ofATranslation.messages).toContain(REFUSED);
        expect(await db.count("templates", "title = 'Facture'")).toBe(0);

        // The form offers nothing else for a template with translations
        const form = await client.get(`task=template.edit&id=${de}`);
        expect(form.html).not.toContain(`<option value="${quote}"`);
        const withTranslations = await client.save(`task=template.edit&id=${de}`, "template.apply", {
            translation_of: quote,
        });
        expect(withTranslations.messages).toContain(REFUSED);
        expect(await db.field("templates", de, "translation_of")).toBe(0);
    });

    test("deleting a template keeps its translations together", async ({ as, db }) => {
        const de = await template(db, "Rechnung", "de-DE");
        const en = await template(db, "Invoice", "en-GB", de);
        const fr = await template(db, "Facture", "fr-FR", de);

        const reply = await (await as("admin")).post("view=templates", "templates.delete", { "cid[]": de });

        expect(await db.count("templates", `id = ${de}`), reply.messages).toBe(0);
        expect(await db.field("templates", en, "translation_of")).toBe(0);
        expect(await db.field("templates", fr, "translation_of")).toBe(en);
    });
});
