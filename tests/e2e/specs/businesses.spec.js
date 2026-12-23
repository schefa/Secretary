// Alpha Ltd (1) is the active business. The records of Beta Ltd (2), ids 100
// and 101, may neither show up nor change, not even for their owner, staff.
// Templates and locations are the exception: all businesses share them.
const { test, expect, encryptId } = require("../support/test");

const title = (db, table, id) => db.field(table, id, "title");
const BETA_TIMES = ["Beta project", "Beta event", "Beta task"];

test.describe("the projects, events and tasks of another business", () => {
    test("are in no list, calendar or single view", async ({ as, seed }) => {
        const editor = await as("editor");
        const list = await editor.get("view=times&section=list&filter_search=");
        expect(list.shown(...BETA_TIMES)).toEqual([]);
        expect(list.shown("Admin project", "Staff project", "Weekly event", "Secret task", "Staff task")).toHaveLength(
            5,
        );
        expect(
            (await editor.get("view=times&section=list&filter_search=task")).shown(
                "Beta task",
                "Secret task",
                "Staff task",
            ),
        ).toEqual(["Secret task", "Staff task"]);
        expect((await (await as("staff")).get("view=times&section=list&filter_search=")).shown(...BETA_TIMES)).toEqual(
            [],
        );

        const week = await editor.get(`view=times&section=week&week=${seed.week}&year=${seed.year}`);
        expect(week.shown("Beta event", "Weekly event")).toEqual(["Weekly event"]);

        for (const query of [
            "view=time&id=100&extension=projects",
            "view=time&id=101&extension=events",
            "view=time&id=100&extension=tasks&pid=100",
        ]) {
            expect((await editor.get(query)).shown(...BETA_TIMES), query).toEqual([]);
        }

        expect((await (await as("staff")).get("view=time&id=101&extension=events")).shown("Beta event")).toEqual([]);
        expect(
            (await (await as("staff", "site")).get("view=time&id=101&extension=events")).shown("Beta event"),
        ).toEqual([]);
    });

    test("are offered nowhere", async ({ as }) => {
        const editor = await as("editor");
        await editor.get("task=time.add&extension=tasks&pid=1");
        const taskForm = await editor.get("view=time&layout=edit&extension=tasks&pid=1");
        expect(taskForm.shown("Admin project", "Beta project")).toEqual(["Admin project"]);

        await editor.get("task=document.add&catid=2");
        expect((await editor.get("view=document&layout=edit&catid=2&tid=100")).shown(...BETA_TIMES)).toEqual([]);
        expect((await editor.get("view=document&layout=edit&catid=2&tid=1")).shown("Admin project")).toEqual([
            "Admin project",
        ]);

        // Contact 2 attends the weekly event and Beta's event.
        expect((await editor.get("view=subject&id=2")).shown("Weekly event", "Beta event")).toEqual(["Weekly event"]);
    });

    test("cannot be edited, saved or deleted", async ({ as, db }) => {
        const editor = await as("editor");

        for (const [id, extension] of [
            [100, "projects"],
            [101, "events"],
        ]) {
            expect((await editor.get(`task=time.edit&id=${id}&extension=${extension}`)).messages).toContain(
                "Edit not permitted",
            );
            expect(
                (await editor.get(`view=time&layout=edit&id=${id}&extension=${extension}`)).shown(...BETA_TIMES),
            ).toEqual([]);
            await editor.save(
                "task=time.edit&id=3&extension=projects",
                "time.apply",
                { title: "Changed by editor" },
                {
                    to: `view=time&layout=edit&id=${id}&extension=${extension}`,
                },
            );
        }

        expect((await editor.get("task=time.edit&id=100&extension=tasks&pid=100")).messages).toContain(
            "Edit not permitted",
        );
        await editor.save(
            "task=time.edit&id=2&extension=tasks&pid=3",
            "time.apply",
            { projectID: 100, title: "Changed by editor" },
            {
                to: "view=time&layout=edit&id=100&extension=tasks&pid=100",
            },
        );

        expect(await db.column("SELECT title FROM #__secretary_times WHERE id IN (100, 101) ORDER BY id")).toEqual([
            "Beta project",
            "Beta event",
        ]);
        expect(await title(db, "tasks", 100)).toBe("Beta task");

        const deleted = await editor.post("view=times", "times.delete", [
            ["cid[]", 101],
            ["cid[task][]", 100],
        ]);
        expect(deleted.messages).toContain("Delete not permitted");
        expect(await db.count("times", "id = 101")).toBe(1);
        expect(await db.count("tasks", "id = 100")).toBe(1);
    });

    test("keep their order, state, lock and progress", async ({ as, db, seed }) => {
        const editor = await as("editor");
        const ordering = () => db.column("SELECT ordering FROM #__secretary_times WHERE id IN (100, 101) ORDER BY id");

        await editor.post("view=times", "times.saveOrder", { "order[101]": 1, "order[100]": 2 });
        expect(await ordering()).toEqual([3, 4]);
        expect((await editor.post("view=times", "times.orderup", { "cid[]": 101 })).messages).toContain(
            "Edit state is not permitted",
        );
        expect(await ordering()).toEqual([3, 4]);

        await editor.post("view=times", "time.batch", { "cid[]": 101, "batch[states]": 20 });
        await editor.post("view=times", "time.batch", { "cid[task][]": 100, "batch[states]": 20 });
        expect(await db.field("times", 101, "state")).toBe(21);
        expect(await db.field("tasks", 100, "state")).toBe(21);

        await db.run("UPDATE #__secretary_times SET checked_out = ?, checked_out_time = NOW() WHERE id = 101", [
            seed.user.admin,
        ]);
        await editor.post("view=times", "times.checkin", { "cid[]": 101 });
        expect(await db.field("times", 101, "checked_out")).toBe(seed.user.admin);

        await editor.link("task=ajax.saveProgress&value=99&id=100&extension=tasks");
        expect(await db.field("tasks", 100, "progress")).toBe(20);
    });

    test("get no tasks, not even from their owner", async ({ as, db }) => {
        const editor = await as("editor");
        await editor.post("view=times", "time.batch", { "cid[task][]": 2, "batch[project_id_copy]": 100 });

        const staff = await as("staff");
        expect((await staff.get("task=time.add&extension=tasks&pid=100")).messages).toContain(
            "Create record not permitted",
        );
        await staff.save(
            "task=time.add&extension=tasks&pid=3",
            "time.save",
            { projectID: 100, title: "Staff in project 100" },
            {
                to: "view=time&layout=edit&extension=tasks&pid=100",
            },
        );

        expect(await db.count("tasks", "projectID = 100")).toBe(1);
    });

    test("cannot be signed up for", async ({ as, db }) => {
        const carol = await as("carol", "site");
        const reply = await carol.post("", "time.subscription", {
            extension: "events",
            id: encryptId(101),
            cid: encryptId(1),
        });
        expect(reply.messages).toContain("not found: Event");
        expect(JSON.parse(await db.field("times", 101, "contacts"))).toEqual([{ id: "2", note: "" }]);
    });
});

