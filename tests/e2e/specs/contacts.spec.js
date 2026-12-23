// The contacts list: its names, the postcode summary beside it, the A-Z bar,
// the column picker and the import of the site's users.
const { test, expect } = require("../support/test");

const names = (page) => page.locator("#documentsList tbody tr td:nth-child(4)").allInnerTexts();

test("the contacts list writes the last name, then the first name", async ({ adminPage: page }) => {
    await page.secretary("view=subjects&filter_search=Carol");
    expect((await names(page)).map((name) => name.trim())).toEqual(["Customer, Carol"]);
});

test("the postcode summary shows its counts and lists the contacts without a postcode", async ({
    db,
    adminPage: page,
}) => {
    // An empty postcode and one never set are both without one
    await db.run("UPDATE #__secretary_subjects SET zip = NULL WHERE id = 4");
    const without = ["Attendee, Full", "Editor, Edith"];
    const listed = async () => (await names(page)).map((name) => name.trim()).sort();

    await page.secretary("view=subjects");
    const summary = page.locator(".secretary-list-group");
    await expect(summary).not.toContainText("diverse");

    // The counts were white on nothing
    const entry = summary.locator("li", { hasText: "No postcode" });
    await expect(entry.locator(".secretary-badge")).toHaveText("2");
    expect(
        await entry.locator(".secretary-badge").evaluate((badge) => getComputedStyle(badge).backgroundColor),
    ).not.toBe("rgba(0, 0, 0, 0)");

    await Promise.all([page.waitForNavigation(), entry.locator("a").click()]);
    expect(await listed()).toEqual(without);
    await expect(summary.locator("[aria-current]")).toHaveText("No postcode");

    // Sorting the list sends its form: the filter stays
    await Promise.all([page.waitForNavigation(), page.locator("#documentsList thead a", { hasText: "Name" }).click()]);
    expect(await listed()).toEqual(without);
    await expect(summary.locator("[aria-current]")).toHaveText("No postcode");
});

test("the chosen postcode is marked, and a click on it again shows every contact", async ({ adminPage: page }) => {
    await page.secretary("view=subjects");
    const summary = page.locator(".secretary-list-group");
    const all = await names(page);
    await expect(summary.locator("[aria-current]")).toHaveCount(0);

    // It was listed like every other one, the list alone showed the filter
    await Promise.all([page.waitForNavigation(), summary.locator("a", { hasText: "11111" }).click()]);
    expect((await names(page)).map((name) => name.trim())).toEqual(["Customer, Carol"]);
    await expect(summary.locator("[aria-current]")).toHaveText("11111");
    await expect(summary.locator("li.active")).toHaveCount(1);

    await Promise.all([page.waitForNavigation(), summary.locator("[aria-current]").click()]);
    expect(await names(page)).toEqual(all);
    await expect(summary.locator("[aria-current]")).toHaveCount(0);

    // A postcode the summary does not list is shown on top of it
    await page.secretary("view=subjects&zip=12345");
    await expect(page.locator("#documentsList tbody tr")).toHaveCount(0);
    await expect(summary.locator("li").first().locator("[aria-current]")).toHaveText("12345");
});

test("the postcode summary counts every contact the user may see, whatever the list shows", async ({
    as,
    db,
    adminPage: page,
}) => {
    // 50001 three times, 50002 to 50027 once: 31 postcodes with the seeded ones
    for (const zip of ["50001", "50001", ...Array.from({ length: 27 }, (_, i) => String(50001 + i))]) {
        await db.insert("subjects", {
            business: 1,
            state: 13,
            gender: 0,
            firstname: "Many",
            lastname: `Postcode ${zip}`,
            street: "",
            zip,
            location: `Town ${zip}`,
            created_by: 0,
            created: "2026-01-01",
            fields: "[]",
        });
    }
    const summary = async () =>
        (await page.locator(".secretary-list-group li").allInnerTexts()).map((entry) =>
            entry.replace(/\s+/g, " ").trim(),
        );

    await page.secretary("view=subjects");
    const all = await summary();
    // The most frequent first, then by postcode: the 25th is 50022
    expect(all.slice(0, 4)).toEqual([
        "50001 Town 50001 3",
        "11111 Caroltown 1",
        "22222 Staffville 1",
        "44444 Editfield 1",
    ]);
    expect(all[24]).toBe("50022 Town 50022 1");
    // 50023 to 50027 and 99999; Beta's contact is not counted
    expect(all.slice(25)).toEqual(["Other postcodes 6", "No postcode 1"]);

    // The list shows one contact, the summary still all of them
    await page.secretary("view=subjects&filter_search=Carol");
    await expect(page.locator("#documentsList tbody tr")).toHaveCount(1);
    expect(await summary()).toEqual(all);

    // Staff may see only the contact they made
    const staff = await (await as("staff")).get("view=subjects");
    expect(staff.shown("Staffville", "50001", "Caroltown", "Other postcodes")).toEqual(["Staffville"]);
});

