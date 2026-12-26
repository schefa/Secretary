# Contacts

`view=subjects&catid=<category id>` - customers, employees, and suppliers, sorted into the Customers/Employees/Suppliers categories by default (also managed under [Categories](categories.md)).

![Contacts list](images/contacts-list.png)

**List toolbar**:
| Action | What it does |
|---|---|
| New: Contact | Creates a new contact |
| Import Users as Contacts | Creates contacts from existing Joomla user accounts (name, email, registration date only). Users who already have a contact with their email address or their name are skipped, so it can be run again |
| Create Document | Bulk-creates a document (invoice/quote/etc.) for each selected contact |
| Find position | Looks up the selected contacts' positions on the map anew (only with a map service and the contacts' map switched on, see [Maps](#maps)) |
| Batch / Delete / Check-In | Same as [Documents](documents.md) |

The buttons that act on selected contacts (from Create Document on) show only while at least one contact is selected.

### Maps

Above the list, a map shows a marker for every contact of the page with a known position; a click on a marker shows its name and address. The Locations lists have the same map. It needs a map service, which [Settings](settings.md#details) chooses: none at first, OpenStreetMap, or Google Maps with an API key; there the map is also switched on per list. A contact gets its position when it is saved with an address; the place is required, street, postcode and country make it exact. Contacts saved without a position, or placed wrongly, get one with **Find position**: select them and click it. OpenStreetMap answers one lookup a second, so a long selection takes a while; contacts whose address is not found are named in a message and keep their old position. A page whose contacts have no position shows no map.

An A-Z bar filters the list by last-name initial, within the chosen category; a click on the active letter shows all contacts again. The letter stays while the list is sorted, searched or paged, and searching then looks among its contacts only. The list's columns are user-configurable via *Custom columns* (Category, Street, Postcode, Location, Country, Phone, Email, Number, ID) - pick what's relevant and save; the same picker is what [Settings → Areas](settings.md#areas) configures by default.

The panel beside the list counts the contacts by postcode: all of them that the user may see, whatever the list shows. The 25 most frequent postcodes are listed one by one, the contacts of all further postcodes together as **Other postcodes**. A click on a postcode lists only its contacts, **No postcode** those without one. The chosen entry is marked with ×, and a second click on it shows all contacts again. A postcode that is not among the listed ones (from a link) is shown marked on top.

## Editing a contact

![Contact edit view](images/contact-edit.png)

The **Details** tab holds the contact's category, title, name, and address/contact fields, and the **User**: the Joomla account the contact belongs to, who then sees the documents addressed to it. Only users with *Configure* change it (see [Permissions](settings.md#permissions)). **Connections** links the contact to other contacts: search for them and pick them. **Documents** lists every document addressed to this contact. The address is also where the contact appears on the list's map (see [Maps](#maps)).

← [Back to overview](index.md)