test.describe("repetitions and products of another business", () => {
    test("are not offered and not run", async ({ as, db }) => {
        const editor = await as("editor");
        expect(
            (await editor.get("view=documents&layout=repetition&tmpl=component")).shown(
                "Beta invoice",
                "Staff invoice",
            ),
        ).toEqual(["Staff invoice"]);
        expect(
            (await editor.get("view=times&layout=repetition&tmpl=component")).shown("Beta event", "Weekly event"),
        ).toEqual(["Weekly event"]);

        await editor.post("view=documents", "documents.updateRepetitions", { "cid[]": 2 });
        expect(await db.count("documents", "business = 2")).toBe(1);

        const times = await db.count("times", "business = 2");
        const reply = await editor.post("view=times", "times.updateRepetitions");
        expect(reply.messages).toContain("Repetitions saved");
        expect(await db.count("times", "business = 2")).toBe(times);
    });

    test("are not deleted", async ({ as, db }) => {
        // 2 is a document of Beta's, 1 a repetition of times.
        await (await as("editor")).post("view=documents", "documents.deleteRepetitions", { "cid[]": [2, 1] });
        expect(await db.column("SELECT id FROM #__secretary_repetition ORDER BY id")).toEqual([1, 2, 3, 4]);
    });

    test("a document's line items do not become products of the active business", async ({ as, db }) => {
        const reply = await (await as("editor")).post("view=documents", "documents.updateProducts", { "cid[]": 100 });
        expect(reply.messages).toContain("Please first make a selection from the list.");
        expect(await db.count("products", "title = 'Beta item'")).toBe(0);
    });
});