test("the A-Z bar stays within the list, on as many rows as it needs", async ({ adminPage: page }) => {
    // In one row it reached past the window up to this width
    await page.setViewportSize({ width: 1100, height: 900 });
    await page.secretary("view=subjects");
    const { letters, list } = await page.evaluate(() => ({
        letters: Math.max(...[...document.querySelectorAll("a.letter")].map((a) => a.getBoundingClientRect().right)),
        list: document.querySelector(".secretary-main-area").getBoundingClientRect().right,
    }));
    expect(letters).toBeLessThanOrEqual(list);
});

test("the column picker opens by keyboard", async ({ adminPage: page }) => {
    for (const [list, picker] of [
        ["view=subjects", "#subjects-columns"],
        ["view=products", "#products-columns"],
    ]) {
        await page.secretary(list);
        const toggle = page.locator(".custom-columns-btn");
        await expect(toggle, list).toHaveAttribute("aria-expanded", "false");
        await toggle.focus();
        await page.keyboard.press("Enter");
        await expect(page.locator(picker), list).toBeVisible();
        await expect(toggle, list).toHaveAttribute("aria-expanded", "true");
    }
});

test("the users are imported as contacts once, not again by name or email", async ({ as, db }) => {
    const admin = await as("admin");
    const before = await db.count("subjects");

    const first = await admin.post("view=subjects", "subjects.importUsers");
    // carol, staff and editor have a contact with their email
    expect(first.messages).toContain("Regina");
    expect(first.messages).not.toContain("Carol");
    expect(await db.count("subjects", "email = 'carol@example.invalid'")).toBe(1);
    expect(await db.value("SELECT lastname FROM #__secretary_subjects WHERE email = 'regina@example.invalid'")).toBe(
        "Regina",
    );
    const imported = await db.count("subjects");
    expect(imported).toBeGreaterThan(before);

    const second = await admin.post("view=subjects", "subjects.importUsers");
    expect(second.messages).toContain("Every user already has a contact: nobody was imported.");
    expect(await db.count("subjects")).toBe(imported);
});

test("the permissions of the settings name no missing language key", async ({ as }) => {
    const reply = await (await as("admin")).get("view=item&id=1&layout=edit&extension=settings");
    expect(reply.html).toContain("Access Administration Interface");
    expect(reply.html).not.toContain("JACTION_");
});

test("a column keeps its alignment whatever the first contact holds", async ({ adminPage: page }) => {
    await page.secretary("view=subjects");
    await page.locator(".custom-columns-btn").click();
    await page.locator("#chk_Id").check();
    await Promise.all([
        page.waitForNavigation(),
        page.locator("#subjects-columns button", { hasText: "Save" }).click(),
    ]);

    // First a contact without a postcode, then one with: it moved the column to the right
    for (const direction of ["asc", "desc"]) {
        await Promise.all([
            page.waitForNavigation(),
            page.evaluate((dir) => Joomla.tableOrdering("a.zip", dir, ""), direction),
        ]);
        const align = await page.evaluate(() => {
            const heads = [...document.querySelectorAll("#documentsList thead tr:last-child th")];
            const column = (label) => {
                const index = heads.findIndex((th) => th.innerText.trim() === label);
                const cells = [
                    heads[index],
                    ...[...document.querySelectorAll("#documentsList tbody tr")].map((tr) => tr.children[index]),
                ];

                return [
                    ...new Set(cells.map((cell) => (getComputedStyle(cell).textAlign === "right" ? "right" : "left"))),
                ];
            };

            return { postcode: column("Postcode"), id: column("ID") };
        });
        expect(align, direction).toEqual({ postcode: ["left"], id: ["right"] });
    }
});

test("a letter filters the list until it is clicked again, and keeps the group, the sorting and the search", async ({
    db,
    adminPage: page,
}) => {
    const letter = (initial) => page.locator("a.letter", { hasText: new RegExp(`^${initial}$`) });
    const go = (action) => Promise.all([page.waitForNavigation(), action()]);
    const search = (text) =>
        page.fill("#filter_search", text).then(() => go(() => page.press("#filter_search", "Enter")));
    const listed = async () => (await names(page)).map((name) => name.trim()).sort();

    await page.secretary("view=subjects");
    await go(() => letter("E").click());
    expect(await listed()).toEqual(["Editor, Edith"]);
    await expect(page.locator("a.letter.active")).toHaveText("E");
    await go(() => letter("E").click());
    await expect(page.locator("a.letter.active")).toHaveCount(0);
    expect(await listed()).toHaveLength(5);

    // Sorting and searching send the list's form: the letter stays
    await go(() => letter("C").click());
    await go(() => page.locator("#documentsList thead a", { hasText: "Name" }).click());
    expect(await listed()).toEqual(["Contact, Secret", "Customer, Carol"]);
    // "S" finds Stan Staff and Secret Contact, the letter only the first
    await go(() => letter("S").click());
    await search("S");
    expect(await listed()).toEqual(["Staff, Stan"]);
    await search("");

    // A group with Carol Customer but not Secret Contact
    await db.run("UPDATE #__secretary_subjects SET catid = 50 WHERE id = 1");
    await page.secretary("view=subjects&catid=50");
    await go(() => letter("C").click());
    expect(await listed()).toEqual(["Customer, Carol"]);
});
