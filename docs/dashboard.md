# Overview

`view=dashboard` - the landing page after login. It shows how the active business stands this month, what is overdue or coming up, and what changed lately.

![Overview](images/dashboard.png)

**Figures**: this month's result, earnings and spendings, each with this year's below it, and what the invoices still lack. They count as the [Reports](reports.md) do: earnings are the documents of the business's *Revenue categories*, spendings those of its *Cost categories* (both set in the business), net, cancelled ones left out. *Outstanding* is the rest of the invoices including tax: of the documents of the revenue categories that are neither cancelled nor *Done*, what is not paid yet, whatever their date, with their number and how many of them are overdue. With documents in more than one currency, each figure has a line per currency. The figures add up the records of everyone, so only users who may open the reports see them; *Reports* above them leads there.

**Overdue invoices**: the five invoices still to be paid whose deadline has passed, the longest overdue first, each with what it still lacks. It shows once the business has revenue categories, and lists only the invoices you may see. *All documents* opens the document list, whose *Exceeded payday* box lists the overdue documents of its page.

**Next 7 days**: the events that run now or start in the next seven days, and the tasks not done yet that are due by then, soonest first, as far as you may see them.

**Activity** lists recent create/edit/delete events of the active business - what changed, who changed it, and which area it belongs to (Documents, Contacts, Products, ...). You see your own changes, and other people's where you have *Show Others* on the section or on the record itself (projects, events and tasks fall under Time Management); *Edit* alone does not show them, and a change someone else made to a record of yours needs *Show Others* too. It's the fastest way to see what happened since you last logged in, and doubles as an audit trail. Which event types get logged here is configurable under [Settings → Activity](settings.md#details).

On the website, which has no sidebar, the overview also links to the areas the user may open. Guests see neither the figures nor the lists.

← [Back to overview](index.md)
