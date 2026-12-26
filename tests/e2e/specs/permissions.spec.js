// Who may do what, with every request sent as that user's browser would send
// it, including requests that no button of theirs sends. The users and their
// rights are described in site/seed.php.
const fs = require("node:fs");
const path = require("node:path");
const { test, expect, uploads } = require("../support/test");

const title = (db, table, id) => db.field(table, id, "title");

test.describe("tasks that change data need the form token", () => {
    test("repetitions are not created by a link", async ({ as, db }) => {
        const admin = await as("admin");
        const before = await db.count("times");
        await admin.get("task=times.updateRepetitions");
        expect(await db.count("times")).toBe(before);
    });

    test("e-mails are not sent by a link", async ({ as }) => {
        const admin = await as("admin");

        for (const task of ["document.email", "document.testemail"]) {
            const reply = JSON.parse((await admin.get(`task=${task}&id=1`)).html);
            expect(reply, task).toMatchObject({ result: false, msgClass: "error" });
        }
    });

    test("a document is not marked paid by a link", async ({ as, db }) => {
        const admin = await as("admin");
        await admin.get("task=documents.acquit&cid=1&catid=2");
        expect(await db.field("documents", 1, "paid")).toBe(0);
    });

    test("users are not imported as contacts by a link", async ({ as, db }) => {
        const before = await db.count("subjects");
        await (await as("carol", "site")).get("task=subjects.importUsers");
        await (await as("admin")).forge("view=subjects", "subjects.importUsers");
        expect(await db.count("subjects")).toBe(before);
    });

    test("a translation is not shared without the token", async ({ as }) => {
        const reply = await (
            await as("admin")
        ).forge("", "language.share", { "jform[values][COM_SECRETARY_X]": "Planted" });
        expect(reply.html).not.toContain("Planted");
    });

    test("with the token, all of them work", async ({ as, db }) => {
        const admin = await as("admin");
        const times = await db.count("times");
        await admin.post("view=times", "times.updateRepetitions");
        expect(await db.count("times")).toBeGreaterThan(times);

        await admin.link("task=documents.acquit&cid=1&catid=2");
        expect(await db.field("documents", 1, "paid")).toBe(119);

        const contacts = await db.count("subjects");
        await admin.post("view=subjects", "subjects.importUsers");
        expect(await db.count("subjects")).toBeGreaterThan(contacts);

        const shared = await admin.post("", "language.share", {
            filter_language: "de-DE",
            "jform[values][COM_SECRETARY_X]": "Shared",
        });
        expect(shared.html).toContain('COM_SECRETARY_X="Shared"');
    });
});