test.describe("the active business's own", () => {
    test("projects and events can be ordered, changed, locked and copied", async ({ as, db, seed }) => {
        const editor = await as("editor");
        await editor.post("view=times", "times.saveOrder", { "order[3]": 1, "order[1]": 2 });
        expect(await db.column("SELECT ordering FROM #__secretary_times WHERE id IN (1, 3) ORDER BY id")).toEqual([
            2, 1,
        ]);

        await editor.post("view=times", "time.batch", { "cid[]": 2, "batch[states]": 20 });
        await editor.post("view=times", "time.batch", { "cid[task][]": 2, "batch[states]": 20 });
        expect(await db.field("times", 2, "state")).toBe(20);
        expect(await db.field("tasks", 2, "state")).toBe(20);

        await editor.post("view=times", "time.batch", { "cid[task][]": 2, "batch[project_id_copy]": 1 });
        expect(await db.count("tasks", "projectID = 1")).toBe(2);

        await db.run("UPDATE #__secretary_times SET checked_out = ?, checked_out_time = NOW() WHERE id = 2", [
            seed.user.admin,
        ]);
        await editor.post("view=times", "times.checkin", { "cid[]": 2 });
        expect(await db.field("times", 2, "checked_out")).toBe(0);
    });

    test("projects move up and down among themselves only", async ({ as, db }) => {
        const editor = await as("editor");
        const ordering = (ids) => db.column(`SELECT ordering FROM #__secretary_times WHERE id IN (${ids}) ORDER BY id`);

        expect((await editor.post("view=times", "times.orderup", { "cid[]": 3 })).messages).toContain("Ordering saved");
        expect(await ordering("1, 2, 3")).toEqual([1, 2, 1]);

        await editor.post("view=times", "times.orderdown", { "cid[]": 3 });
        expect(await ordering("100, 101")).toEqual([3, 4]);
    });

    test("a project picked without tasks copies none", async ({ as, db }) => {
        await (await as("editor")).post("view=times", "time.batch", { "cid[]": 1, "batch[project_id_copy]": 3 });
        expect(await db.count("tasks", "projectID = 3")).toBe(1);
    });

    test("repetitions make records of the active business", async ({ as, db }) => {
        const editor = await as("editor");
        const documents = await db.count("documents", "business = 1");
        await editor.post("view=documents", "documents.updateRepetitions", { "cid[]": 3 });
        expect(await db.count("documents", "business = 1")).toBeGreaterThan(documents);
        expect(await db.count("documents", "business = 2")).toBe(1);

        const times = await db.count("times", "business = 1");
        await editor.post("view=times", "times.updateRepetitions");
        expect(await db.count("times", "business = 1")).toBeGreaterThan(times);

        await editor.post("view=documents", "documents.deleteRepetitions", { "cid[]": 3 });
        expect(await db.column("SELECT id FROM #__secretary_repetition ORDER BY id")).toEqual([1, 2, 4]);
    });

    test("a document's line items become products", async ({ as, db }) => {
        const reply = await (await as("editor")).post("view=documents", "documents.updateProducts", { "cid[]": 2 });
        expect(reply.messages).toContain("The following products were updated");
        expect(await db.value("SELECT business FROM #__secretary_products WHERE title = 'Alpha item'")).toBe(1);
    });

    test("an event and a task are deleted", async ({ as, db }) => {
        const reply = await (
            await as("editor")
        ).post("view=times", "times.delete", [
            ["cid[]", 2],
            ["cid[task][]", 2],
        ]);
        expect(reply.messages).toContain("2 deleted");
        expect(await db.count("times", "id = 2")).toBe(0);
        expect(await db.count("tasks", "id = 2")).toBe(0);
    });

    test("the dashboard module lists only its categories", async ({ as }) => {
        const dashboard = await (await as("admin")).get("/administrator/index.php");
        expect(dashboard.shown("Alpha dates", "Beta dates")).toEqual(["Alpha dates"]);
    });
});

