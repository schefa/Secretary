// Text with markup in every text field of the records, as the forms store it
// (HTML-encoded), must stay text on every page: in a real browser, no script
// of it runs and no attribute of it lands in an element.
const { test, expect } = require("../support/test");
const { PAGES } = require("../support/pages");

/** Text that runs window.qa.push(label) if a page lets its markup through. */
const mark = (label) =>
    `Marked &lt;img src=x onerror=window.qa.push(&quot;${label}&quot;)&gt; &quot; onmouseover=&quot;1`;
const field = (label) => JSON.stringify([[1, mark(`${label} label`), mark(`${label} value`), "text"]]);

async function plantMarkup(db) {
    const ids = {};
    await db.run("UPDATE #__secretary_businesses SET title = ?, slogan = ?, address = ? WHERE id = 1", [
        mark("business"),
        mark("slogan"),
        mark("address"),
    ]);
    await db.run(
        "UPDATE #__secretary_subjects SET lastname = ?, street = ?, zip = ?, location = ?, phone = ?, email = ?, number = ?, fields = ? WHERE id = 1",
        [
            mark("contact"),
            mark("street"),
            mark("zip"),
            mark("place"),
            mark("phone"),
            mark("email"),
            mark("number"),
            field("contact"),
        ],
    );
    await db.run("UPDATE #__secretary_documents SET title = ?, text = ?, fields = ?, items = ? WHERE id = 2", [
        mark("document"),
        mark("text"),
        field("document"),
        JSON.stringify([
            {
                title: mark("item"),
                description: mark("item description"),
                pno: mark("pno"),
                entity: mark("entity"),
                quantity: 1,
                price: 1,
                total: 1,
                taxRate: 0,
            },
        ]),
    ]);
    await db.run(
        "UPDATE #__secretary_products SET title = ?, description = ?, nr = ?, entity = ?, fields = ? WHERE id = 1",
        [
            mark("product"),
            mark("product description"),
            mark("product number"),
            mark("product entity"),
            field("product"),
        ],
    );
    await db.run(
        "UPDATE #__secretary_locations SET title = ?, street = ?, zip = ?, location = ?, country = ? WHERE id = 1",
        [mark("location"), mark("location street"), mark("location zip"), mark("location place"), mark("country")],
    );
    await db.run("UPDATE #__secretary_folders SET title = ?, alias = ?, description = ? WHERE id = 2", [
        mark("category"),
        mark("alias"),
        mark("category description"),
    ]);
    // Both name the marked document
    await db.run("UPDATE #__secretary_times SET title = ?, contacts = ?, document_id = 2 WHERE id = 2", [
        mark("event"),
        JSON.stringify([{ id: "2", note: mark("note") }]),
    ]);
    await db.run("UPDATE #__secretary_times SET title = ?, text = ?, document_id = 2 WHERE id = 1", [
        mark("project"),
        mark("project text"),
    ]);
    await db.run("UPDATE #__secretary_tasks SET title = ?, text = ? WHERE id = 1", [mark("task"), mark("task text")]);
    // The dashboard lists the marked document as an overdue invoice of the
    // marked contact, and the marked event and task as coming up tomorrow
    await db.run("UPDATE #__secretary_businesses SET guv1 = '[\"2\"]' WHERE id = 1");
    await db.run(
        "UPDATE #__secretary_documents SET nr = '', subjectid = 1, deadline = DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id = 2",
    );
    await db.run(
        "UPDATE #__secretary_times SET startDate = DATE_ADD(CURDATE(), INTERVAL 34 HOUR), endDate = DATE_ADD(CURDATE(), INTERVAL 35 HOUR) WHERE id = 2",
    );
    await db.run("UPDATE #__secretary_tasks SET endDate = DATE_ADD(CURDATE(), INTERVAL 34 HOUR) WHERE id = 1");
    await db.run("UPDATE #__secretary_templates SET title = ? WHERE id = 1", [mark("template")]);
    ids.place = await db.insert("locations", {
        business: 1,
        extension: "times",
        catid: 0,
        state: 2,
        title: mark("event location"),
        street: mark("event street"),
        zip: "1",
        location: mark("event place"),
        fields: "",
    });
    ids.entity = await db.insert("entities", { title: mark("entity"), description: mark("entity description") });
    ids.status = await db.insert("status", {
        title: mark("status"),
        description: mark("status description"),
        extension: "documents",
    });
    ids.field = await db.insert("fields", {
        title: mark("field"),
        description: mark("field description"),
        type: "text",
        extension: "documents",
        values: "",
        standard: mark("standard"),
    });
    ids.upload = await db.insert("uploads", {
        business: 1,
        title: mark("upload"),
        extension: "documents",
        itemID: 2,
        folder: "document",
        description: "",
    });
    await db.run(
        "INSERT INTO #__users SET name = ?, username = 'marked', email = 'marked@example.invalid', password = '', params = '{}', registerDate = NOW()",
        [`Marked O'Brien " onmouseover=window.qa.push(9) <img src=x onerror=window.qa.push("user")>`],
    );

    return ids;
}

