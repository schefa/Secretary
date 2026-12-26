# Settings

`view=item&extension=settings&layout=edit` - component-wide configuration, organized into three tabs.

## Details

![Settings - Details](images/settings-details.png)

| Field | What it does |
|---|---|
| Template | The admin color theme (dark/light) |
| PDF Library | Which PDF engine renders Preview/Email/PDF export - see [PDF generation](pdf.md) for installing one |
| Quantity Unit | Whether product/time quantity units are picked from a list (*Quick Selection*) or typed as a free-form code (*Manual Input*) |
| Number format | Decimal/thousands-separator style, and the currency symbol's position |
| Notification for users with limited rights | Whether restricted users get notified about activity in their area |
| Caching | Caches frequently-used routines (e.g. navigation) to save load time |
| Maps (Map service / Google Maps API Key / Contacts / Locations) | Whether the Contacts and Locations lists show their addresses on a map (see [Contacts](contacts.md#maps)), and from which service: *None* (the default: no list shows a map, and no address leaves the website), *OpenStreetMap* (needs no key) or *Google Maps* (needs a Google Maps Javascript API key, the field appears once Google Maps is chosen). With a service, saving a contact or location sends its address to that service, which returns its position on the map, also while the lists' maps are switched off; the settings say so when OpenStreetMap is chosen. Records saved without a position get one the next time they are saved. Without a service, a record keeps the position it has until its address changes |
| Activity (creation/editing/deletion) | Which event types get logged to the [Overview](dashboard.md)'s Activity feed |
| Uploads (Allowed endings / Allowed file size) | File-type and size limits for document attachments |

## Areas

![Settings - Areas](images/settings-areas.png)

Configures the *Custom columns* pickers on the [Products](products.md) and [Contacts](contacts.md) list views (which columns are available to show/hide there), plus **Documents** settings: whether an individual document can be shared as a read-only link on the site frontend ("Documents preview in Frontend"), and whether the Documents list shows a date filter.

## Permissions

![Settings - Permissions](images/settings-permissions.png)

Joomla's standard Access Control List editor, scoped per section (Component, Businesses, Documents, Categories, Products, Reports, Locations, Contacts, Time Management, Templates) - each with its own Public/Guest/Manager/.../Super Users tabs. Same mechanism used for per-document permissions under [Documents → Permissions](documents.md#editing-a-document). A section's own setting overrides what it inherits from Component.

*Show* opens a section; on its own it reaches only the user's own records. Seeing other people's records takes *Show Others* or *Edit* on the section, or *Show Others* on the single record. "Own" means created by the user, and for documents also addressed to the user's contact. The same rule applies to the autocomplete searches in the forms. A user who should pick from all contacts or products when writing a document therefore needs *Show Others* on Contacts or Products.

Templates belong to no user and serve every business: *Show* on Templates lists all of them and opens each one's PDF preview, whatever it contains. Where customers get *Show* on the component, as a customer portal gives it, deny *Show* on Templates.

A record that names another one by its number takes only one the user may see: a document its contact and the contact's connection, an event or project its document, a contact its connections, an event, project or task its team, a product its suppliers, and a new document the products it is made from. The one a record names already stays when someone else saves it, and its details (a document's contact, the document of a project) are shown only to those who may see it. The names of the contacts a record is connected with belong to the record: whoever may see a project sees the names of its team, also of contacts they may not open.

A contact's **User** links it with a Joomla account: that user counts the contact as their own and sees the documents addressed to it, on the site too. Only users with *Configure* on the Component set or change it; for everyone else the form shows the user, and saving keeps it.

## Elsewhere in the sidebar

Also under *Setup*, with Templates, Files, Database and this Configuration (each of the following backed by the generic `view=items&extension=<name>` list, same list/toolbar pattern as [Documents](documents.md)). Like this Configuration, these lists are for users with *Configure* on the Component; *Delete* alone removes nothing there:
- **Data Fields** (`extension=fields`) - custom fields available on records, surfaced as the *Extended* tab when editing a Document. A field of the type *SQL* lists what its query finds, and runs that query for Super Users; it and the type *search* are set up and changed by Super Users only
- **Status** (`extension=status`) - the set of statuses a document/contact can be in
- **Units** (`extension=entities`) - quantity units for products/time (e.g. hours, pieces, kg)
- **Currencies** (`extension=currencies`)
- **Translations** (`view=language`)
- **Files** (`extension=uploads`)
- **Database** (`view=database`) - maintenance tools for the component's own tables

← [Back to overview](index.md)