test.describe("templates and locations", () => {
    test("of all businesses are offered and listed", async ({ as }) => {
        const editor = await as("editor");
        await editor.get("task=document.edit&id=2&catid=2");
        const form = await editor.get("view=document&layout=edit&id=2&catid=2");
        expect(
            form.shown("Alpha template", "Shared template", "Beta template", "Alpha office", "Beta office"),
        ).toHaveLength(5);

        const search = JSON.parse(
            (await editor.get("task=ajax.search&section=locations&extension=documents&term=office")).html,
        );
        expect(search.map((location) => location.title).sort()).toEqual(["Alpha office", "Beta office"]);

        expect(
            (await editor.get("view=templates")).shown("Alpha template", "Shared template", "Beta template"),
        ).toHaveLength(3);
        expect(
            (await editor.get("view=locations&extension=documents")).shown("Alpha office", "Beta office"),
        ).toHaveLength(2);
    });

    test("of all businesses are saved and keep where they were made", async ({ as, db }) => {
        const editor = await as("editor");

        for (const [section, id] of [
            ["template", 5],
            ["template", 100],
            ["location", 100],
        ]) {
            const reply = await editor.save(`task=${section}.edit&id=${id}`, `${section}.apply`, {
                title: `Editor ${section} ${id}`,
            });
            expect(reply.messages).toContain("Successfully saved");
            expect(await title(db, `${section}s`, id)).toBe(`Editor ${section} ${id}`);
        }

        expect(await db.value("SELECT business FROM #__secretary_templates WHERE id = 100")).toBe(2);
        expect(await db.value("SELECT business FROM #__secretary_locations WHERE id = 100")).toBe(2);
    });
});

test("the Super User who makes Beta the active business sees and changes only its records", async ({ as, db }) => {
    const admin = await as("admin");
    const businesses = await admin.get("view=businesses");
    expect(businesses.status).toBe(200);
    await admin.post("view=businesses", "businesses.setDefault", { "cid[]": 2 });
    expect(await db.value("SELECT id FROM #__secretary_businesses WHERE home = 1")).toBe(2);

    const list = await admin.get("view=times&section=list&filter_search=");
    expect(list.shown(...BETA_TIMES, "Staff project", "Weekly event")).toEqual(BETA_TIMES);

    const reply = await admin.save("task=time.edit&id=100&extension=projects", "time.apply", {
        title: "Admin in Beta",
    });
    expect(reply.messages).toContain("Successfully saved");
    expect(await title(db, "times", 100)).toBe("Admin in Beta");
    expect((await admin.get("view=time&id=3&extension=projects")).shown("Staff project")).toEqual([]);

    expect(
        (await admin.get("view=times&layout=repetition&tmpl=component")).shown("Beta event", "Weekly event"),
    ).toEqual(["Beta event"]);
    expect(
        (await admin.get("view=documents&layout=repetition&tmpl=component")).shown("Beta invoice", "Staff invoice"),
    ).toEqual(["Beta invoice"]);
});

test.describe("the active business", () => {
    test("stays when a business is saved or added", async ({ as, db }) => {
        const editor = await as("editor");

        const saved = await editor.save("task=business.edit&id=2", "business.apply", { title: "Beta saved" });
        expect(saved.messages).toContain("Successfully saved");
        expect(await title(db, "businesses", 2)).toBe("Beta saved");

        const added = await editor.save("task=business.add", "business.apply", { title: "Gamma Ltd" });
        expect(added.messages).toContain("Successfully saved");
        expect(await db.count("businesses", "title = 'Gamma Ltd'")).toBe(1);

        expect(await db.column("SELECT id FROM #__secretary_businesses WHERE home = 1")).toEqual([1]);
    });

    test("is the first business saved while none is", async ({ as, db }) => {
        await db.run("UPDATE #__secretary_businesses SET home = 0");
        const reply = await (
            await as("admin")
        ).save("view=business&layout=edit", "business.apply", {
            title: "First Ltd",
        });
        expect(reply.messages).toContain("Successfully saved");

        const first = await db.value("SELECT id FROM #__secretary_businesses WHERE title = 'First Ltd'");
        expect(await db.column("SELECT id FROM #__secretary_businesses WHERE home = 1")).toEqual([first]);
    });
});