test.describe("records of other users", () => {
    test("staff cannot save the Super User's document, not even as its author", async ({ as, db, seed }) => {
        const staff = await as("staff");
        const reply = await staff.save(
            "task=document.edit&id=2&catid=2",
            "document.apply",
            { id: 1, nr: "R-1", title: "Changed by staff", created_by: seed.user.staff },
            { to: "view=document&layout=edit&id=1&catid=2" },
        );
        expect(reply.messages).toContain("Save not permitted");
        expect(await title(db, "documents", 1)).toBe("Secret invoice");
    });

    test("staff can neither open nor save a task of the Super User's project", async ({ as, db }) => {
        const staff = await as("staff");
        expect((await staff.get("task=time.edit&id=1&extension=tasks&pid=1")).messages).toContain("Edit not permitted");

        await staff.save(
            "task=time.edit&id=2&extension=tasks&pid=3",
            "time.apply",
            { title: "Changed by staff" },
            {
                to: "view=time&layout=edit&id=1&extension=tasks&pid=1",
            },
        );
        expect(await title(db, "tasks", 1)).toBe("Secret task");
    });

    test("a copy does not take the tasks of a project named in the address", async ({ as, db }) => {
        const tasks = await db.count("tasks", "title = 'Secret task'");
        const staff = await as("staff");
        await staff.save(
            "task=time.add&extension=projects",
            "time.save2copy",
            { title: "Copy by staff" },
            {
                to: "view=time&layout=edit&id=1&extension=projects",
            },
        );
        await (
            await as("carol", "site")
        ).post("task=time.save2copy&id=1", "time.save2copy", { "jform[title]": "x", "jform[extension]": "projects" });
        expect(await db.count("tasks", "title = 'Secret task'")).toBe(tasks);
    });

    test("staff cannot add, move or copy tasks into the Super User's project", async ({ as, db }) => {
        const staff = await as("staff");
        expect((await staff.get("task=time.add&extension=tasks&pid=1")).messages).toContain(
            "Create record not permitted",
        );

        await staff.save(
            "task=time.add&extension=tasks&pid=3",
            "time.save",
            { projectID: 1, title: "Staff in project 1" },
            {
                to: "view=time&layout=edit&extension=tasks&pid=1",
            },
        );
        await staff.save("task=time.edit&id=2&extension=tasks&pid=3", "time.apply", { projectID: 1 });
        await staff.save("task=time.edit&id=2&extension=tasks&pid=3", "time.save2copy", {
            projectID: 1,
            title: "Copy in project 1",
        });

        expect(await db.count("tasks", "projectID = 1")).toBe(1);
        expect(await db.field("tasks", 2, "projectID")).toBe(3);
    });

    test("a document lists as its lines only documents the user may see", async ({ as, db }) => {
        // A line naming a document takes that document's number and amounts
        const line = (id) => ({ id, subjectid: 2, title: `Document ${id}`, created: "2026-01-01", deadline: "" });
        const staff = await as("staff");
        const reply = await staff.save("task=document.add&catid=2", "document.apply", {
            title: "Reminder by staff",
            subjectid: 2,
            subject: { 1: "Stan Staff" },
            // The Super User's, one of the other business, and staff's own
            items: [line(1), line(100), line(2)],
        });

        const [[items, total]] = await db.rows(
            "SELECT items, total FROM #__secretary_documents WHERE title = 'Reminder by staff'",
        );
        const lines = Object.values(JSON.parse(items)).map(({ id, nr, total }) => [id, nr, total]);
        expect(lines, reply.messages).toEqual([[2, "R-2", 238]]);
        expect(Number(total)).toBe(238);
        expect(reply.messages).toContain("2 lines named a document you may not see and were left out.");
    });

    test("a line naming a document has that document's contact", async ({ as, db }) => {
        const staff = await as("staff");
        await staff.save("task=document.add&catid=2", "document.apply", {
            title: "Reminder with a line",
            subjectid: 2,
            subject: { 1: "Stan Staff" },
            items: [{ id: 2, subjectid: 3, title: "Document 2", created: "2026-01-01", deadline: "" }],
        });

        const items = await db.value("SELECT items FROM #__secretary_documents WHERE title = 'Reminder with a line'");
        expect(Object.values(JSON.parse(items)).map((line) => line.subjectid)).toEqual([2]);
    });

    test("a document's contact is one the user may see", async ({ as, db }) => {
        const staff = await as("staff");
        const save = (title, changes) =>
            staff.save("task=document.add&catid=2", "document.apply", {
                title,
                subject: { 0: 0, 1: "Typed Name" },
                ...changes,
            });

        // The Super User's contact and one of the other business, as the contact or its connection
        for (const [title, changes] of [
            ["For contact 3", { subjectid: 3 }],
            ["For contact 100", { subjectid: 100 }],
            ["Connected to contact 3", { subjectid: 2, subject: { 0: 0, 1: "Stan Staff", 7: 3 } }],
        ]) {
            const reply = await save(title, changes);
            expect(reply.messages, title).toContain("There is an error with: Contact");
            expect(await db.count("documents", `title = '${title}'`), title).toBe(0);
        }

        // The name and place of the Super User's contact typed in make a new contact
        await save("Typed like contact 3", { subjectid: 0, subject: { 0: 0, 1: "Secret Contact", 4: "Secretburg" } });
        const typed = await db.value(
            "SELECT subjectid FROM #__secretary_documents WHERE title = 'Typed like contact 3'",
        );
        expect(typed).toBeGreaterThan(100);

        // A contact the document has stays, also one the user may not see
        await db.run("UPDATE #__secretary_documents SET subjectid = 3 WHERE id = 2");
        const kept = await staff.save("task=document.edit&id=2&catid=2", "document.apply", { title: "Kept contact" });
        expect(kept.messages).toContain("Successfully saved");
        expect(await db.field("documents", 2, "subjectid")).toBe(3);
    });

    test("a document's contact is shown with it only to those who may see the contact", async ({ as, db }) => {
        // Staff's document for the Super User's contact, linked to staff's project
        await db.run("UPDATE #__secretary_documents SET subjectid = 3 WHERE id = 2");
        await db.run("UPDATE #__secretary_times SET document_id = 2 WHERE id = 3");
        const staff = await as("staff");

        for (const query of [
            "task=ajax.search&section=documents&term=Staff",
            "task=time.edit&id=3&extension=projects",
        ]) {
            const reply = await staff.get(query);
            expect(reply.html, query).toContain("Staff invoice");
            expect(reply.shown("Secretburg", "secret@example.invalid"), query).toEqual([]);
        }
    });

    test("an event or a project names only a document the user may see", async ({ as, db }) => {
        const staff = await as("staff");
        const project = "task=time.edit&id=3&extension=projects";

        // The Super User's and one of the other business
        for (const id of [1, 100]) {
            const reply = await staff.save(project, "time.apply", { document_id: id });
            expect(reply.messages, `document ${id}`).toContain("There is an error with: Document");
        }
        expect(Number(await db.field("times", 3, "document_id"))).toBe(0);

        await staff.save(project, "time.apply", { document_id: 2 });
        expect(await db.field("times", 3, "document_id")).toBe(2);
    });

    test("a document someone else linked is shown only to those who may see it", async ({ as, db }) => {
        // Staff may see the project and the event, not the Super User's document
        await db.run("UPDATE #__secretary_times SET document_id = 1 WHERE id IN (3, 10)");
        const staff = await as("staff");

        for (const query of [
            "task=time.edit&id=3&extension=projects",
            "view=time&extension=projects&id=3",
            "view=time&extension=events&id=10",
        ]) {
            const reply = await staff.get(query);
            expect(reply.status, query).toBe(200);
            expect(reply.shown("Secret invoice", "Secretburg", "secret@example.invalid"), query).toEqual([]);
        }

        // Saving the project keeps the link
        await staff.save("task=time.edit&id=3&extension=projects", "time.apply", { title: "Linked by the Super User" });
        expect(await db.field("times", 3, "title")).toBe("Linked by the Super User");
        expect(await db.field("times", 3, "document_id")).toBe(1);
    });

    test("only those with Configure link a contact with a user", async ({ as, db, seed }) => {
        // The editor may edit contacts, but not see the documents of others
        await db.rules("com_secretary.document", {
            "core.show.other": { [seed.group.Editors]: 0 },
            "core.edit": { [seed.group.Editors]: 0 },
        });
        const editor = await as("editor");
        const reply = await editor.save("task=subject.edit&id=3", "subject.apply", { created_by: seed.user.editor });
        expect(reply.messages).toContain("Successfully saved");
        expect(await db.field("subjects", 3, "created_by")).toBe(seed.user.admin);
        // The documents addressed to the contact stay the Super User's
        expect((await editor.get("view=document&id=3")).shown("Invoice seven")).toEqual([]);

        await (await as("admin")).save("task=subject.edit&id=5", "subject.apply", { created_by: seed.user.regina });
        expect(await db.field("subjects", 5, "created_by")).toBe(seed.user.regina);
    });

    test("a search field shows the title only of a record the user may see", async ({ as, db }) => {
        const field = await db.insert("fields", {
            title: "Order",
            description: "",
            hard: "order",
            type: "search",
            extension: "documents",
            values: "documents",
            standard: "",
        });
        const staff = await as("staff");
        // The value is a document's number, from the request
        const box = async (id) =>
            JSON.parse(
                (await staff.post("", "ajax.getField", { id: field, extension: "documents", standard: id })).html,
            ).box;

        expect(await box(2)).toContain('value="Staff invoice"');
        expect(await box(1)).not.toContain("Secret invoice");
        expect(await box(100)).not.toContain("Beta invoice");
    });

    test("the dashboard lists the activities of the active business, by the rules of their records", async ({
        as,
        db,
        seed,
    }) => {
        const now = new Date().toISOString().slice(0, 19).replace("T", " ");
        const activity = (business, itemID, user) =>
            db.insert("activities", {
                extension: "documents",
                business,
                catid: 2,
                itemID,
                action: "edited",
                created: now,
                created_by: user,
            });
        const beta = await activity(2, 100, seed.user.staff);
        await activity(1, 1, seed.user.admin);
        const listed = async (user) => {
            const html = (await (await as(user)).get("view=dashboard")).html;

            return [1, 100].filter((id) => new RegExp(`view=document&(amp;)?id=${id}\\b`).test(html));
        };

        expect(await listed("editor")).toEqual([1]);
        // Staff edited Beta's document, but Alpha is active
        expect(await listed("staff")).toEqual([]);

        // Show other denied on documents, past the component's
        await db.rules("com_secretary.document", { "core.show.other": { [seed.group.Editors]: 0 } });
        expect(await listed("editor")).toEqual([]);

        await (await as("admin")).post("view=dashboard", "dashboard.delete", { "cid[]": beta });
        expect(await db.count("activities", `id = ${beta}`)).toBe(1);
    });

    test("a new document takes as its lines only products the user may see", async ({ as, db, seed }) => {
        const secret = await db.insert("products", {
            business: 1,
            year: 2026,
            nr: "P-S",
            title: "Secret product",
            description: "",
            entity: "",
            items: "[]",
            taxRate: 0,
            priceCost: 4711.11,
            priceSale: 4712.22,
            created_by: seed.user.admin,
        });
        const staff = await as("staff");

        // To buy (2) and to sell: the Super User's, one of the other business and staff's
        for (const usage of [2, 1]) {
            const query = `view=document&layout=edit&catid=2&pusage=${usage}&pid=${secret},100,1`;
            const reply = await staff.get(query);
            expect(reply.shown("Alpha product", "Secret product", "4711.1", "4712.2", "Beta product"), query).toEqual([
                "Alpha product",
            ]);
        }
    });

    test("a record is connected only with contacts the user may see", async ({ as, db, seed }) => {
        const staff = await as("staff");
        const own = await db.insert("subjects", {
            business: 1,
            state: 13,
            gender: 0,
            firstname: "Own",
            lastname: "Connection",
            street: "",
            zip: "",
            location: "",
            created_by: seed.user.staff,
            created: "2026-01-01",
            fields: "[]",
        });
        const forms = [
            ["task=subject.edit&id=2", "subject.apply"],
            ["task=time.edit&id=3&extension=projects", "time.apply"],
            ["task=time.edit&id=2&extension=tasks&pid=3", "time.apply"],
        ];
        const named = async () =>
            [
                ...(await db.column("SELECT two FROM #__secretary_connections")),
                ...(await db.column("SELECT one FROM #__secretary_connections")),
                await db.field("times", 3, "contacts"),
                await db.field("tasks", 2, "contacts"),
            ].join(" ");

        // The Super User's contact and one of the other business
        for (const [query, task] of forms) {
            for (const id of [3, 100]) {
                const reply = await staff.save(query, task, { features: { 0: { id, note: "Planted" } } });
                expect.soft(reply.messages, `${query} with ${id}`).toContain("There is an error with: Contact");
            }
        }
        expect.soft(await named()).not.toMatch(/\b(3|100)\b|Planted/);

        // Staff's own contact
        for (const [query, task] of forms) {
            const reply = await staff.save(query, task, { features: { 0: { id: own, note: "Own" } } });
            expect(reply.messages, query).toContain("Successfully saved");
        }
        expect(await db.count("connections", `two = ${own} AND note = 'Own'`)).toBe(3);

        // A connection the contact has stays, also with a contact the user may not see
        await db.run(
            "INSERT INTO #__secretary_connections (extension, one, two, note) VALUES ('subjects', 2, 3, 'Kept'), ('subjects', 3, 2, 'Kept')",
        );
        const kept = await staff.save("task=subject.edit&id=2", "subject.apply", {
            features: { 0: { id: 3, note: "Kept" } },
        });
        expect(kept.messages).toContain("Successfully saved");
        expect(await db.count("connections", "extension = 'subjects' AND note = 'Kept'")).toBe(2);

        // A product's suppliers, saved by the editor, who may see every contact of the active business
        const editor = await as("editor");
        const product = "task=product.edit&id=1";
        const refused = await editor.save(product, "product.apply", { features: { 0: { id: 100, note: "Planted" } } });
        expect.soft(refused.messages).toContain("There is an error with: Contact");
        expect.soft(String(await db.field("products", 1, "contacts"))).not.toContain("Planted");

        const supplier = await editor.save(product, "product.apply", { features: { 0: { id: 3, note: "Supplier" } } });
        expect(supplier.messages).toContain("Successfully saved");
        expect(await db.field("products", 1, "contacts")).toContain('"id":"3"');
    });

    test("the status button changes only what the user may change", async ({ as, db }) => {
        const editor = await as("editor");
        const staff = await as("staff");
        await editor.post("", "ajax.setStates", { section: "messages", id: 1 });
        expect(await db.field("messages", 1, "state")).toBe(9);

        await staff.post("", "ajax.setStates", { section: "documents", id: 1 });
        expect(await db.field("documents", 1, "state")).toBe(5);

        await staff.post("", "ajax.setStates", { section: "documents", id: 2 });
        await editor.post("", "ajax.setStates", { section: "documents", id: 1 });
        expect(await db.column("SELECT state FROM #__secretary_documents WHERE id IN (1, 2) ORDER BY id")).toEqual([
            6, 6,
        ]);
    });

    test("a customer cannot stop the timer of a task", async ({ as, db }) => {
        await (await as("carol", "site")).link("task=ajax.projectTimer&action=stop&itemID=1&pid=1");
        expect(await db.field("tasks", 1, "totaltime")).toBe(3600);
    });

    test("a team member stops their timer", async ({ as, db }) => {
        await db.run("UPDATE #__secretary_activities SET created = NOW() - INTERVAL 1 HOUR WHERE id = 1");
        const reply = await (await as("editor")).link("task=ajax.projectTimer&action=stop&itemID=1&pid=1");
        // One hour before plus the hour since the start, give or take the seconds of the test
        expect(reply.html).toBe("2 h");
        const total = await db.field("tasks", 1, "totaltime");
        expect(total).toBeGreaterThanOrEqual(7200);
        expect(total).toBeLessThan(7215);
    });

    test("the place search finds only the contacts a user may see", async ({ as }) => {
        const carol = await as("carol", "site");
        const zips = async (client, term) =>
            JSON.parse((await client.get(`task=ajax.searchSubjectLocation&type=zip&term=${term}`)).html);
        expect(await zips(carol, 9)).toEqual([]);
        expect(await zips(carol, 1)).toEqual([expect.objectContaining({ zip: "11111" })]);
        expect(await zips(await as("editor"), 9)).toEqual([expect.objectContaining({ zip: "99999" })]);
    });

    test("the e-mail text of a document changes only with Edit on it", async ({ as, db }) => {
        const update = async (client, id, subject) =>
            client.post(`task=ajax.update&table=documents&id=${id}`, "ajax.update", {
                "jform[fields][message][subject]": subject,
                "jform[fields][message][text]": "x",
            });
        await update(await as("editor"), 1, "By editor");
        expect(JSON.parse(await db.field("documents", 1, "fields")).message.subject).toBe("Your invoice");

        await update(await as("staff"), 2, "By staff");
        expect(JSON.parse(await db.field("documents", 2, "fields")).message.subject).toBe("By staff");
    });

    test("progress changes only with Edit on the task", async ({ as, db }) => {
        const progress = (client, id, value) =>
            client.link(`task=ajax.saveProgress&value=${value}&id=${id}&extension=tasks`);
        const editor = await as("editor");
        await progress(editor, 1, 99);
        await progress(await as("staff"), 1, 77);
        expect(await db.field("tasks", 1, "progress")).toBe(10);

        expect((await progress(editor, 2, 55)).html).toContain("Successfully saved");
        expect(await db.field("tasks", 2, "progress")).toBe(55);
    });

    test("whether a number is taken is told only to those who may create documents", async ({ as }) => {
        const taken = async (client, catid, id) =>
            (await client.get(`task=ajax.checkDocumentNumber&nr=7&catid=${catid}&id=${id}`)).html.includes(
                "number-in-use",
            );
        expect(await taken(await as("carol", "site"), 2, 0)).toBe(false);
        expect(await taken(await as("staff"), 100, 0)).toBe(false);
        expect(await taken(await as("staff"), 2, 0)).toBe(true);
        expect(await taken(await as("admin"), 2, 3)).toBe(false);
    });
});

