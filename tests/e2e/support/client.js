const { expect } = require("@playwright/test");

/** A page as a user got it. */
class Reply {
    constructor(response, body) {
        this.status = response.status();
        this.url = response.url();
        this.type = response.headers()["content-type"] || "";
        this.body = body;
        this.html = body.toString("utf8");
    }

    get isPdf() {
        return this.body.subarray(0, 5).toString() === "%PDF-";
    }

    /** What Joomla tells the user: its messages, or the text of its error page. */
    get messages() {
        const found = [];

        for (const [, json] of this.html.matchAll(
            /<script type="application\/json" class="joomla-script-options[^"]*">(.*?)<\/script>/gs,
        )) {
            for (const list of JSON.parse(json)["joomla.messages"] || []) {
                found.push(...Object.values(list).flat());
            }
        }

        const error = this.html.match(/<blockquote>(.*?)<\/blockquote>/s);

        return [...found, ...(error ? [error[1]] : [])]
            .map((text) =>
                text
                    .replace(/<[^>]+>/g, " ")
                    .replace(/\s+/g, " ")
                    .trim(),
            )
            .join(" | ");
    }

    /** Those of the texts that the page shows. */
    shown(...texts) {
        return texts.filter((text) => this.html.includes(text));
    }

    /** The value of the option that a select of the page has chosen, undefined without one. */
    selected(name) {
        const select = this.html.match(
            new RegExp(`<select[^>]*name="${name.replace(/[[\]]/g, "\\$&")}"[^>]*>(.*?)</select>`, "s"),
        );

        return select?.[1].match(/<option[^>]*value="([^"]*)"[^>]*selected/)?.[1];
    }
}

/** Nested values as form fields: {a: [{b: 1}]} below "jform" is jform[a][0][b]=1. */
function fields(name, value) {
    if (value === null || typeof value !== "object") {
        return [[name, String(value)]];
    }

    return Object.entries(value).flatMap(([key, child]) => fields(`${name}[${key}]`, child));
}

/**
 * One user in one part of the site ("admin" or "site"), sending requests as
 * their browser would, including those no button of theirs sends.
 */
class Client {
    constructor(request, side, parse) {
        this.request = request;
        this.path = side === "admin" ? "/administrator/index.php" : "/index.php";
        this.parse = parse;
    }

    async login(username) {
        const admin = this.path.startsWith("/administrator");
        const start = admin ? this.path : `${this.path}?option=com_users&view=login`;
        const form = admin
            ? { username, passwd: process.env.E2E_PASSWORD, option: "com_login", task: "login" }
            : { username, password: process.env.E2E_PASSWORD, option: "com_users", task: "user.login" };
        await this.request.post(this.path, { form: { ...form, [await this.#findToken(start)]: "1" } });
        const page = await this.request.get(start);
        expect(await page.text(), `${username} is logged in`).not.toMatch(/name="(passwd|password)"/);
        // Joomla starts a new session at login.
        this.session = null;
    }

    /** The form token. It stays the same for a session. */
    async token() {
        if (!this.session) {
            const admin = this.path.startsWith("/administrator");
            this.session = await this.#findToken(admin ? this.path : `${this.path}?option=com_users&view=login`);
        }

        return this.session;
    }

    async #findToken(url) {
        const html = await (await this.request.get(url)).text();
        const token = html.match(/name="([0-9a-f]{32})" value="1"|"csrf\.token":"([0-9a-f]{32})"/);
        expect(token, `a form token on ${url}`).not.toBeNull();

        return token[1] || token[2];
    }

    /** Secretary's pages by their query: "view=document&id=1"; or any path of the site. */
    #url(query) {
        return query.startsWith("/") ? query : `${this.path}?option=com_secretary&${query}`;
    }

    async get(query) {
        return this.#reply(await this.request.get(this.#url(query)));
    }

    /** Posts a list's or a button's task with the form token. */
    async post(query, task, data = {}) {
        return this.send(query, [...pairs(data), ["task", task], [await this.token(), "1"]]);
    }

    /** Posts without the form token, as a page of another site could make the browser do. */
    async forge(query, task, data = {}) {
        return this.send(query, [...pairs(data), ["task", task]]);
    }

    /** Follows a link that carries the form token. */
    async link(query) {
        return this.get(`${query}&${await this.token()}=1`);
    }

    /** Posts exactly these fields. */
    async send(query, data) {
        return this.#reply(
            await this.request.post(this.#url(query), {
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                data: new URLSearchParams(pairs(data)).toString(),
            }),
        );
    }

    /**
     * Opens a form and sends it with some values of jform changed. `to` posts
     * it somewhere else than the form says, `file` fills its upload field, and
     * `extra` adds fields outside of jform.
     */
    async save(query, task, changes = {}, { to, file, extra = {} } = {}) {
        const page = await this.get(query);
        const form = await this.parse(page.html);
        expect(
            form?.fields.some(([name]) => name.startsWith("jform[")),
            `an edit form on ${query} (${page.messages})`,
        ).toBe(true);

        const changed = Object.entries(changes).flatMap(([key, value]) => fields(`jform[${key}]`, value));
        const replaced = new Set([...changed.map(([name]) => name), ...Object.keys(extra), "task"]);
        const data = [
            ...form.fields.filter(([name]) => !replaced.has(name)),
            ...changed,
            ...Object.entries(extra),
            ["task", task],
        ];
        const target = to ? this.#url(to) : form.action;

        if (!form.multipart) {
            return this.send(target, data);
        }

        // A browser sends a file field that was left empty, too.
        const body = new FormData();
        data.forEach(([name, value]) => body.append(name, value));

        for (const name of form.files) {
            const {
                name: fileName,
                type,
                content,
            } = file && name === "jform[upload]" ? file : { name: "", type: "application/octet-stream", content: "" };
            body.append(name, new File([content], fileName, { type }));
        }

        return this.#reply(await this.request.post(target, { multipart: body }));
    }

    async #reply(response) {
        return new Reply(response, await response.body());
    }
}

/** {"cid[]": [1, 2]} or [["cid[]", 1], ["cid[]", 2]] as pairs. */
function pairs(data) {
    return Array.isArray(data)
        ? data.map(([name, value]) => [name, String(value)])
        : Object.entries(data).flatMap(([name, value]) => [value].flat().map((item) => [name, String(item)]));
}

module.exports = { Client };