/** The pages that show the marked records, besides those of PAGES. */
const recordPages = (ids) => [
    "view=subjects&filter_search=Marked",
    "view=subjects&layout=modal&tmpl=component&filter_search=Marked",
    "view=subjects&layout=modaljusers&tmpl=component&filter_search=marked",
    "view=subject&id=1",
    "task=subject.edit&id=1",
    "view=subject&layout=modal&tmpl=component&id=1",
    "view=documents&catid=0&filter_search=Marked",
    "view=documents&catid=2",
    "view=documents&layout=modal&tmpl=component&filter_search=Marked",
    "view=documents&catid=0&layout=deadline",
    "view=document&id=2",
    "task=document.edit&id=2&catid=2",
    "view=document&layout=preview&tmpl=component&id=2",
    "view=document&layout=email&tmpl=component&id=2",
    "task=document.add&catid=2&subject=%5B1,2%5D",
    "view=products&filter_search=Marked",
    "view=product&id=1",
    "task=product.edit&id=1",
    "view=locations&extension=documents&filter_search=Marked",
    "view=locations&layout=modal&tmpl=component&extension=documents&filter_search=Marked",
    "view=location&id=1",
    "task=location.edit&id=1&extension=documents",
    "view=locations&extension=times&filter_search=Marked",
    `view=location&id=${ids.place}`,
    "view=folder&extension=documents&id=2",
    "task=folder.edit&extension=documents&id=2",
    "view=time&extension=events&id=2",
    "task=time.edit&extension=events&id=2",
    "view=time&extension=projects&id=1",
    "task=time.edit&extension=projects&id=1",
    "view=time&extension=tasks&id=1&pid=1",
    "task=time.edit&extension=tasks&id=1&pid=1",
    ...["list", "day", "week", "month", "year"].map((section) => `view=times&extension=events&section=${section}`),
    "view=times&extension=projects",
    "view=times&extension=tasks",
    "view=business&id=1",
    "task=business.edit&id=1",
    "task=template.edit&id=1",
    `task=item.edit&extension=entities&id=${ids.entity}`,
    `task=item.edit&extension=status&id=${ids.status}`,
    `task=item.edit&extension=fields&id=${ids.field}`,
    `task=item.edit&extension=uploads&id=${ids.upload}`,
    "view=reports&extension=subjects",
];

test("no page runs the markup of a record", async ({ db, adminPage: page }) => {
    test.setTimeout(180_000);
    const ids = await plantMarkup(db);
    await page.addInitScript(() => {
        window.qa = [];
    });

    const findings = [];

    for (const query of [...PAGES, ...recordPages(ids)]) {
        const errors = [];
        const onError = (error) => errors.push(error.message);
        page.on("pageerror", onError);
        const response = await page.secretary(query);
        const ran = await page.evaluate(() => [
            ...window.qa,
            ...[...document.querySelectorAll('[onmouseover="1"]')].map(
                (element) => `attribute of ${element.tagName} ${element.name || element.id}`,
            ),
        ]);
        page.off("pageerror", onError);

        if (ran.length || response.status() !== 200 || errors.length) {
            findings.push({ query, status: response.status(), ran, errors });
        }
    }

    expect(findings).toEqual([]);
});

