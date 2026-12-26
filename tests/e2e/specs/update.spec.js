// From the previous release (E2E_FROM) to the packages, in the two ways a site
// gets there: through Joomla's installer, and by a deployment that only
// replaces the files and then runs install/finalise.php.
const fs = require("node:fs");
const path = require("node:path");
const { test, expect, Database, pdfFile, phpErrors, runOn, uploads } = require("../support/test");
const {
    columns,
    fileVersions,
    installPackages,
    newestScript,
    recordedVersions,
    schemaVersion,
    uploadPackage,
} = require("../support/installer");
const { NEW_RECORDS, PAGES } = require("../support/pages");

const customCss = (site) => `/sites/${site}/media/secretary/css/custom.css`;
const FOLDERS = ["media/secretary", "administrator/components/com_secretary", "components/com_secretary"];
const below = (folder) => fs.readdirSync(folder, { recursive: true }).map((file) => path.join(folder, file));
const installed = (site) => FOLDERS.flatMap((folder) => below(`/sites/${site}/${folder}`));
// Files as an earlier release could have left them: the new one has none of them
const obsolete = (site) =>
    [
        "media/secretary/js/retired.js",
        "administrator/components/com_secretary/helpers/retired.php",
        "administrator/components/com_secretary/models/retired.php",
        "components/com_secretary/retired.php",
    ].map((file) => `/sites/${site}/${file}`);
const TABLES = ["businesses", "connections", "documents", "folders", "products", "subjects", "templates", "uploads"];
const counts = async (db) =>
    Object.fromEntries(await Promise.all(TABLES.map(async (table) => [table, await db.count(table)])));

// Where the update feeds are, and where a site installed before they moved
// still looks for them: there is nothing there.
const FEEDS = "https://raw.githubusercontent.com/schefa/Secretary/refs/heads/master/";
const OLD_FEEDS = "https://raw.githubusercontent.com/schefa/updateservers/master/secretary/";

// The update script of 4.7.0 runs only on a site from before it. One of 4.7.0
// or later came with what the script adds, and keeps it.
const BEFORE_4_7_0 = process.env.E2E_FROM.localeCompare("4.7.0", "en", { numeric: true }) < 0;

const WAYS = {
    updated: { name: "through Joomla's installer", update: (page) => installPackages(page, "updated", "new") },
    deployed: {
        name: "by replacing the files and finalising",
        update: async () => {
            for (const command of ["replace-files", "finalise"]) {
                const { code, output } = await runOn("deployed", command);
                expect(code, `${command}: ${output}`).toBe(0);
            }
        },
    },
};