test.describe("rules on a section or a record", () => {
    test("Edit denied on the events section holds against Edit on the component", async ({ as, db, seed }) => {
        await db.rules("com_secretary.time", { "core.show": { 1: 1 }, "core.edit": { [seed.group.Editors]: 0 } });
        const editor = await as("editor");
        await editor.save(
            "task=time.add&extension=events",
            "time.apply",
            { id: 2, location_id: 0, document_id: 0, title: "Changed by editor" },
            {
                to: "view=time&layout=edit&id=2&extension=events",
            },
        );
        await editor.post("view=documents", "times.saveOrder", { "order[2]": 0, "order[1]": 0 });
        expect(await title(db, "times", 2)).toBe("Weekly event");
        expect(await db.column("SELECT ordering FROM #__secretary_times WHERE id IN (1, 2) ORDER BY id")).toEqual([
            1, 1,
        ]);
    });

    test("Edit denied on templates holds", async ({ as, db, seed }) => {
        await db.rules("com_secretary.template", { "core.edit": { [seed.group.Editors]: 0 } });
        const editor = await as("editor");
        expect((await editor.get("task=template.edit&id=1")).messages).toContain("Edit not permitted");

        await editor.save(
            "task=template.add&extension=documents",
            "template.apply",
            { id: 1, title: "Changed by editor" },
            {
                to: "view=template&layout=edit&id=1",
            },
        );
        expect(await title(db, "templates", 1)).toBe("Alpha template");
    });

    test("the status button follows the rules of templates, also for a template without its own entry", async ({
        as,
        db,
        seed,
    }) => {
        // Edit alone also allows it.
        await db.rules("com_secretary.template", {
            "core.edit": { [seed.group.Editors]: 0 },
            "core.edit.state": { [seed.group.Editors]: 0 },
        });
        await db.run("DELETE FROM #__assets WHERE name = 'com_secretary.template.1'");
        await db.run("UPDATE #__secretary_templates SET asset_id = 0 WHERE id = 1");
        await (await as("editor")).post("", "ajax.setStates", { section: "templates", id: 1 });
        expect(await db.field("templates", 1, "state")).toBe(19);
    });

    test("Create denied on products holds for the button and for the form", async ({ as, db }) => {
        const staff = await as("staff");
        expect((await staff.get("task=product.add")).messages).toContain("Create record not permitted");
        await staff.save(
            "view=product&layout=edit&id=1",
            "product.save",
            { id: 0, title: "Staff product" },
            { to: "view=product&layout=edit" },
        );
        expect(await db.count("products")).toBe(2);
    });

    test("the fields, a system setting, are for administrators", async ({ as, db }) => {
        expect((await (await as("editor")).get("task=item.edit&extension=fields&id=1")).messages).toContain(
            "Edit not permitted",
        );

        const admin = await as("admin");
        const reply = await admin.save("task=item.edit&extension=fields&id=1", "item.apply", {
            description: "Admin field",
        });
        expect(reply.messages).toContain("Successfully saved");
        expect(await db.value("SELECT description FROM #__secretary_fields WHERE id = 1")).toBe("Admin field");
    });

    test("only a Super User sets up or changes a query or a search field", async ({ as, db, seed }) => {
        const query = "SELECT id, title FROM #__secretary_documents";
        const admin = await as("admin");
        const made = await admin.save("task=item.add&extension=fields", "item.apply", {
            title: "Documents",
            extension: "documents",
            type: "sql",
            values: query,
        });
        expect(made.messages).toContain("Successfully saved");
        const stored = await db.value("SELECT id FROM #__secretary_fields WHERE title = 'Documents'");
        const fields = await db.count("fields");

        // The editor with Configure on Secretary
        const rules = JSON.parse(await db.value("SELECT rules FROM #__assets WHERE name = 'com_secretary'"));
        rules["core.admin"] = { ...rules["core.admin"], [seed.group.Editors]: 1 };
        await db.rules("com_secretary", rules);
        const editor = await as("editor");
        const change = "UPDATE #__secretary_subjects SET lastname = 'Changed' WHERE id = 3";

        for (const [type, values] of [
            ["sql", change],
            ["search", "documents"],
        ]) {
            const reply = await editor.save("task=item.add&extension=fields", "item.apply", {
                title: `A ${type} field`,
                extension: "documents",
                type,
                values,
            });
            expect(reply.messages, type).toContain("Permission failed");
        }
        expect(await db.count("fields")).toBe(fields);

        const reply = await editor.save(`task=item.edit&extension=fields&id=${stored}`, "item.apply", {
            type: "text",
            values: change,
        });
        expect(reply.messages).toContain("Permission failed");
        expect(await db.run("SELECT type, `values` FROM #__secretary_fields WHERE id = ?", [stored])).toEqual([
            { type: "sql", values: query },
        ]);
    });

    test("a record's edit form follows a rule on the record", async ({ as }) => {
        // Edit is denied to the editor on document 1 itself
        const editor = await as("editor");
        expect((await editor.get("view=document&layout=edit&id=1")).html).not.toMatch(/name="jform\[title\]"/);
        expect((await editor.get("view=document&layout=edit&id=3")).html).toMatch(/name="jform\[title\]"/);
    });

    test("the settings are deleted only with Configure", async ({ as, db }) => {
        const spare = await db.insert("status", { title: "Spare", description: "", extension: "documents" });
        const tables = ["status", "fields", "currencies", "settings"];
        const counts = () => Promise.all(tables.map((table) => db.count(table)));
        const before = await counts();
        const editor = await as("editor");

        for (const [extension, id] of [
            ["status", spare],
            ["fields", 9],
            ["currencies", 1],
            ["settings", 1],
        ]) {
            const reply = await editor.post(`view=items&extension=${extension}`, "items.delete", {
                "cid[]": id,
                extension,
            });
            expect(reply.messages, extension).toContain("Delete not permitted");
        }
        expect(await counts()).toEqual(before);

        await (
            await as("admin")
        ).post("view=items&extension=status", "items.delete", {
            "cid[]": spare,
            extension: "status",
        });
        expect(await db.count("status", `id = ${spare}`)).toBe(0);
    });

    test("of the stored files, only the e-mail files the list shows are deleted, and only with Configure", async ({
        as,
    }) => {
        // As Secretary writes them; the site has to be able to delete them
        const files = ["1/emails/document-2.eml", "2/emails/document-100.eml", "1/document/2_kept.pdf"];

        for (const file of files) {
            const target = `${uploads("site")}/${file}`;
            fs.mkdirSync(path.dirname(target), { recursive: true });
            fs.writeFileSync(target, "x");
            fs.chmodSync(path.dirname(target), 0o777);
        }
        const kept = () => files.filter((file) => fs.existsSync(`${uploads("site")}/${file}`));
        const deleteFiles = async (user, ...cid) =>
            (await as(user)).post("view=items&extension=uploads", "items.deleteFiles", { "cid[]": cid });

        await deleteFiles("editor", ...files);
        expect(kept()).toEqual(files);

        // Of another business, and a document's attachment
        await deleteFiles("admin", files[1], files[2]);
        expect(kept()).toEqual(files);

        await deleteFiles("admin", files[0]);
        expect(kept()).toEqual(files.slice(1));
    });

    test("rebuilding the categories is not open on the site", async ({ as }) => {
        const reply = await (
            await as("carol", "site")
        ).post("view=folders", "folders.rebuild", { extension: "documents" });
        expect(reply.status).toBe(404);
    });

    test("the reports are for those who may see the records of everyone", async ({ as }) => {
        const pages = ["view=reports", "view=reports&layout=default_contacts&format=raw"];

        for (const [user, side] of [
            ["staff", "admin"],
            ["carol", "site"],
        ]) {
            const client = await as(user, side);

            for (const query of pages) {
                const reply = await client.get(query);
                expect(reply.status, `${user} ${query}`).toBe(403);
                expect(reply.shown("Secretburg"), `${user} ${query}`).toEqual([]);
            }
        }

        for (const user of ["editor", "admin"]) {
            const client = await as(user);

            for (const query of pages) {
                const reply = await client.get(query);
                expect(reply.status, `${user} ${query}`).toBe(200);
                expect(reply.shown("Secretburg"), `${user} ${query}`).toEqual(["Secretburg"]);
            }
        }
    });
});