test("a currency is text on every page", async ({ as, db, page }) => {
    // The forms offer a list, but take what is posted. They drop scripts, not
    // other markup: a link to elsewhere would land on the Super User's pages.
    const staff = await as("staff");
    const editor = await as("editor");

    for (const reply of [
        await staff.save("task=document.edit&id=2&catid=2", "document.apply", { currency: "<i>Doc</i>" }),
        await editor.save("task=location.edit&id=1&extension=documents", "location.apply", { currency: "<i>Loc</i>" }),
        await editor.save("task=business.edit&id=1", "business.apply", {
            currency: '<a href="//else.invalid">Biz</a>',
        }),
    ]) {
        expect(reply.messages).toContain("Successfully saved");
    }

    // Counted as earnings of this month, and overdue
    await db.run("UPDATE #__secretary_businesses SET guv1 = '[\"2\"]' WHERE id = 1");
    await db.run(
        "UPDATE #__secretary_documents SET created = CURDATE(), deadline = DATE_SUB(CURDATE(), INTERVAL 1 DAY), paid = 0 WHERE id = 2",
    );

    const admin = await as("admin");

    for (const [query, shown] of [
        ["view=dashboard", ["<i>Doc</i>", '<a href="//else.invalid">Biz</a>']],
        ["view=reports&extension=documents", ["<i>Doc</i>"]],
        ["view=business&id=1", ['<a href="//else.invalid">Biz</a>']],
        ["view=locations&extension=documents", ["<i>Loc</i>"]],
        ["view=locations&layout=modal&tmpl=component&extension=documents", ["<i>Loc</i>"]],
        ["view=documents&catid=0", []],
        ["view=document&id=2", []],
        ["view=time&extension=projects&id=1", []],
    ]) {
        const { html } = await admin.get(query);
        const [text, elements] = await page.evaluate((source) => {
            const { body } = new DOMParser().parseFromString(source, "text/html");
            body.querySelectorAll("script").forEach((script) => script.remove());

            return [
                body.textContent,
                [...body.querySelectorAll("i, a")]
                    .filter((element) => ["Doc", "Loc", "Biz"].includes(element.textContent))
                    .map((element) => element.outerHTML),
            ];
        }, html);

        expect(elements, query).toEqual([]);

        for (const currency of shown) {
            expect(text, query).toContain(currency);
        }
    }
});

test("the pick dialogs hand the marked names over as text", async ({ db, adminPage: page }) => {
    await plantMarkup(db);

    for (const [query, callback] of [
        ["view=subjects&layout=modal&tmpl=component&filter_search=Marked", "jSelectUser"],
        ["view=documents&layout=modal&tmpl=component&filter_search=Marked", "jSelectDocument"],
        ["view=locations&layout=modal&tmpl=component&extension=documents&filter_search=Marked", "jSelectLocation"],
        ["view=subjects&layout=modaljusers&tmpl=component&filter_search=marked", "jSelectJUser"],
    ]) {
        await page.secretary(query);
        const result = await page.evaluate((name) => {
            const got = [];
            window.qa = [];
            window[name] = (...args) => got.push(args);
            window.parent[name] = window[name];
            const entry = [...document.querySelectorAll("a[onclick]")].find((link) =>
                /Marked/i.test(link.textContent + link.getAttribute("onclick")),
            );
            entry?.click();

            return { found: Boolean(entry), got, ran: window.qa };
        }, callback);

        expect(result.found, query).toBe(true);
        expect(result.ran, query).toEqual([]);
        expect(JSON.stringify(result.got), query).toContain("Marked");
    }
});

test("the search boxes show the marked names as text", async ({ db, adminPage: page }) => {
    await plantMarkup(db);

    /** Types into a search box and returns its suggestions; picks the first. */
    const search = async (selector) => {
        const input = page.locator(selector).first();
        // Some boxes wait in a closed part of the form.
        await input.evaluate((element) => {
            for (let node = element; node && node !== document.body; node = node.parentElement) {
                if (getComputedStyle(node).display === "none") {
                    node.style.display = "block";
                }
            }
        });
        await input.fill("");
        await input.pressSequentially("Marked", { delay: 30 });
        const suggestions = page.locator("ul.ui-autocomplete li:visible");
        await suggestions.first().waitFor();
        const shown = await suggestions.allTextContents();
        await suggestions.first().click();

        return shown.join(" ");
    };
    const ran = () => page.evaluate(() => window.qa.splice(0));
    await page.addInitScript(() => {
        window.qa = [];
    });

    await page.secretary("task=document.add&catid=2");
    expect(await search("#jform_subject_name")).toContain("Marked <img src=x");
    expect(await search('input.table-item-title.pro[name="jform[items][0][title]"]')).toContain("Marked <img src=x");
    expect(await ran()).toEqual([]);
    expect(await page.locator('[onmouseover="1"]').count()).toBe(0);

    await page.secretary("task=time.add&extension=events");
    expect(await search("input.search-locations")).toContain("Marked <img src=x");
    expect(await ran()).toEqual([]);
    expect(await page.locator('[onmouseover="1"]').count()).toBe(0);
});

