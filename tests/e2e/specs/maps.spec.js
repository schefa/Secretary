// The map above the contacts and the locations list, from the map service the
// settings choose: none unless one is chosen, OpenStreetMap or Google Maps.
// The sites have no network: the map draws its markers and popups but no
// tiles, and no address is looked up, so the tests set the coordinates
// themselves.
const { test, expect } = require("../support/test");

/** Changes the stored settings, as saving them would: OpenStreetMap and both maps unless changed. */
async function settings(db, changes) {
    const params = JSON.parse(await db.value("SELECT params FROM #__secretary_settings WHERE id = 1"));
    await db.run("UPDATE #__secretary_settings SET params = ? WHERE id = 1", [
        JSON.stringify({ ...params, mapProvider: "osm", gMapsContacts: "1", gMapsLocations: "1", ...changes }),
    ]);
}

const storedSettings = async (db) =>
    JSON.parse(await db.value("SELECT params FROM #__secretary_settings WHERE id = 1"));

/** Text that runs window.qa.push() if the map lets its markup through. */
const MARKED = "Marked &lt;img src=x onerror=window.qa.push(1)&gt;";

test("a new installation has no map service, the key only for Google Maps", async ({ db, adminPage: page }) => {
    expect(await storedSettings(db)).toMatchObject({ mapProvider: "none" });

    await page.secretary("view=item&id=1&layout=edit&extension=settings");
    const provider = (value) => page.locator(`input[name="jform[mapProvider]"][value="${value}"]`);
    const label = async (value) => page.locator(`label[for="${await provider(value).getAttribute("id")}"]`);

    await expect(provider("none")).toBeChecked();
    await expect(page.locator("#jform_gMapsAPI")).toBeHidden();

    await (await label("google")).click();
    await expect(page.locator("#jform_gMapsAPI")).toBeVisible();
    await page.fill("#jform_gMapsAPI", "a-key");

    const posted = page.waitForResponse((response) => response.request().method() === "POST");
    await page.evaluate(() => Joomla.submitbutton("item.save"));
    await posted;
    await page.waitForLoadState("load");

    expect(await storedSettings(db)).toMatchObject({ mapProvider: "google", gMapsAPI: "a-key" });

    await page.secretary("view=item&id=1&layout=edit&extension=settings");
    await expect(provider("google")).toBeChecked();
    await expect(page.locator("#jform_gMapsAPI")).toBeVisible();
});

test("the contacts list shows its contacts on OpenStreetMap, their names as text", async ({ db, adminPage: page }) => {
    await settings(db, {});
    await db.run(
        "UPDATE #__secretary_subjects SET lastname = ?, street = 'Way 1', lat = 52.5163, lng = 13.3777 WHERE id = 1",
        [MARKED],
    );
    await page.addInitScript(() => {
        window.qa = [];
    });

    await page.secretary("view=subjects&filter_search=Marked");
    const map = page.locator(".secretary-map.leaflet-container");
    await expect(map).toBeVisible();
    await expect(map.locator(".leaflet-marker-icon")).toHaveCount(1);
    await expect(map.locator(".leaflet-control-attribution")).toContainText("OpenStreetMap");
    await expect(page.locator('script[src*="maps.google"]')).toHaveCount(0);

    await map.locator(".leaflet-marker-icon").click();
    const popup = map.locator(".leaflet-popup-content");
    await expect(popup).toContainText("Carol Marked <img src=x onerror=window.qa.push(1)>");
    await expect(popup).toContainText("11111 Caroltown");
    expect(await page.evaluate(() => window.qa)).toEqual([]);
});

test("the locations list shows its locations on OpenStreetMap", async ({ db, adminPage: page }) => {
    await settings(db, {});
    await db.run("UPDATE #__secretary_locations SET lat = 48.1375, lng = 11.5748 WHERE id = 1");

    await page.secretary("view=locations&extension=documents");
    const map = page.locator(".secretary-map.leaflet-container");
    await expect(map.locator(".leaflet-marker-icon")).toHaveCount(1);
    await map.locator(".leaflet-marker-icon").click();
    await expect(map.locator(".leaflet-popup-content")).toContainText("Way 1");
});

test("Google Maps draws the map with the key of the settings, and without one asks for it", async ({
    db,
    adminPage: page,
}) => {
    await db.run("UPDATE #__secretary_subjects SET lat = 52.5163, lng = 13.3777 WHERE id = 1");

    await settings(db, { mapProvider: "google", gMapsAPI: "" });
    await page.secretary("view=subjects");
    await expect(page.locator(".secretary-message-warning", { hasText: "Google Maps API key" })).toBeVisible();
    await expect(page.locator(".secretary-map")).toHaveCount(0);

    await settings(db, { mapProvider: "google", gMapsAPI: 'a&key"' });
    await page.secretary("view=subjects");
    await expect(page.locator("#map")).toHaveCount(1);
    await expect(page.locator(".secretary-map")).toHaveCount(0);
    const src = await page.locator('script[src*="maps.google.com/maps/api/js"]').getAttribute("src");
    expect(src).toContain("key=a%26key%22&");
    expect(src).toContain("callback=initMap");
});

