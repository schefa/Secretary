# Contacts

`view=subjects&catid=<group id>` - customers, employees, and suppliers, grouped into Customer/Employee/Supplier categories by default (also managed under [Categories](categories.md)).

![Contacts list](images/contacts-list.png)

**List toolbar**:
| Action | What it does |
|---|---|
| New: Contact | Creates a new contact |
| Import Users as Contacts | Creates contacts from existing Joomla user accounts (name, email, registration date only - re-running it after users change names can create duplicates) |
| Create Document | Bulk-creates a document (invoice/quote/etc.) for each selected contact |
| Batch / Delete / Check-In | Same as [Documents](documents.md) |

### Maps

Above the list, a map shows a marker for every contact of the page with a known position; a click on a marker shows its name and address. The Locations lists have the same map. It is switched on per list under [Settings](settings.md#details), which also chooses the service: OpenStreetMap by default, or Google Maps with an API key. A contact gets its position when it is saved with an address.

An A-Z bar filters the list by last-name initial. The list's columns are user-configurable via *Custom columns* (Category, Street, Zip, Location, Country, Phone, Email, Number, ID) - pick what's relevant and save; the same picker is what [Settings → Areas](settings.md#areas) configures by default.

## Editing a contact

![Contact edit view](images/contact-edit.png)

The **Details** tab holds the contact's group, title, name, and address/contact fields. **Documents** lists every document tied to this contact; **Projects** does the same for time entries. The address is also where the contact appears on the list's map (see [Maps](#maps)).

← [Back to overview](index.md)
