const mysql = require("mysql2/promise");

const PREFIX = "e2e_";

/** The database of one site. "#__" in a statement is the table prefix, as in Joomla. */
class Database {
    static async connect(site) {
        const db = new Database();
        db.site = site;
        db.connection = await mysql.createConnection({
            host: "db",
            user: "root",
            password: process.env.E2E_DB_PASSWORD,
            database: site,
            charset: "utf8mb4",
            decimalNumbers: true,
            dateStrings: true,
            multipleStatements: true,
        });
        // Many columns have no default; the component fills them in its forms.
        await db.connection.query("SET SESSION sql_mode = ''");

        return db;
    }

    async run(sql, params = []) {
        const [result] = await this.connection.query(sql.replaceAll("#__", PREFIX), params);

        return result;
    }

    /** The rows as arrays of their columns. */
    async rows(sql, params) {
        return (await this.run(sql, params)).map((row) => Object.values(row));
    }

    /** The first column of every row. */
    async column(sql, params) {
        return (await this.rows(sql, params)).map(([value]) => value);
    }

    /** The first column of the first row, or undefined without a row. */
    async value(sql, params) {
        return (await this.column(sql, params))[0];
    }

    /** A column of one record: field("documents", 1, "title"). */
    field(table, id, column) {
        return this.value(`SELECT ${column} FROM #__secretary_${table} WHERE id = ?`, [id]);
    }

    count(table, where = "1") {
        return this.value(`SELECT COUNT(*) FROM #__secretary_${table} WHERE ${where}`);
    }

    /** Adds a record and returns its id. */
    async insert(table, record) {
        return (await this.run(`INSERT INTO #__secretary_${table} SET ?`, [record])).insertId;
    }

    /** Replaces the permission rules of an asset: rules("com_secretary.time", {"core.edit": {11: 0}}). */
    rules(asset, rules) {
        return this.run("UPDATE #__assets SET rules = ? WHERE name = ?", [JSON.stringify(rules), asset]);
    }

    /** Keeps a copy of Secretary's records, the users and all permissions, for restore(). */
    async snapshot() {
        const copy = `${this.site}_copy`;
        await this.run(`DROP DATABASE IF EXISTS ${copy}; CREATE DATABASE ${copy}`);

        for (const table of await this.#tables()) {
            await this.run(
                `CREATE TABLE ${copy}.${table} LIKE ${table}; INSERT INTO ${copy}.${table} SELECT * FROM ${table}`,
            );
        }
    }

    async restore() {
        const copy = `${this.site}_copy`;
        const statements = (await this.#tables()).map(
            (table) => `TRUNCATE ${table}; INSERT INTO ${table} SELECT * FROM ${copy}.${table}`,
        );
        await this.run(statements.join(";"));
    }

    #tables() {
        return this.column(
            "SELECT table_name FROM information_schema.tables WHERE table_schema = ? AND (LEFT(table_name, ?) = ? OR table_name IN (?))",
            [
                this.site,
                `${PREFIX}secretary_`.length,
                `${PREFIX}secretary_`,
                ["assets", "users", "user_usergroup_map"].map((name) => PREFIX + name),
            ],
        );
    }

    close() {
        return this.connection.end();
    }
}

module.exports = { Database };
