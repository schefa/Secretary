/** Secretary's backend pages that need no record. */
const PAGES = [
    "view=dashboard",
    "view=documents",
    "view=documents&layout=repetition&tmpl=component",
    "view=documents&layout=modal&tmpl=component",
    "view=subjects",
    "view=subjects&layout=modal&tmpl=component",
    "view=subjects&layout=modaljusers&tmpl=component",
    "view=products",
    "view=times",
    ...["list", "day", "week", "month", "year"].map((section) => `view=times&section=${section}`),
    "view=times&layout=repetition&tmpl=component",
    "view=folders&extension=documents",
    "view=locations&extension=documents",
    "view=locations&layout=modal&tmpl=component&extension=documents",
    "view=templates",
    "view=businesses",
    "view=reports",
    "view=reports&layout=modal&tmpl=component&print=1",
    "view=database",
    "view=language",
    ...["status", "fields", "currencies", "entities", "uploads", "settings", "plugins"].map(
        (name) => `view=items&extension=${name}`,
    ),
    "view=item&layout=edit&extension=settings&id=1",
];

/** The forms for a new record, and the fields without which they refuse to save. */
const NEW_RECORDS = [
    {
        name: "category",
        task: "folder",
        query: "&extension=documents",
        table: "folders",
        field: "title",
        values: { number: "T-{CNT}" },
    },
    {
        name: "contact",
        task: "subject",
        query: "",
        table: "subjects",
        field: "lastname",
        values: { firstname: "Test", gender: 1 },
    },
    { name: "product", task: "product", query: "", table: "products", field: "title", values: {} },
    {
        name: "location",
        task: "location",
        query: "&extension=documents",
        table: "locations",
        field: "title",
        values: {},
    },
    {
        name: "template",
        task: "template",
        query: "&extension=documents",
        table: "templates",
        field: "title",
        values: {},
    },
    {
        name: "event",
        task: "time",
        query: "&extension=events",
        table: "times",
        field: "title",
        values: { startDate: "", endDate: "" },
    },
    { name: "business", task: "business", query: "", table: "businesses", field: "title", values: {} },
];

module.exports = { NEW_RECORDS, PAGES };