for (const [site, { name, update }] of Object.entries(WAYS)) {
    test.describe(`an update ${name}`, () => {
        test.describe.configure({ mode: "serial" });

        const mapService = site === "updated" ? "google" : "none";
        let db;
        let before;
        let edited;

        test.beforeAll(async () => {
            db = await Database.connect(site);
        });

        test.afterAll(() => db.close());

        test(`a site of release ${process.env.E2E_FROM} with records`, async ({ openAdmin, as }) => {
            test.setTimeout(240_000);
            const page = await openAdmin(site);
            await installPackages(page, site, "old");
            await page.secretary("view=dashboard");
            await Promise.all([page.waitForEvent("load"), page.locator('a[href*="csample"]').click()]);

            const admin = await as("admin", "admin", site);
            await admin.save("task=subject.add", "subject.apply", {
                lastname: "Supplier",
                firstname: "Old",
                gender: 1,
            });
            const supplier = await db.value("SELECT id FROM #__secretary_subjects WHERE lastname = 'Supplier'");
            await admin.save("task=product.add", "product.apply", {
                title: "Old product",
                features: [{ id: supplier, note: "Supplier" }],
            });
            const category = await db.value("SELECT MIN(id) FROM #__secretary_folders WHERE extension = 'documents'");
            await admin.save(`task=document.add&catid=${category}`, "document.apply", {
                title: "Old document",
                subjectid: supplier,
                subject: { 1: "Old Supplier" },
                items: [
                    {
                        title: "Old item",
                        description: "",
                        pno: "",
                        quantity: 1,
                        entity: "",
                        price: 10,
                        taxRate: 19,
                        total: 10,
                    },
                ],
            });
            // A stored file, as the site keeps it. Through the form, older releases
            // stored the file but lost its row under strict SQL.
            const document = await db.value("SELECT MAX(id) FROM #__secretary_documents");
            const upload = await db.insert("uploads", {
                business: 1,
                extension: "documents",
                itemID: document,
                title: `${document}_kept.pdf`,
                folder: "document",
                created: "2026-01-01",
                description: "",
            });
            await db.run("UPDATE #__secretary_documents SET upload = ? WHERE id = ?", [upload, document]);
            fs.mkdirSync(`${uploads(site)}/1/document`, { recursive: true });
            fs.writeFileSync(`${uploads(site)}/1/document/${document}_kept.pdf`, pdfFile().content);
            fs.appendFileSync(customCss(site), "\n/* the site's own */\n");
            // One of the e-mail templates that come with Secretary, changed by the site
            await db.run("UPDATE #__secretary_templates SET text = CONCAT(text, '<br>Edited') WHERE id = 7");
            edited = await db.field("templates", 7, "text");
            await db.run("UPDATE #__update_sites SET location = REPLACE(location, ?, ?)", [FEEDS, OLD_FEEDS]);
            // One of the sites has a Google Maps key. Before 4.7.0 a site may never
            // have chosen a map service, then there is no mapProvider.
            const params = JSON.parse(await db.value("SELECT params FROM #__secretary_settings WHERE id = 1"));
            await db.run("UPDATE #__secretary_settings SET params = ? WHERE id = 1", [
                JSON.stringify({
                    ...params,
                    gMapsAPI: site === "updated" ? "a-key" : "",
                    mapProvider: BEFORE_4_7_0 ? undefined : mapService,
                }),
            ]);

            // The old release's warnings are not what this is about.
            phpErrors(site);
            before = await counts(db);
            expect(before).toMatchObject({ documents: 1, uploads: 1 });
            // How many depends on the release: 4.5.0 adds the document's line as
            // a product of its own ("Old item") to "Old product", 4.4.0 has only
            // the line's.
            expect(before.products).toBeGreaterThan(0);
        });

        if (site === "updated") {
            test("an update that fails deletes nothing", async ({ openAdmin }) => {
                test.setTimeout(240_000);
                // Joomla cannot write the new models
                const models = `/sites/${site}/administrator/components/com_secretary/models`;
                const locked = [models, ...below(models)];
                const modes = locked.map((file) => fs.statSync(file).mode);
                const files = installed(site);
                locked.forEach((file, i) => fs.chmodSync(file, modes[i] & ~0o222));

                try {
                    const page = await openAdmin(site);
                    expect(await uploadPackage(page, site, "new", "com_secretary")).toContain("danger");
                    expect(files.filter((file) => !fs.existsSync(file))).toEqual([]);
                } finally {
                    locked.forEach((file, i) => fs.chmodSync(file, modes[i]));
                }
                // What Joomla and PHP said about the failure is expected
                phpErrors(site);
            });
        }

        test("the update", async ({ openAdmin }) => {
            test.setTimeout(240_000);
            if (site === "updated") {
                for (const file of obsolete(site)) {
                    fs.mkdirSync(path.dirname(file), { recursive: true });
                    fs.chmodSync(path.dirname(file), 0o777);
                    fs.writeFileSync(file, "");
                }
            }
            await update(await openAdmin(site));

            if (site === "updated") {
                expect(obsolete(site).filter((file) => fs.existsSync(file))).toEqual([]);
            }
            expect(await recordedVersions(db)).toEqual(fileVersions(site));
            expect(await schemaVersion(db)).toBe(newestScript(site));
            expect(await runOn(site, "database")).toMatchObject({
                code: 0,
                output: expect.not.stringContaining("com_secretary"),
            });
        });

        test("the tables are those of a fresh installation", async ({ db: fresh }) => {
            expect(await columns(db)).toEqual(await columns(fresh));
        });

        test("records, stored files and the site's own styles are kept", async () => {
            // ... and the English templates are added (see below)
            const added = BEFORE_4_7_0 ? 8 : 0;
            expect(await counts(db)).toEqual({ ...before, templates: before.templates + added });
            expect(fs.readFileSync(customCss(site), "utf8")).toContain("the site's own");

            const [[business, folder, title]] = await db.rows(
                "SELECT business, folder, title FROM #__secretary_uploads",
            );
            expect(fs.existsSync(`${uploads(site)}/${business}/${folder}/${title}`), title).toBe(true);
            expect(fs.existsSync(`${uploads(site)}/.htaccess`)).toBe(true);
        });

        test("the e-mail templates that came with Secretary get their new text, a changed one stays", async () => {
            expect(await db.field("templates", 6, "text")).toContain("im Anhang erhalten Sie Ihre {document-title}");
            expect(edited).toMatch(/<br>Edited$/);
            expect(await db.field("templates", 7, "text")).toBe(edited);
        });

        test("the templates that came with Secretary get their English translation, a changed one does not", async () => {
            const english = await db.rows(
                `SELECT g.id, e.title FROM #__secretary_templates e JOIN #__secretary_templates g ON g.id = e.translation_of
                 WHERE e.language = 'en-GB' AND g.language = 'de-DE' ORDER BY g.id`,
            );
            expect(english).toEqual([
                [1, "COM_SECRETARY_INVOICE"],
                [2, "COM_SECRETARY_QUOTE"],
                [3, "COM_SECRETARY_INVOICE_W_DISCOUNT"],
                [4, "COM_SECRETARY_CORRESPONDENCE"],
                [5, "Contact form"],
                [6, "Your {document-title} dated {created}"],
                // The changed one: a site of 4.7.0 had its translation before the change
                ...(BEFORE_4_7_0 ? [] : [[7, "{document-title} dated {created}"]]),
                [8, "Payment reminder"],
                [9, "Payment reminder with fee"],
            ]);
            expect(await db.count("templates", "language = 'en-GB'")).toBe(english.length);
        });

        test("a site keeps its map service, or without a choice Google Maps with its key, else none", async () => {
            const params = JSON.parse(await db.value("SELECT params FROM #__secretary_settings WHERE id = 1"));
            expect(params.mapProvider).toBe(mapService);
        });

        test("Joomla looks for updates where the manifests say", async () => {
            const feeds = await db.column(
                "SELECT location FROM #__update_sites WHERE location LIKE '%schefa%' ORDER BY location",
            );
            expect(feeds).toEqual([`${FEEDS}mod_secretary_dashboard.xml`, `${FEEDS}secretary.xml`]);
        });

        test("every permission entry has its place", async () => {
            const lost = await db.column(
                `SELECT name FROM #__assets child WHERE name LIKE 'com_secretary.%'
                 AND NOT EXISTS (SELECT 1 FROM #__assets parent WHERE parent.id = child.parent_id
                     AND parent.name LIKE 'com_secretary%' AND parent.lft < child.lft AND parent.rgt > child.rgt)`,
            );
            expect(lost).toEqual([]);
        });

        test("every page opens", async ({ as }) => {
            const admin = await as("admin", "admin", site);

            for (const query of [...PAGES, "view=document&id=1", "view=document&layout=edit&id=1"]) {
                expect.soft((await admin.get(query)).status, query).toBe(200);
            }
        });

        test("every form saves a new record", async ({ as }) => {
            const admin = await as("admin", "admin", site);

            for (const { name: kind, task, query, table, field, values } of NEW_RECORDS) {
                const title = `New ${kind}`;
                const reply = await admin.save(`task=${task}.add${query}`, `${task}.apply`, {
                    ...values,
                    [field]: title,
                });
                expect.soft(await db.count(table, `${field} = '${title}'`), `${kind}: ${reply.messages}`).toBe(1);
            }
        });

        test("finalising again changes nothing", async () => {
            const finalised = [await columns(db), await counts(db)];
            const { code, output } = await runOn(site, "finalise");
            expect(code, output).toBe(0);
            expect(await schemaVersion(db)).toBe(newestScript(site));
            expect([await columns(db), await counts(db)]).toEqual(finalised);
        });
    });
}