test.describe("what users may do keeps working", () => {
    test("staff saves its own document, task and a new location", async ({ as, db }) => {
        const staff = await as("staff");
        await staff.save("task=document.edit&id=2&catid=2", "document.apply", { title: "Own of staff" });
        await staff.save("task=time.edit&id=2&extension=tasks&pid=3", "time.apply", { title: "Own task of staff" });
        await staff.save("task=time.add&extension=tasks&pid=3", "time.save", {
            projectID: 3,
            title: "New task of staff",
        });
        await staff.save("task=location.add", "location.save", { title: "Place of staff" });

        expect(await title(db, "documents", 2)).toBe("Own of staff");
        expect(await title(db, "tasks", 2)).toBe("Own task of staff");
        expect(await db.count("tasks", "projectID = 3")).toBe(2);
        expect(await db.count("locations", "title = 'Place of staff'")).toBe(1);
    });

    test("staff copies its own project with its tasks", async ({ as, db }) => {
        const tasks = await db.count("tasks");
        await (
            await as("staff")
        ).save("task=time.edit&id=3&extension=projects", "time.save2copy", { title: "Staff project copy" });
        expect(await db.count("tasks")).toBe(tasks + 1);
    });

    test("the editor saves records of every section", async ({ as, db }) => {
        const editor = await as("editor");

        for (const [section, table, column, id, query] of [
            ["document", "documents", "title", 2, "&catid=2"],
            ["subject", "subjects", "lastname", 2, ""],
            ["product", "products", "title", 1, ""],
            ["location", "locations", "title", 1, ""],
            ["folder", "folders", "title", 2, "&extension=documents"],
            ["template", "templates", "title", 1, ""],
            ["time", "times", "title", 3, "&extension=projects"],
        ]) {
            const reply = await editor.save(`task=${section}.edit&id=${id}${query}`, `${section}.apply`, {
                [column]: `Editor ${section}`,
            });
            expect.soft(await db.field(table, id, column), `${section}: ${reply.messages}`).toBe(`Editor ${section}`);
        }
    });

    test("the editor adds a task to the Super User's project and changes a document's state, payment, lock and existence", async ({
        as,
        db,
        seed,
    }) => {
        const editor = await as("editor");
        await editor.save("task=time.add&extension=tasks&pid=1", "time.save", {
            projectID: 1,
            title: "Task of editor",
        });
        expect(await db.count("tasks", "projectID = 1")).toBe(2);

        await editor.post("view=documents", "document.batch", { "cid[]": 2, "batch[states]": 6 });
        expect(await db.field("documents", 2, "state")).toBe(6);
        await editor.link("task=documents.acquit&cid=2&catid=2");
        expect(await db.field("documents", 2, "paid")).toBe(238);
        await db.run("UPDATE #__secretary_documents SET checked_out = ?, checked_out_time = NOW() WHERE id = 2", [
            seed.user.admin,
        ]);
        await editor.post("view=documents", "documents.checkin", { "cid[]": 2 });
        expect(await db.field("documents", 2, "checked_out")).toBe(0);
        await editor.post("view=documents", "documents.delete", { "cid[]": 2 });
        expect(await db.count("documents", "id = 2")).toBe(0);
    });

    test("users see their own records, on the site too", async ({ as }) => {
        const staff = await as("staff");
        expect((await staff.get("view=document&id=2")).shown("Staff invoice")).toHaveLength(1);
        expect((await staff.get("view=document&format=raw&id=2")).shown("Staff invoice")).toHaveLength(1);
        expect((await (await as("staff", "site")).get("view=document&id=2")).shown("Staff invoice")).toHaveLength(1);
        expect((await (await as("carol", "site")).get("view=subject&id=1")).shown("Caroltown")).toHaveLength(1);
    });

    test("a section's view needs Show on it", async ({ as }) => {
        const staff = await as("staff");
        expect((await staff.get("view=time&id=1&extension=tasks&pid=1")).shown("Secret task")).toEqual([]);
        expect((await staff.get("view=time&layout=edit&id=1&extension=tasks&pid=1")).shown("Secret task")).toEqual([]);
        expect(
            (await (await as("carol", "site")).get("view=time&id=1&extension=tasks&pid=1")).shown("Secret task"),
        ).toEqual([]);

        const editor = await as("editor");
        expect((await editor.get("view=time&id=1&extension=tasks&pid=1")).shown("Secret task")).toHaveLength(1);
        expect((await editor.get("view=time&layout=edit&id=1&extension=tasks&pid=1")).shown("Secret task")).toEqual([]);
    });

    test("a Manager without access to the backend gets no page of it", async ({ as, db, seed }) => {
        const root = JSON.parse(await db.value("SELECT rules FROM #__assets WHERE name = 'root.1'"));
        delete root["core.login.admin"][seed.group.Staff];
        await db.rules("root.1", root);

        const staff = await as(null);
        const reply = await staff.send("/administrator/index.php", {
            username: "staff",
            passwd: process.env.E2E_PASSWORD,
            option: "com_login",
            task: "login",
            [await staff.token()]: 1,
        });
        expect(reply.html).toMatch(/name="passwd"/);
    });

    test("a registered user cannot run the backend's tasks on the site", async ({ as, db }) => {
        const regina = await as("regina", "site");
        const documents = await db.count("documents");

        for (const [task, data] of [
            ["documents.updateRepetitions", { "cid[]": 3 }],
            ["times.updateRepetitions", {}],
            ["businesses.setDefault", { id: 2 }],
            ["documents.deleteRepetitions", { "cid[]": 3 }],
        ]) {
            expect.soft((await regina.post("", task, data)).status, task).toBe(403);
        }

        expect(await db.count("documents")).toBe(documents);
        expect(await db.count("repetition")).toBe(4);
        expect(await db.value("SELECT id FROM #__secretary_businesses WHERE home = 1")).toBe(1);
    });
});
