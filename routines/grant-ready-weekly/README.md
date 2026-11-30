# Grant Ready Weekly — one routine per subscription client

Duplicates the Plain Truth Baptist Church weekly grant email for any new client.

## Adding a client
1. Tell Claude: client name + criteria (org type, location, contacts/emails, what they
   want funded, anything to exclude).
2. Claude fills `clients/<slug>.md` (profile) and runs `./new-client.sh <client>.env`
   to produce `clients/<slug>.prompt.md`.
3. Create a new routine at claude.ai/code/routines: paste the prompt, schedule weekly
   (Mondays ~9am ET), and connect Gmail, Granted and Kindora.
4. Paste the routine link into the client profile.

## Stopping a client
Pause or delete that client's routine in claude.ai/code/routines and mark the profile
`Status: Stopped (date)`. Each client has its own routine, so stopping one never
affects another.
