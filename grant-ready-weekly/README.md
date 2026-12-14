# Grant Ready Weekly — per-client subscription system

This folder copies the weekly grant email we've been sending to our first client
and turns it into a repeatable service: **one weekly email per subscribed client,
built from that client's own criteria, sent every week until you say stop.**

> **Privacy:** this repository is **public**. Client names, contact emails and
> criteria are **never** stored here. They live in the private Google Doc
> **"Grant Ready Weekly — Client Roster"** in Drive →
> *Delaware Mobile Signings - Grant Services*. This folder holds only the
> process and the blank template.

## Files
| File | What it is |
|---|---|
| `ROUTINE_PROMPT.md` | The prompt the weekly routine runs. Paste it into the routine (one master routine, or one routine per client). |
| `email-template.html` | The branded HTML email (same look as the existing weekly). `{{PLACEHOLDERS}}` get filled each week. |
| `CLIENT_INTAKE.md` | The fields to give Claude when a client buys a subscription, and the exact phrases to add / pause / stop a client. |

## How it works
1. A client buys a subscription → you tell Claude: *"Add Grant Ready Weekly client: [name] — [criteria]"* (see `CLIENT_INTAKE.md`).
2. Claude adds a row to the private **Client Roster** doc with `Status: Active`.
3. Every Monday the routine reads the roster and, **for each Active client**, researches
   new opportunities that match that client's criteria and sends that client's own email.
4. You say *"Stop Grant Ready Weekly for [name]"* → the row is set to `Stopped` and the
   emails stop the following week. Nothing else needs to change.

### One routine or many?
- **Recommended:** a single master routine (e.g. *Grant Ready Weekly — All Clients*,
  Mondays 9:00 ET) running `ROUTINE_PROMPT.md` in roster mode. New clients are just new roster rows.
- **Alternative:** one routine per client. Create it from `ROUTINE_PROMPT.md` with the
  `CLIENT:` line filled in; delete/pause that routine to stop.
