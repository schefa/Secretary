// Signing up for an event on the site, by customers with a contact of their
// own, registered users without one and guests. The events (site/seed.php):
// 10 Open evening (3 places), 11 Full seminar (1 place, taken), 12 Special
// access (access level Special), 13 Internal event (no Show other for the
// public), 14 Event without places, 15 Public project, 101 Beta's event.
const { test, expect, encryptId } = require("../support/test");

const SIGNED_UP = "You have been logged to the event.";
const FULL = "Unable to sign in: Enough attendees";
const NO_PERMISSION = "Unable to sign in: No permission";
const NOT_FOUND = "not found: Event";

const page = (client, id, extension = "events") => client.get(`view=time&id=${id}&extension=${extension}`);
const hasForm = (reply) => reply.html.includes('value="time.subscription"');
const signUp = (client, id, contact = {}, extension = "events") =>
    client.post("", "time.subscription", { extension, id: encryptId(id), ...contact });
const attendees = async (db, id) =>
    JSON.parse((await db.field("times", id, "contacts")) || "[]").map((contact) => Number(contact.id));

test.describe("signing up", () => {
    test("a customer signs up once with their own contact", async ({ as, db }) => {
        const carol = await as("carol", "site");
        const before = await page(carol, 10);
        expect(hasForm(before)).toBe(true);
        expect(before.html).toContain(`name="id" value="${encryptId(10)}"`);
        expect(before.html).not.toContain('name="cname"');

        expect((await signUp(carol, 10)).messages).toContain(SIGNED_UP);
        expect((await signUp(carol, 10)).messages).toContain(SIGNED_UP);
        expect(await attendees(db, 10)).toEqual([1]);
        expect(hasForm(await page(carol, 10))).toBe(false);
    });

    test("a contact named in the request is not signed up, the user's own is", async ({ as, db }) => {
        await signUp(await as("carol", "site"), 10, { cid: encryptId(3) });
        expect(await attendees(db, 10)).toEqual([1]);
    });

    test("a registered user without a contact and a guest sign up with name and e-mail", async ({ as, db, seed }) => {
        const regina = await as("regina", "site");
        expect((await page(regina, 10)).html).toContain('name="cname"');
        expect(
            (await signUp(regina, 10, { cname: "Regina Registered", cemail: "regina@example.invalid" })).messages,
        ).toContain(SIGNED_UP);
        const reginas = await db.value("SELECT id FROM #__secretary_subjects WHERE email = 'regina@example.invalid'");
        expect(await db.field("subjects", reginas, "created_by")).toBe(seed.user.regina);
        expect(hasForm(await page(regina, 10))).toBe(false);

        const guest = await as(null, "site");
        expect(hasForm(await page(guest, 10))).toBe(true);
        expect((await signUp(guest, 10, { cname: "Gary Guest", cemail: "gary@example.invalid" })).messages).toContain(
            SIGNED_UP,
        );
        const garys = await db.value("SELECT id FROM #__secretary_subjects WHERE email = 'gary@example.invalid'");
        expect(await db.field("subjects", garys, "created_by")).toBe(0);
        expect(await attendees(db, 10)).toEqual([reginas, garys]);
    });

    test("a guest needs a valid e-mail address", async ({ as, db }) => {
        const contacts = await db.count("subjects");
        const reply = await signUp(await as(null, "site"), 10, { cname: "No Mail", cemail: "not an address" });
        expect(reply.messages).not.toContain(SIGNED_UP);
        expect(await db.count("subjects")).toBe(contacts);
        expect(await attendees(db, 10)).toEqual([]);
    });

    test("the Super User sees the form in the backend", async ({ as }) => {
        expect(hasForm(await page(await as("admin"), 10))).toBe(true);
    });
});

