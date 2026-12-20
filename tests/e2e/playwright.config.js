const { defineConfig } = require("@playwright/test");

// One worker: the tests share one site and put its records back before each
// test. No retries either, as a test that passes the second time hides a bug.
module.exports = defineConfig({
    testDir: "./specs",
    outputDir: "./results/traces",
    workers: 1,
    retries: 0,
    forbidOnly: Boolean(process.env.CI),
    timeout: 60_000,
    expect: { timeout: 10_000 },
    reporter: [["list"], ["html", { outputFolder: "./results/report", open: "never" }]],
    use: {
        baseURL: "http://site/",
        viewport: { width: 1600, height: 1000 },
        trace: "retain-on-failure",
    },
    projects: [
        { name: "install", testMatch: "install.spec.js", use: { seeded: false } },
        // Compares the tables with those of the fresh installation
        { name: "update", testMatch: "update.spec.js", use: { seeded: false }, dependencies: ["install"] },
        {
            name: "component",
            testIgnore: ["install.spec.js", "update.spec.js"],
            dependencies: process.env.E2E_NO_DEPS ? [] : ["install"],
        },
    ],
});
