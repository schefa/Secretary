# Documents

`view=documents&catid=<category id>` - invoicing and accounting. This is the most-used part of the component.

**Categories**: by default, Invoices, Quotes, and Reminders (a business can add more under [Categories](categories.md)). Switch between them with the category dropdown at the top of the list, or view everything at once via *All Documents*.

![Documents list](images/documents-list.png)

**List toolbar**:
| Action | What it does |
|---|---|
| New: *\<Category\>* | Creates a new document in the current category (e.g. "New: Invoice") |
| Batch | Bulk-edit selected documents (e.g. move to another category, change status) via a dialog |
| Update product data | Refreshes selected documents' line items from the current product prices/descriptions |
| Delete | Removes the selected documents |
| Check-In | Releases a document that's stuck "checked out" (e.g. after a crashed edit session). Your own locks always; someone else's only with *Edit* on documents, or with *Edit Own* on documents you created |

**List columns**: Number, per-row quick actions, Date / Category, Contact, Total, Status.

**Per-row quick actions** (icons next to the document number):
- **Show** - opens the document detail view
- **Preview** - renders the document as PDF in an inline popup
- **Email** - opens a dialog to send the document (as PDF) to the contact. The message starts as the text of the category's e-mail template, as plain text with its line breaks; change it, save the changes, then send
- **PDF Preview & Print** - direct PDF download (only shown once a PDF library is selected, see [PDF generation](pdf.md))

**Status**: each document has a toggleable state shown in the Status column (e.g. *Open* for an unpaid invoice); click it to mark as done/paid.

The sidebar panel on the right lets you filter the list by date range, office, currency, and status, and shows a running total (e.g. "Open: 595.00 €") for whatever's currently filtered. A click on a status in the list updates the totals at once. Search filters by document number, title, or contact name.

## Editing a document

![Document edit view](images/document-edit.png)

The edit form is split into tabs:
- **Details** - contact info (name/address/phone/email, either typed directly or picked via the contact search next to the "Contact" heading), date/number/title, the line-item table, and the sidebar (template, email template, office/location, attachment upload, and payment info: status, deadline, paid amount).
- **Extended** - additional custom fields configured under [Data Fields](settings.md).
- **Permissions** - per-document Joomla ACL overrides, same mechanism as [Settings → Permissions](settings.md#permissions).

**Line items**: each row has quantity, unit, product number, title, a free-text description, unit price, tax rate, and the computed sum. *New row* adds a blank line; a line item typed directly here (not picked from an existing product) is automatically saved as a new [Product](products.md) record too, so it's reusable next time. *Edit tax rates* lets you adjust the tax percentages available per row; *Add Item Number* and *New row: Document* are additional row-entry helpers. Below the table: net amount, tax (inclusive/exclusive toggle), total, currency, and a "discount to total" shortcut.

**Above the tabs**, once the document has been saved at least once:
- **Print this Preview** - prints the open tab of the document's page, without the backend around it
- **E-Invoice** - downloads an EN16931/XRechnung 3.0-compliant UBL invoice XML (Germany's e-invoicing standard). This needs no PDF library - it's built directly as XML - but does need the document to have a number, a contact, and at least one line item.
- **PDF Preview & Print** - full PDF download (needs a [PDF library](pdf.md))

← [Back to overview](index.md)
