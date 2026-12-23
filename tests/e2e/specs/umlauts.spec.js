// Texts with umlauts are found in both forms the database has them in: as
// every form stores them, HTML-encoded, and as typed, from old releases.
const { test, expect, encryptId } = require("../support/test");

const encode = (text) =>
    text.replace(/[äöüÄÖÜß&]/g, (char) => ({ "&": "&amp;", ß: "&szlig;" })[char] || `&${char.normalize("NFD")[0]}uml;`);
const FORMS = { encoded: encode, typed: (text) => text };

/** A contact stored in one of the two forms; returns its id. */
const contact = (db, stored, { firstname = "", lastname, gender = 0, street = "Gärtnerweg 5" }) =>
    db.insert("subjects", {
        business: 1,
        state: 13,
        gender,
        firstname: stored(firstname),
        lastname: stored(lastname),
        street: stored(street),
        zip: "25712",
        location: stored("Süderhöft"),
        email: "",
        created_by: 0,
        created: "2026-01-01",
        fields: "[]",
    });

const found = async (client, section, term) =>
    JSON.parse(
        (await client.get(`task=ajax.search&section=${section}&term=${encodeURIComponent(term)}`)).html || "[]",
    ).map(({ value, title }) => value ?? title);

for (const [form, stored] of Object.entries(FORMS)) {
    test(`a document suggests a contact whose name is stored ${form}, and uses it`, async ({ db, adminPage: page }) => {
        const id = await contact(db, stored, { firstname: "Jörg", lastname: "Müßiggänger" });
        const contacts = await db.count("subjects");

        await page.secretary("task=document.add&catid=2");
        await page.fill("#jform_title", "For the suggested contact");
        await page.locator("#jform_subject_name").pressSequentially("jörg mü");
        await page.locator(".ui-autocomplete li", { hasText: "Jörg Müßiggänger" }).click();
        await expect(page.locator('input[name="jform[subject][2]"]')).toHaveValue("Gärtnerweg 5");
        await Promise.all([page.waitForNavigation(), page.evaluate(() => Joomla.submitbutton("document.apply"))]);

        expect(
            await db.value("SELECT subjectid FROM #__secretary_documents WHERE title = 'For the suggested contact'"),
        ).toBe(id);
        expect(await db.count("subjects")).toBe(contacts);
    });

    test(`a document typed for a contact stored ${form} adds no second one`, async ({ as, db }) => {
        const admin = await as("admin");
        const id = await contact(db, stored, { firstname: "Jörg", lastname: "Müßiggänger" });
        const save = async (title, subject) => {
            const reply = await admin.save("task=document.add&catid=2", "document.apply", { title, subject });
            expect(reply.messages).toContain("Successfully saved");

            return db.value("SELECT subjectid FROM #__secretary_documents WHERE title = ?", [title]);
        };
        const address = { 0: 0, 1: "Jörg Müßiggänger", 2: "Gärtnerweg 5", 3: "25712", 4: "Süderhöft" };

        expect(await save("Same contact", address)).toBe(id);
        // MySQL takes "Mussigganger" for the same word, it is another name
        expect(await save("Other name", { ...address, 1: "Jorg Mussigganger" })).not.toBe(id);
        expect(await save("Other street", { ...address, 2: "Gartnerweg 5" })).not.toBe(id);
    });

    test(`the lists and suggestions find texts stored ${form}`, async ({ as, db }) => {
        const admin = await as("admin");
        const subject = await contact(db, stored, { lastname: "Küchen & Bäder GmbH", gender: 2 });
        await db.run("UPDATE #__secretary_documents SET title = ?, subjectid = ? WHERE id = 1", [
            stored("Türen geölt"),
            subject,
        ]);

        for (const table of ["products", "templates", "locations"]) {
            await db.run(`UPDATE #__secretary_${table} SET title = ? WHERE id = 1`, [stored("Türen geölt")]);
        }

        await db.run("UPDATE #__secretary_folders SET title = ? WHERE id = 2", [stored("Türen geölt")]);

        for (const [list, term, id] of [
            ["view=subjects", "küchen & bäder", subject],
            ["view=documents&catid=0", "Küchen & Bäder", 1],
            ["view=documents&catid=0", "geölt", 1],
            ["view=products", "geölt", 1],
            ["view=templates", "geölt", 1],
            ["view=locations&extension=documents", "geölt", 1],
            ["view=folders&extension=documents", "geölt", 2],
        ]) {
            const reply = await admin.get(`${list}&filter_search=${encodeURIComponent(term)}`);
            const ids = [...reply.html.matchAll(/name="cid(?:\[\w+\])?\[\]" value="(\d+)"/g)].map(([, cid]) => +cid);
            expect.soft(ids, `${list}: ${term}`).toEqual([id]);
        }

        await db.run("UPDATE #__secretary_times SET title = ? WHERE id = 2", [stored("Türen geölt")]);
        const times = await admin.get(`view=times&section=list&filter_search=${encodeURIComponent("geölt")}`);
        expect.soft(times.html, "view=times").toMatch(/T(ü|&uuml;)ren ge(ö|&ouml;)lt/);
        expect.soft(times.shown("Open evening", "Full seminar"), "view=times").toEqual([]);

        expect.soft(await found(admin, "subjects", "BÄDER")).toEqual([" Küchen & Bäder GmbH"]);
        expect.soft(await found(admin, "document_title", "geölt")).toEqual(["Türen geölt"]);
        expect.soft(await found(admin, "documents", "geölt")).toHaveLength(1);
        expect.soft(await found(admin, "products", "geölt")).toEqual(["Türen geölt"]);
        expect.soft(await found(admin, "locations&extension=documents", "geölt")).toEqual(["Türen geölt"]);
    });
}

