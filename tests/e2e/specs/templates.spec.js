// Templates in more than one language. A template can be the translation of
// another one, and a new record takes, of the template its category names and
// that template's translations, the one in the language of the user. A
// template chosen for the record itself stays.
const fs = require("node:fs");
const http = require("node:http");
const os = require("node:os");
const zlib = require("node:zlib");
const { test, expect, uploads } = require("../support/test");

/** A grey PNG of width x height pixels, in RGB. */
function png(width, height) {
    const table = Array.from({ length: 256 }, (_, n) => {
        let c = n;

        for (let k = 0; k < 8; k++) {
            c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
        }

        return c >>> 0;
    });
    const crc = (bytes) =>
        (bytes.reduce((c, byte) => table[(c ^ byte) & 0xff] ^ (c >>> 8), 0xffffffff) ^ 0xffffffff) >>> 0;
    const chunk = (type, data) => {
        const body = Buffer.concat([Buffer.from(type), data]);
        const frame = Buffer.alloc(8);
        frame.writeUInt32BE(data.length, 0);
        frame.writeUInt32BE(crc(body), 4);

        return Buffer.concat([frame.subarray(0, 4), body, frame.subarray(4)]);
    };
    const header = Buffer.alloc(13);
    header.writeUInt32BE(width, 0);
    header.writeUInt32BE(height, 4);
    header[8] = 8; // bits per channel
    header[9] = 2; // RGB
    const rows = Buffer.concat(Array.from({ length: height }, () => Buffer.from([0, ...Array(width * 3).fill(128)])));

    return Buffer.concat([
        Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
        chunk("IHDR", header),
        chunk("IDAT", zlib.deflateSync(rows)),
        chunk("IEND", Buffer.alloc(0)),
    ]);
}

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

test("a template keeps its formatting, and no script of it runs in the editor or the preview", async ({
    as,
    db,
    adminPage: page,
}) => {
    /** Text as the form posts it when that text is typed in, HTML-encoded so many times. */
    const encoded = (text, times) =>
        times < 1
            ? text
            : encoded(
                  text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;"),
                  times - 1,
              );
    // An unquoted attribute: the label has no space
    const markup = (label) => `<img src=x onerror=window.qa.push("${label}")>`;
    const times = [0, 1, 2];

    const reply = await (
        await as("staff")
    ).save("task=template.add&extension=documents", "template.apply", {
        title: "Marked template",
        text: `<p>Kept <b>bold</b> {nr}</p>${times.map((n) => encoded(markup(`text${n}`), n)).join("")}`,
        css: `p { color: #123456; }${times.map((n) => encoded(`</style>${markup(`css${n}`)}`, n)).join("")}`,
    });
    expect(reply.messages).toContain("Successfully saved");
    const id = await db.value("SELECT id FROM #__secretary_templates WHERE title = 'Marked template'");

    // A style sheet that ends the style element, as the form never stored one
    await db.run("UPDATE #__secretary_templates SET css = CONCAT(css, ?) WHERE id = ?", [
        `</style>${markup("storedcss")}`,
        id,
    ]);
    await db.run("UPDATE #__secretary_documents SET template = ? WHERE id = 2", [id]);
    await page.addInitScript(() => {
        window.qa = [];
    });

    await page.secretary(`task=template.edit&id=${id}`);
    expect(await page.evaluate(() => window.qa)).toEqual([]);
    await expect(page.locator("#secretary-canvas b")).toHaveText("bold");

    await page.secretary("view=document&layout=preview&tmpl=component&id=2");
    expect(await page.evaluate(() => window.qa)).toEqual([]);
    const kept = page.locator("#section-to-print p").first();
    await expect(kept).toHaveText("Kept bold R-2");
    await expect(kept.locator("b")).toHaveText("bold");
    expect(await kept.evaluate((element) => getComputedStyle(element).color)).toBe("rgb(18, 52, 86)");
});

/** Chooses the PDF library, as the settings do. */
const usePdfLibrary = (db, library) =>
    db.run("UPDATE #__secretary_settings SET params = JSON_SET(params, '$.pdf', ?) WHERE id = 1", [library]);

