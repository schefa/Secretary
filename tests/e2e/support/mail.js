const { expect } = require("@playwright/test");

const API = "http://mail:8025/api/v1";

/** The e-mails the sites sent, as the mail server got them. */
const mail = {
    clear: () => fetch(`${API}/messages`, { method: "DELETE" }),

    count: async () => (await (await fetch(`${API}/messages`)).json()).total,

    /** The only e-mail since clear(), with its attachments' contents. */
    async only() {
        await expect.poll(() => mail.count(), { message: "one e-mail" }).toBe(1);
        const message = await (await fetch(`${API}/message/latest`)).json();

        for (const attachment of message.Attachments) {
            const part = await fetch(`${API}/message/${message.ID}/part/${attachment.PartID}`);
            attachment.content = Buffer.from(await part.arrayBuffer());
        }

        return message;
    },
};

module.exports = { mail };