test.describe("no sign-up", () => {
    test("for a full event", async ({ as, db }) => {
        const carol = await as("carol", "site");
        const view = await page(carol, 11);
        expect(hasForm(view)).toBe(false);
        expect(view.html).toContain(FULL);
        expect((await signUp(carol, 11)).messages).toContain(FULL);
        expect(await attendees(db, 11)).toEqual([5]);
    });

    test("for an event of an access level the user does not have", async ({ as, db }) => {
        const carol = await as("carol", "site");
        const view = await page(carol, 12);
        expect(hasForm(view)).toBe(false);
        expect(view.html).toContain(NO_PERMISSION);
        expect((await signUp(carol, 12)).messages).toContain(NO_PERMISSION);
        expect(await attendees(db, 12)).toEqual([]);
    });

    test("for an event without places, or a project", async ({ as, db }) => {
        const carol = await as("carol", "site");
        expect(hasForm(await page(carol, 14))).toBe(false);
        expect((await signUp(carol, 14)).messages).toContain(NO_PERMISSION);
        expect(hasForm(await page(carol, 15, "projects"))).toBe(false);
        expect((await signUp(carol, 15, {}, "projects")).messages).toContain(NO_PERMISSION);
        expect(await attendees(db, 14)).toEqual([]);
        expect(await attendees(db, 15)).toEqual([]);
    });

    test("for an event the user may not see, or one that does not exist", async ({ as, db }) => {
        const carol = await as("carol", "site");
        expect(hasForm(await page(carol, 13))).toBe(false);
        expect((await signUp(carol, 13)).messages).toContain(NOT_FOUND);
        expect(await attendees(db, 13)).toEqual([]);

        expect((await page(carol, 99999)).status).toBe(404);
        expect((await signUp(carol, 99999)).messages).toContain(NOT_FOUND);
    });

    test("for a guest, without an account", async ({ as, db }) => {
        const contacts = await db.count("subjects");
        const guest = await as(null, "site");
        expect(hasForm(await page(guest, 12))).toBe(false);
        expect((await signUp(guest, 12, { cname: "Gary Guest", cemail: "gary@example.invalid" })).messages).toContain(
            NO_PERMISSION,
        );
        expect(await db.count("subjects")).toBe(contacts);
    });
});

test("six guests at once get the two places left, and the others leave no contact behind", async ({ as, db }) => {
    await db.run("UPDATE #__secretary_times SET maxContacts = 2 WHERE id = 10");
    const contacts = await db.count("subjects");
    const guests = await Promise.all([1, 2, 3, 4, 5, 6].map(() => as(null, "site")));
    await Promise.all(guests.map((guest) => guest.token()));

    const replies = await Promise.all(
        guests.map((guest, n) => signUp(guest, 10, { cname: `Guest Number${n}`, cemail: `guest${n}@example.invalid` })),
    );
    const messages = replies.map((reply) => reply.messages);
    expect(messages.filter((text) => text.startsWith(SIGNED_UP))).toHaveLength(2);
    expect(messages.filter((text) => text.startsWith(FULL))).toHaveLength(4);

    expect(await attendees(db, 10)).toHaveLength(2);
    expect(await db.count("subjects")).toBe(contacts + 2);
});

test.describe("a sign-up with the name and e-mail address of a contact", () => {
    test("that match exactly takes that contact and leaves its owner", async ({ as, db, seed }) => {
        await db.run("UPDATE #__secretary_times SET maxContacts = 10 WHERE id = 10");
        const contacts = await db.count("subjects");

        await signUp(await as(null, "site"), 10, { cname: "Carol Customer", cemail: "carol@example.invalid" });
        await signUp(await as(null, "site"), 10, { cname: "Carol Customer", cemail: "CAROL@example.invalid" });
        await signUp(await as("regina", "site"), 10, { cname: "Secret Contact", cemail: "secret@example.invalid" });

        expect(await attendees(db, 10)).toEqual([1, 3]);
        expect(await db.count("subjects")).toBe(contacts);
        expect(await db.field("subjects", 1, "created_by")).toBe(seed.user.carol);
        expect(await db.field("subjects", 3, "created_by")).toBe(seed.user.admin);
    });

    test("that differ in name make a new contact", async ({ as, db }) => {
        await db.run("UPDATE #__secretary_times SET maxContacts = 10 WHERE id = 10");
        const contacts = await db.count("subjects");

        await signUp(await as(null, "site"), 10, { cname: "Eve Other", cemail: "carol@example.invalid" });
        await signUp(await as(null, "site"), 10, { cname: "carol customer", cemail: "carol@example.invalid" });

        expect(await db.count("subjects")).toBe(contacts + 2);
        expect(await attendees(db, 10)).not.toContain(1);
        expect(await attendees(db, 10)).toHaveLength(2);
    });

    test("typed twice adds one contact, once", async ({ as, db }) => {
        const contacts = await db.count("subjects");
        await signUp(await as(null, "site"), 10, { cname: "Gina Guest", cemail: "gina@example.invalid" });
        await signUp(await as(null, "site"), 10, { cname: "Gina Guest", cemail: "gina@example.invalid" });

        expect(await db.count("subjects")).toBe(contacts + 1);
        expect(await attendees(db, 10)).toHaveLength(1);
    });
});