test("the A-Z bar lists an umlaut under its vowel, in both forms", async ({ as, db }) => {
    const ids = [];

    for (const stored of Object.values(FORMS)) {
        ids.push(await contact(db, stored, { firstname: "Ali", lastname: "Özdemir" }));
    }

    const reply = await (await as("admin")).get("view=subjects&letter=o");
    const listed = [...reply.html.matchAll(/name="cid(?:\[\w+\])?\[\]" value="(\d+)"/g)].map(([, id]) => +id);
    expect(listed.sort()).toEqual(ids.sort());
});

test("a sign-up for an event uses the contact stored as typed", async ({ as, db }) => {
    const id = await contact(db, FORMS.typed, { firstname: "Jörg", lastname: "Müßiggänger" });
    await db.run("UPDATE #__secretary_subjects SET email = 'joerg@example.invalid' WHERE id = ?", [id]);
    await (
        await as(null, "site")
    ).post("", "time.subscription", {
        extension: "events",
        id: encryptId(10),
        cname: "Jörg Müßiggänger",
        cemail: "joerg@example.invalid",
    });
    expect(JSON.parse(await db.field("times", 10, "contacts")).map((attendee) => Number(attendee.id))).toEqual([id]);
});

test("a place stored in both forms is suggested once", async ({ as, db }) => {
    for (const stored of Object.values(FORMS)) {
        await contact(db, stored, { lastname: "Resident" });
    }

    const reply = await (
        await as("admin")
    ).get(`task=ajax.searchSubjectLocation&type=location&term=${encodeURIComponent("süder")}`);
    expect(JSON.parse(reply.html).map(({ value }) => value)).toEqual(["Süderhöft"]);
});

test("an imported user's name is stored as the contact form stores it", async ({ as, db }) => {
    await db.run("UPDATE #__users SET name = 'Jörg Müßiggänger' WHERE username = 'regina'");
    await (await as("admin")).post("view=subjects", "subjects.importUsers");
    expect(
        await db.rows("SELECT firstname, lastname FROM #__secretary_subjects WHERE email = 'regina@example.invalid'"),
    ).toEqual([[encode("Jörg"), encode("Müßiggänger")]]);
});
