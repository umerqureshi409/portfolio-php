# User guide

## Visitors

| Page | What to do there |
|---|---|
| **Home** | Read the introduction, the live "Right now" panel (Pakistan time and current roles), the headline numbers, and the selected work. |
| **Skills and education** | Degree, security study roadmap, experience timeline and the skill matrix (each skill shows a level and whether it is core or still being learned). |
| **Projects** | Search by word (try `esp32`), filter by area or status, open a card for the full story and links. A project's address, for example `projects.php#kernelviz-os`, opens its dialog directly. |
| **Contact** | Send a message. Errors are explained next to each field; on success the message is stored and the owner is notified in the admin inbox. |

Shortcuts: **Ctrl+K** (or Cmd+K) opens the command palette to jump to any page or project; the sun/moon button switches light and dark themes and remembers the choice.

## Owner (admin area)

Sign in at `/admin/login.php`. Everything shown on the public site comes from the database, so changes made here appear immediately with no file editing.

| Sidebar item | Purpose |
|---|---|
| **Dashboard** | Counts, unread messages and the latest admin actions (audit log). |
| **Projects** | Add, edit, hide or delete projects. Fields: title, address slug, tagline, summary, details (one point per line), area, status, year, live and source links, highlight number, technologies (comma separated; new names are created automatically), visible and featured switches. |
| **Skills** / **Education** / **Experience** | Same list, add, edit and delete screens. Skill level is 1 to 10; experience dates drive the live duration shown on the site. |
| **Headline numbers** | The counters on the home page. |
| **Messages** | Contact form inbox. Opening a message marks it read. |
| **Site text** | Headline, intro, about text, contact details, availability line. |
| **Account** | Change the admin password. |

How to add a project: **Projects**, **Add a project**, fill in the form, **Add project**. If anything is wrong the form lists every problem and nothing is saved. Then open the public Projects page: the new card is there, and tick "Feature on the home page" to show it in Selected work as well.

Deleting asks for confirmation first. A project area or skill group that still has items cannot be deleted; move or remove them first.

## Security behaviour worth knowing

- Five wrong passwords lock sign-in from that address for 15 minutes.
- An admin session ends after 30 minutes without activity.
- Sign out is a button (a plain link cannot sign you out).
- All content typed into forms is escaped when displayed, so HTML or script typed into a project title appears as text.
