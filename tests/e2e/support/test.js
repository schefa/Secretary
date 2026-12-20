const fs = require("node:fs");
const path = require("node:path");
const crypto = require("node:crypto");
const base = require("@playwright/test");
const { Client } = require("./client");
const { Database } = require("./db");

const SITES = ["site", "updated", "deployed"];
const SEED = path.join(__dirname, "../.packages/seed.json");
const uploads = (site) => `/sites/${site}/administrator/components/com_secretary/uploads`;

/** A command of site/fixture.php, run inside one of the sites' containers. */
async function runOn(site, command) {
    const response = await fetch(`http://${site}/fixture.php`, {
        method: "POST",
        body: new URLSearchParams({ command }),
    });

    return response.json();
}

/** PHP's warnings and errors on a site since the last call. */
const read = {};
function phpErrors(site) {
    const file = `/sites/${site}/administrator/logs/php-errors.log`;
    const log = fs.existsSync(file) ? fs.readFileSync(file, "utf8") : "";
    const added = log.slice(read[site] || 0);
    read[site] = log.length;

    return added.split("\n").filter((line) => line.trim() !== "");
}

const test = base.test.extend({
    db: [
        async ({}, use) => {
            const db = await Database.connect("site");
            await use(db);
            await db.close();
        },
        { scope: "worker" },
    ],

    /** Reads a page's form as the browser would send it. */
    parseForm: [
        async ({ browser }, use) => {
            const page = await browser.newPage();
            await use((html) =>
                page.evaluate((source) => {
                    const form = new DOMParser().parseFromString(source, "text/html").getElementById("adminForm");

                    if (!form) {
                        return null;
                    }

                    // "##" stands for the number in the rows that JavaScript copies.
                    const entries = [...new FormData(form)].filter(([name]) => !name.includes("##"));

                    return {
                        action: form.getAttribute("action"),
                        multipart: form.enctype === "multipart/form-data",
                        fields: entries.filter(([, value]) => typeof value === "string"),
                        files: entries.filter(([, value]) => typeof value !== "string").map(([name]) => name),
                    };
                }, html),
            );
            await page.close();
        },
        { scope: "worker" },
    ],

    /** What site/seed.php made: ids of users and groups, the week of its events. */
    seed: [
        async ({}, use) => {
            await use(JSON.parse(fs.readFileSync(SEED, "utf8")));
        },
        { scope: "worker" },
    ],

    /** Off for the tests that install and update Secretary and make their own records. */
    seeded: [true, { option: true }],

    /** The seeded records for every test, and no PHP warning on any site in any of them. */
    cleanSite: [
        async ({ db, seeded }, use) => {
            if (seeded) {
                await db.restore();

                for (const entry of fs.readdirSync(uploads("site"))) {
                    if (entry !== ".htaccess") {
                        fs.rmSync(path.join(uploads("site"), entry), { recursive: true });
                    }
                }
            }

            SITES.forEach(phpErrors);
            await use();
            base.expect(SITES.flatMap(phpErrors), "PHP warnings and errors").toEqual([]);
        },
        { auto: true },
    ],

    /**
     * Logs a user in: as("staff") for the backend, as("carol", "site") for the
     * site's frontend, as(null, "site") for a guest there.
     */
    as: async ({ playwright, parseForm }, use) => {
        const contexts = [];
        await use(async (username, side = "admin", site = "site") => {
            const context = await playwright.request.newContext({ baseURL: `http://${site}/` });
            contexts.push(context);
            const client = new Client(context, side, parseForm);

            if (username) {
                await client.login(username);
            }

            return client;
        });
        await Promise.all(contexts.map((context) => context.dispose()));
    },

    /** The Super User's browser in the backend of a site; an error of the page's scripts fails the test. */
    openAdmin: async ({ as, page, context }, use) => {
        const errors = [];
        page.on("pageerror", (error) => errors.push(`${page.url()}: ${error.message}`));
        // Joomla's guided tours lay a dialog over the page of a new user.
        await context.route("**/plg_system_guidedtours/**", (route) => route.abort());

        await use(async (site = "site") => {
            const admin = await as("admin", "admin", site);
            await context.addCookies((await admin.request.storageState()).cookies);
            page.secretary = (query) =>
                page.goto(`http://${site}/administrator/index.php?option=com_secretary&${query}`, {
                    waitUntil: "load",
                });
            page.messages = async () =>
                (await page.locator("joomla-alert").allTextContents())
                    .map((text) => text.replace(/\s+/g, " ").trim())
                    .join(" | ");

            return page;
        });
        base.expect(errors, "errors of the page's scripts").toEqual([]);
    },

    adminPage: async ({ openAdmin }, use) => {
        await use(await openAdmin());
    },
});

/** An id as the site's forms carry it (Secretary\Security::encryptor()), for those no form is offered for. */
function encryptId(id) {
    const [, secret] = fs.readFileSync("/sites/site/configuration.php", "utf8").match(/public \$secret = '([^']+)'/);
    const hash = (text) => crypto.createHash("sha256").update(text).digest("hex");
    const cipher = crypto.createCipheriv(
        "aes-256-cbc",
        hash(`${secret}pAIo2`).slice(0, 32),
        hash(`${secret}pAl1Io2`).slice(0, 16),
    );

    return Buffer.from(cipher.update(String(id), "utf8", "base64") + cipher.final("base64")).toString("base64");
}

/** The smallest file PHP takes for a PDF. */
const PDF = Buffer.from(
    "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n" +
        "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n",
);
const pdfFile = (name = "attachment.pdf") => ({ name, type: "application/pdf", content: PDF });

module.exports = { test, expect: base.expect, Database, SEED, encryptId, pdfFile, phpErrors, runOn, uploads };
