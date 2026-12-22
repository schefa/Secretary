# Documents

`view=documents&catid=<category id>` - invoicing and accounting. This is the most-used part of the component.

**Categories**: by default, Invoices, Quotes, and Reminders (a business can add more under [Categories](categories.md)). Switch between them with the category dropdown at the top of the list, or view everything at once via *All Documents*.

![Documents list](images/documents-list.png)

**List toolbar**:
| Action | What it does |
|---|---|
| New: *\<Category\>* | Creates a new document in the current category (e.g. "New: Invoice") |
| Batch | Bulk-edit selected documents (e.g. move to another category, change status) via a dialog |
| Update product data | Counts the line items of the selected documents into the [Products](products.md) again (see *Product usage* below) |
| Delete | Removes the selected documents |
| Check-In | Releases a document that's stuck "checked out" (e.g. after a crashed edit session). Your own locks always; someone else's only with *Edit* on documents, or with *Edit Own* on documents you created |

**List columns**: Number, per-row quick actions, Date / Category, Contact, Total, Status.

**Per-row quick actions** (icons next to the document number):
- **Show** - opens the document detail view
- **Preview** - renders the document as PDF in an inline popup
- **Email** - opens a dialog to send the document (as PDF) to the contact. The message starts as the text of the category's e-mail template, as plain text with its line breaks; change it, save the changes, then send
- **PDF Preview & Print** - direct PDF download (only shown once a PDF library is selected, see [PDF generation](pdf.md))

**Status**: each document has a toggleable state shown in the Status column (e.g. *Open* for an unpaid invoice); click it to mark as done/paid.

**Exceeded payday**: above the list, the documents of the page whose deadline has passed and that are not fully paid. *paid-up* there sets a document's paid amount to its total; its status stays as it is.

**Totals by status**: at the top of the sidebar on the right, the total of each status (e.g. "Open: 595.00 €") for the documents of the other filters, and their sum. Each status there is also a filter: a click shows only the documents with that status, a click on another status switches to it, and a second click on the chosen status, marked with ×, shows all documents again. A click on a status in the list updates the totals at once.

Below them, the sidebar filters the list by date range (*Start* and *End*, then *apply*), office, currency, and status (the same filter as the totals'). Search filters by document number, title, or contact name.

## A document's page

*Show* in the list opens the document's page: its **Details** (contact, date, number, line items, totals, template, status and payment), the **Email** tab to send it (only with an e-mail address of the contact) and the **Extended** tab with the custom fields. Above the tabs:
- **Print this Preview** - prints the open tab of the document's page, without the backend around it
- **E-Invoice** - downloads an EN16931/XRechnung 3.0-compliant UBL invoice XML (Germany's e-invoicing standard). This needs no PDF library - it's built directly as XML - but does need the document to have a number, a contact, and at least one line item.
- **PDF Preview & Print** - full PDF download (needs a [PDF library](pdf.md))

## Editing a document

![Document edit view](images/document-edit.png)

The edit form is split into tabs:
- **Details** - contact info (name/address/phone/email, either typed directly or picked via the contact search next to the "Contact" heading), date/number/title, the line-item table and the totals.
- **Extended** - the document's settings, one card each: payment information (status, deadline, paid amount, currency), templates (template and e-mail template), office, attachment upload, product usage and repetition. Below them the additional custom fields configured under [Data Fields](settings.md).
- **Permissions** - per-document Joomla ACL overrides, same mechanism as [Settings → Permissions](settings.md#permissions).

**Templates**: a new document starts with the template and the e-mail template that its category names. A template can be the translation of another one (*Translation of* in the template's form), and the templates that come with Secretary are in German and in English. Of the category's template and its translations, a new document takes the one in the language of the user: with the backend in English the English invoice, in German the German one. A template chosen in the document itself stays as it is, and so does the one of a document saved before.

**Line items**: each row has quantity, unit, product number, title, a free-text description, unit price, tax rate, and the computed sum. *New row* adds a blank line; *New row: Document* is an additional row-entry helper. Below the table: net amount, tax (inclusive/exclusive toggle) and total, and under them three switches: *Edit tax rates* shows each row's tax rate to adjust it, *Add Item Number* shows the product number column, and *discount to total* adds a discount row to the totals.

**Product usage**: a document whose *Product usage* field says that it shrinks or grows your stock (the category can preset it, the Invoices category does) counts its lines into the [Products](products.md) of its year when it is saved: as sold or as bought, matched by the line's title. A title no product has yet creates one, so it's reusable next time.

**Above the tabs**, once the document has been saved at least once: **Preview** (the document as it will be printed, in a popup), **Email** (with an e-mail address of the contact), **E-Invoice** (see above) and **PDF** (with a [PDF library](pdf.md) and a template).

← [Back to overview](index.md)
