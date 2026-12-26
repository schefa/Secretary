const fs = require("node:fs");
const { expect } = require("@playwright/test");

const PACKAGES = ["com_secretary", "mod_secretary_dashboard"];

/**
 * Uploads a package of a release ("old" or "new") in System > Install > Extensions, as a site owner does.
 * Returns the kinds of the messages Joomla answers with.
 */
async function uploadPackage(page, site, release, name) {
    await page.goto(`http://${site}/administrator/index.php?option=com_installer&view=install`);
    await Promise.all([
        page.waitForEvent("load", { timeout: 120_000 }),
        page.setInputFiles("#install_package", `/packages/${release}/${name}.zip`),
    ]);
    return page.locator("joomla-alert").evaluateAll((alerts) => alerts.map((alert) => alert.getAttribute("type")));
}

/** Installs both packages of a release. */
async function installPackages(page, site, release) {
    for (const name of PACKAGES) {
        const kinds = await uploadPackage(page, site, release, name);
        expect(kinds, `${name}: ${await page.messages()}`).toContain("success");
        expect(kinds, `${name}: ${await page.messages()}`).not.toContain("danger");
        expect(kinds, `${name}: ${await page.messages()}`).not.toContain("warning");
    }
}

/** The versions in the manifests of the files in place, by the extension's name. */
function fileVersions(site) {
    const admin = `/sites/${site}/administrator`;
    const version = (file) => fs.readFileSync(file, "utf8").match(/<version>([^<]+)</)[1];

    return {
        com_secretary: version(`${admin}/components/com_secretary/secretary.xml`),
        mod_secretary_dashboard: version(`${admin}/modules/mod_secretary_dashboard/mod_secretary_dashboard.xml`),
    };
}

/** The versions the database records. */
async function recordedVersions(db) {
    return Object.fromEntries(
        await db.rows(
            "SELECT element, manifest_cache->>'$.version' FROM #__extensions WHERE element IN (?) ORDER BY element",
            [PACKAGES],
        ),
    );
}

const schemaVersion = (db) =>
    db.value(
        "SELECT version_id FROM #__schemas JOIN #__extensions USING (extension_id) WHERE element = 'com_secretary'",
    );

/** The release of the newest update script among the files in place. */
function newestScript(site) {
    const folder = `/sites/${site}/administrator/components/com_secretary/application/install/sql/updates/mysql`;

    return fs
        .readdirSync(folder)
        .filter((file) => file.endsWith(".sql"))
        .map((file) => file.slice(0, -4))
        .sort((a, b) => a.localeCompare(b, "en", { numeric: true }))
        .pop();
}

/** Every column of Secretary's tables, to compare an updated site with a fresh one. */
const columns = (db) =>
    db.column(
        `SELECT CONCAT_WS(' ', table_name, column_name, column_type, is_nullable, IFNULL(QUOTE(column_default), '-'), extra)
         FROM information_schema.columns WHERE table_schema = ? AND table_name LIKE '%secretary%' ORDER BY 1`,
        [db.site],
    );

module.exports = {
    columns,
    fileVersions,
    installPackages,
    newestScript,
    recordedVersions,
    schemaVersion,
    uploadPackage,
};
