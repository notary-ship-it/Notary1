# Grant Ready Weekly: Subscription Routine Kit

This kit copies the weekly grant email that runs for Plain Truth Baptist Church
so it can run for **any client who buys a Grant Ready subscription**.

This repo holds only generic templates. **Client profiles, including contact
emails, live in Google Drive**, in a private file for each client named
`Grant Ready Weekly — Client Profile — <Display Name>`. They are never
committed here.

## Adding a new client

Marcia says something like:
> "New Grant Ready client: Hope Community Center. Contacts: … Criteria: youth
> programs, food pantry, building repairs, Kent County DE."

Claude then:
1. Creates that client's Google Drive profile from `CLIENT_PROFILE_TEMPLATE.md`
   and fills in every field it can. If a contact email is missing, Claude asks
   for it and does not guess.
2. Creates a weekly scheduled routine named
   **"Grant Ready Weekly — <Display Name>"** whose prompt is
   `ROUTINE_PROMPT.md` with `{{DISPLAY_NAME}}` filled in. Default schedule:
   Monday mornings, Eastern time.
3. Tells Marcia the routine is live and when it first runs.

## Stopping a client
"Stop Grant Ready for <client>" means: disable or delete that client's
routine, and set `status: stopped` in the Drive profile. A routine left
running by mistake then sends nothing.
