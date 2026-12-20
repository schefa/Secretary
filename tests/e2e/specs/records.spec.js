// Every single view, form and output format for an existing record, a new one
// and one that does not exist (as the Super User; what others may see is in
// permissions.spec.js).
const { test, expect } = require("../support/test");

const MISSING = 99999;

// section, query, an existing id, a text of that record
const SECTIONS = [
    ["document", "", 1, "Secret invoice"],
    ["subject", "", 1, "Caroltown"],
    ["product", "", 1, "Alpha product"],
    ["folder", "&extension=documents", 2, "Invoices"],
    ["location", "", 1, "Alpha office"],
    ["time", "&extension=events", 2, "Weekly event"],
    ["time", "&extension=projects", 1, "Admin project"],
    ["time", "&extension=tasks&pid=1", 1, "Secret task"],
    ["business", "", 1, "Alpha Ltd"],
];

test("a single view shows its record, and a missing one is not found", async ({ as }) => {
    const admin = await as("admin");

    for (const [section, query, id, text] of SECTIONS) {
        const missing = await admin.get(`view=${section}&id=${MISSING}${query}`);
        expect.soft(missing.status, `${section}${query} ${MISSING}`).toBe(404);

        const existing = await admin.get(`view=${section}&id=${id}${query}`);
        expect.soft(existing.status, `${section}${query} ${id}`).toBe(200);
        expect.soft(existing.shown(text), `${section}${query} ${id}`).toEqual([text]);
    }
});

test("a form opens for an existing record and for a new one", async ({ as }) => {
    const admin = await as("admin");

    for (const [section, query, id, text] of [...SECTIONS, ["template", "", 1, "Alpha template"]]) {
        const edit = await admin.get(`task=${section}.edit&id=${id}${query}`);
        expect.soft(edit.status, `${section}.edit ${id}`).toBe(200);
        expect.soft(edit.html, `${section}.edit ${id}`).toContain(text);

        const add = await admin.get(`task=${section}.add${query}${section === "document" ? "&catid=2" : ""}`);
        expect.soft(add.status, `${section}.add`).toBe(200);
        expect.soft(add.html, `${section}.add`).toMatch(/name="jform\[/);
    }
});

test("a template has no single view, only its form and its PDF", async ({ as }) => {
    const admin = await as("admin");
    expect((await admin.get("view=template&id=1")).status).toBe(404);
    expect((await admin.get("view=template&layout=default&id=1")).status).toBe(404);
    expect((await admin.get(`view=template&id=${MISSING}`)).status).toBe(404);
});

test("the other formats of a record, and of a missing one", async ({ as }) => {
    const admin = await as("admin");

    // query, the type of an existing record's answer (null: there is none)
    for (const [query, type] of [
        ["view=document&format=pdf&id=", "application/pdf"],
        ["view=document&format=raw&id=", "text/html"],
        ["view=document&format=xrechnung&id=", "application/xml"],
        ["view=product&format=pdf&id=", "application/pdf"],
        ["view=template&format=pdf&id=", "application/pdf"],
        ["view=subject&format=pdf&id=", null],
        ["view=item&format=pdf&id=", null],
    ]) {
        const missing = await admin.get(`${query}${MISSING}`);
        expect.soft(missing.status, `${query}${MISSING}`).toBe(404);

        const existing = await admin.get(`${query}1`);

        if (type) {
            expect.soft(existing.status, `${query}1`).toBe(200);
            expect.soft(existing.type, `${query}1`).toContain(type);
        } else {
            expect.soft(existing.status, `${query}1`).toBe(404);
        }
    }

    expect((await admin.get("view=document&format=pdf&id=1")).isPdf).toBe(true);
});

test("on the site, a missing record is not found either", async ({ as }) => {
    const carol = await as("carol", "site");

    for (const query of ["view=time&extension=events&id=", "view=document&id=", "view=subject&id="]) {
        expect.soft((await carol.get(`${query}${MISSING}`)).status, query).toBe(404);
    }

    expect((await carol.get("view=subject&id=1")).status).toBe(200);
    expect((await carol.get("view=time&extension=events&id=10")).status).toBe(200);
});
