# Products

`view=products&catid=<category id>` - inventory/catalog items, split into **buy** and **sell** categories (purchasing vs. sales items, also managed under [Categories](categories.md)).

![Products list](images/products-list.png)

Toolbar: *New: Product*, *Batch*, and *Buy* / *Sell* - both create a new document pre-filled with the selected products as line items, tagged for that direction (purchasing vs. sales usage). Batch, Buy and Sell show only while at least one product is selected. *Create Document* on the right opens a new, empty document of the chosen category.

Products are kept per year: the year selector next to the search shows a year's products with what its documents sold and bought.

The *Warehouses* link (next to *Categories*) tracks stock across locations. An A-Z bar filters the list by the first letter of the title, within the chosen category, as in [Contacts](contacts.md). Like Contacts, the list's columns are configurable via *Custom columns* - separate Input columns (Cost Price, Total bought quantity, ...) and Output columns (Sales Price, Total sold quantity, ...).

**Value of Goods**, the last two columns, is the stock (bought less sold) and its value at the sales price; a product without a sales price says so instead of a value. Every amount and quantity of the list follows the number format of [Settings](settings.md), and every column sorts the list by what it shows.

A product created directly as a line item while editing a [Document](documents.md#editing-a-document) shows up here automatically, ready to reuse.

← [Back to overview](index.md)