test("a list draws no map while none of its records has a position", async ({ db, adminPage: page }) => {
    await settings(db, {});
    await db.run("UPDATE #__secretary_subjects SET lat = 0, lng = 0");
    await page.secretary("view=subjects");
    await expect(page.locator("#documentsList")).toBeVisible();
    await expect(page.locator(".secretary-map")).toHaveCount(0);
});

test("Find position looks up the selected contacts anew and names those it cannot place", async ({
    db,
    adminPage: page,
}) => {
    // No network: no address is found, and the stored position stays
    await settings(db, {});
    await db.run("UPDATE #__secretary_subjects SET lat = 52.5163, lng = 13.3777 WHERE id = 1");
    await page.secretary("view=subjects&filter_search=Carol");
    const position = () => db.rows("SELECT lat, lng FROM #__secretary_subjects WHERE id = 1");
    const stored = await position();

    const locate = page.locator(".secretary-toolbar button", { hasText: "Find position" });
    await expect(locate).toBeHidden();
    await page.locator('input[name="cid[]"]').first().click({ force: true });
    await expect(locate).toBeVisible();
    await Promise.all([page.waitForNavigation(), locate.click()]);

    await expect(page.locator("joomla-alert", { hasText: "No position found for: Carol Customer" })).toBeVisible();
    await expect(page.locator("joomla-alert", { hasText: "No contact placed on the map" })).toBeVisible();
    expect(await position()).toEqual(stored);
    expect(stored[0][0]).toBeCloseTo(52.5163, 3);
});

test("Find position shows only with the contacts' map", async ({ db, adminPage: page }) => {
    await settings(db, { gMapsContacts: "0" });
    await page.secretary("view=subjects");
    await page.locator('input[name="cid[]"]').first().click({ force: true });
    await expect(page.locator(".secretary-toolbar button", { hasText: "Delete" })).toBeVisible();
    await expect(page.locator(".secretary-toolbar button", { hasText: "Find position" })).toHaveCount(0);
});

test("without a map service no list shows a map and no position is looked up", async ({ db, adminPage: page, as }) => {
    await settings(db, { mapProvider: "none" });
    await db.run("UPDATE #__secretary_subjects SET lat = 52.5163, lng = 13.3777 WHERE id = 1");
    await db.run("UPDATE #__secretary_locations SET lat = 48.1375, lng = 11.5748 WHERE id = 1");

    for (const list of ["view=subjects", "view=locations&extension=documents"]) {
        await page.secretary(list);
        await expect(page.locator("#documentsList"), list).toBeVisible();
        await expect(page.locator(".secretary-map, #map"), list).toHaveCount(0);
        await expect(page.locator('script[src*="leaflet"], script[src*="maps.google"]'), list).toHaveCount(0);
    }

    await page.secretary("view=subjects");
    await page.locator('input[name="cid[]"]').first().click({ force: true });
    await expect(page.locator(".secretary-toolbar button", { hasText: "Delete" })).toBeVisible();
    await expect(page.locator(".secretary-toolbar button", { hasText: "Find position" })).toHaveCount(0);

    // Not by the action either, which the list no longer offers
    const admin = await as("admin");
    const reply = await admin.post("view=subjects", "subjects.locate", { "cid[]": 1 });
    expect(reply.messages).toContain("No map service is chosen");
    expect((await db.rows("SELECT lat, lng FROM #__secretary_subjects WHERE id = 1"))[0][0]).toBeCloseTo(52.5163, 3);
});

test("without a map service a record keeps its position while its address stays", async ({ db, as }) => {
    await settings(db, { mapProvider: "none" });
    await db.run("UPDATE #__secretary_subjects SET lat = 52.5163, lng = 13.3777 WHERE id = 1");
    await db.run("UPDATE #__secretary_locations SET lat = 48.1375, lng = 11.5748 WHERE id = 1");
    const position = async (table) => (await db.rows(`SELECT lat, lng FROM #__secretary_${table} WHERE id = 1`))[0];
    const admin = await as("admin");

    await admin.save("task=subject.edit&id=1", "subject.apply", { firstname: "Caroline" });
    await admin.save("task=location.edit&id=1&extension=documents", "location.apply", { title: "Alpha head office" });
    expect(await db.field("subjects", 1, "firstname")).toBe("Caroline");
    expect((await position("subjects"))[0]).toBeCloseTo(52.5163, 3);
    expect((await position("locations"))[0]).toBeCloseTo(48.1375, 3);

    // A position of the old address would put it in the wrong place
    await admin.save("task=subject.edit&id=1", "subject.apply", { street: "New street 2" });
    await admin.save("task=location.edit&id=1&extension=documents", "location.apply", { location: "Newtown" });
    expect(await position("subjects")).toEqual([0, 0]);
    expect(await position("locations")).toEqual([0, 0]);
});