/** An image that names another one: an SVG picture, embedded in the page. */
const svgNaming = (address) => {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="60" height="60"><image xlink:href="${address}" width="30" height="30"/></svg>`;

    return `<img src="data:image/svg+xml;base64,${Buffer.from(svg).toString("base64")}">`;
};

/** HTML as somebody types it to get it past the forms: encoded twice. */
const encodedTwice = (html) =>
    html.replaceAll("<", "&amp;lt;").replaceAll(">", "&amp;gt;").replaceAll('"', "&amp;quot;");

for (const library of ["mpdf", "dompdf"]) {
    test(`a PDF of ${library} loads nothing from elsewhere, and shows the business's logo`, async ({ as, db }) => {
        await usePdfLibrary(db, library);
        // A web server beside the site, which a request of the PDF would reach
        const requests = [];
        const server = http.createServer((request, response) => {
            requests.push(request.url);
            response.writeHead(404).end();
        });
        await new Promise((resolve) => server.listen(0, resolve));
        const host = Object.values(os.networkInterfaces())
            .flat()
            .find((address) => address.family === "IPv4" && !address.internal).address;
        const address = (name) => `//${host}:${server.address().port}/${name}`;
        const betas = "/var/www/html/administrator/components/com_secretary/uploads/2/document/100_scan.png";
        // Every way to name what is elsewhere, on the web server or in Beta's uploads
        const images = (from) =>
            [
                `<img src="http:${address(`${from}.png`)}">`,
                `<img src="${address(`${from}-no-scheme.png`)}">`,
                svgNaming(`http:${address(`${from}-svg.png`)}`),
                `<img src="${betas}">`,
                svgNaming(betas),
            ].join("");

        try {
            // The logo of Alpha, 3 x 2, and a picture of Beta's, 7 x 5
            for (const [business, folder, name, picture] of [
                [1, "business", "logo.png", png(3, 2)],
                [2, "document", "100_scan.png", png(7, 5)],
            ]) {
                fs.mkdirSync(`${uploads("site")}/${business}/${folder}`, { recursive: true });
                fs.writeFileSync(`${uploads("site")}/${business}/${folder}/${name}`, picture);
            }
            const logo = await db.insert("uploads", {
                business: 1,
                title: "logo.png",
                extension: "businesses",
                itemID: 1,
                folder: "business",
                description: "",
            });
            await db.run("UPDATE #__secretary_businesses SET upload = ? WHERE id = 1", [logo]);

            // What the template names, and a line of staff's document, typed in
            // HTML-encoded twice
            await db.run(
                "UPDATE #__secretary_templates SET text = CONCAT(REPLACE(text, '{item_title}', '{item_title} {item_desc}'), ?), css = ? WHERE id = 1",
                [
                    images("template"),
                    `@import url("http:${address("style.css")}"); @import url("${address("no-scheme.css")}");`,
                ],
            );
            const staff = await as("staff");
            const reply = await staff.save("task=document.edit&id=2&catid=2", "document.apply", {
                items: [
                    {
                        title: "Item",
                        description: encodedTwice(images("line")),
                        pno: "",
                        quantity: 1,
                        entity: "",
                        price: 10,
                        taxRate: 19,
                        total: 10,
                    },
                ],
            });
            expect(reply.messages).toContain("Successfully saved");

            const pdf = await staff.get("view=document&format=pdf&id=2");
            expect(pdf.isPdf).toBe(true);
            const widths = [...pdf.html.matchAll(/\/Width (\d+)/g)].map(([, width]) => Number(width));
            expect(widths).toEqual([3]);
            expect(requests).toEqual([]);
        } finally {
            server.close();
        }
    });
}

test("a Dompdf that would show files of the server makes no PDF", async ({ as, db }) => {
    await usePdfLibrary(db, "dompdf");
    const admin = await as("admin");
    const release = "/sites/site/libraries/dompdf-lib/vendor/dompdf/dompdf/VERSION";
    const installed = fs.readFileSync(release, "utf8");

    try {
        // 3.1.5 is the last with CVE-2026-56722; a checkout of the source names no release
        for (const [version, makesPdf] of [
            [installed, true],
            ["3.1.5", false],
            ["$Format:<%h>$", false],
        ]) {
            fs.writeFileSync(release, version);
            const reply = await admin.get("view=document&format=pdf&id=1");
            expect(reply.isPdf, version).toBe(makesPdf);

            if (!makesPdf) {
                expect(reply.html, version).toContain("Dompdf 3.1.6 or newer is needed");
            }
        }
    } finally {
        fs.writeFileSync(release, installed);
    }
});