test.describe("values typed into the data fields of a form", () => {
    /** Text as a form posts it when that text is typed in: as is, or HTML-encoded once or twice. */
    const encode = (text) =>
        text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    const typed = (label) => {
        const markup = `</textarea><img src=x onerror=window.qa.push("${label}")>" onmouseover="1`;

        return [markup, encode(markup), encode(encode(markup))];
    };

    test("stay text when the Super User opens the form", async ({ as, db, adminPage: page }) => {
        // A field that names a document by its number
        const search = await db.insert("fields", {
            title: "Order",
            description: "",
            hard: "order",
            type: "search",
            extension: "subjects",
            values: "documents",
            standard: "",
        });
        const fields = [
            [9, "textarea"],
            [7, "color"],
            [search, "order"],
        ].flatMap(([id, hard]) => typed(hard).map((values) => ({ id, hard, title: hard, values })));

        const reply = await (await as("staff")).save("task=subject.edit&id=2", "subject.apply", { fields });
        expect(reply.messages).toContain("Successfully saved");

        await page.addInitScript(() => {
            window.qa = [];
        });
        await page.secretary("task=subject.edit&id=2");
        await expect(page.locator(".fields-items .field-item")).toHaveCount(fields.length);
        expect(await page.evaluate(() => window.qa)).toEqual([]);
        expect(await page.locator('[onmouseover="1"]').count()).toBe(0);
    });

    test("come back as they were typed", async ({ as, db, adminPage: page }) => {
        const note = `Tom & Jerry's "Show"`;
        await (
            await as("staff")
        ).save("task=subject.edit&id=2", "subject.apply", {
            fields: [
                { id: 9, hard: "textarea", title: "Note", values: note },
                { id: 7, hard: "color", title: "Colour", values: "#a1b2c3" },
            ],
        });

        await page.secretary("task=subject.edit&id=2");
        await expect(page.locator(".fields-items .field-item")).toHaveCount(2);
        expect(await page.locator(".fields-items textarea").inputValue()).toBe(note);
        expect(await page.locator('.fields-items input[type="color"]').inputValue()).toBe("#a1b2c3");
    });
});

test("a repetition's numbers are stored as numbers, and stay numbers in the forms", async ({
    as,
    db,
    adminPage: page,
}) => {
    const posted = { check: 1, endTime: '2" onmouseover="1', zyklus: '3" onmouseover="1', type: "weeks" };
    const staff = await as("staff");

    for (const [query, task] of [
        ["task=document.edit&id=2&catid=2", "document.apply"],
        ["task=time.edit&id=3&extension=projects", "time.apply"],
    ]) {
        const reply = await staff.save(query, task, { repetition: posted });
        expect(reply.messages, query).toContain("Successfully saved");
    }
    for (const [table, id] of [
        ["documents", 2],
        ["times", 3],
    ]) {
        expect(JSON.parse(await db.field(table, id, "fields")).repetition, `${table} ${id}`).toEqual({
            check: 1,
            endTime: 2,
            zyklus: 3,
            type: "weeks",
        });
    }

    // As older releases stored them
    for (const table of ["times", "tasks"]) {
        await db.run(`UPDATE #__secretary_${table} SET fields = ? WHERE id = 2`, [
            JSON.stringify({ repetition: posted }),
        ]);
    }

    for (const query of [
        "task=document.edit&id=2&catid=2",
        "task=time.edit&id=3&extension=projects",
        "task=time.edit&id=2&extension=events",
        "task=time.edit&id=2&extension=tasks&pid=3",
    ]) {
        await page.secretary(query);
        expect(await page.locator('[onmouseover="1"]').count(), query).toBe(0);
    }
});

test("the parameters of a link stay text", async ({ adminPage: page }) => {
    await page.addInitScript(() => {
        window.qa = [];
    });

    // Joomla's filters take the tags out of the first, not the quotes out of the second
    const marks = [`"><img src=x onerror=window.qa.push("link")>`, `x" onmouseover="1" data-x="`];
    const links = [
        (marked) => `view=documents&currency=${marked}`,
        (marked) => `view=language&filter_search=${marked}`,
        (marked) => `view=items&extension=status&filter[category_id]=${marked}`,
    ];

    for (const link of links) {
        for (const marked of marks) {
            const query = link(encodeURIComponent(marked));
            await page.secretary(query);
            expect.soft(await page.evaluate(() => window.qa), query).toEqual([]);
            expect.soft(await page.locator('[onmouseover="1"]').count(), query).toBe(0);
        }
    }
});
