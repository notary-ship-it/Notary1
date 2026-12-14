# Adding a Grant Ready Weekly client

Give Claude these fields (anything missing is marked "Pending" and you'll be asked once):

| Field | Example (fictional) |
|---|---|
| Client legal name | Example Community Church, Inc. |
| Short name (for subject line) | Example Community Church |
| Greeting | Hi Example Community Church team, |
| Recipients (To / CC) | To: our office address; CC: client contacts |
| Organization type | Church / 501(c)(3) / small business / municipality |
| Location / service area | Wilmington, DE — New Castle County |
| Focus areas | Building repair, youth, food pantry, historic preservation |
| Funding size range | $5,000 – $250,000 |
| Readiness | SAM.gov active? UEI? Grants.gov? 501(c)(3) letter? |
| Exclusions | e.g. no loans, no matching-fund programs |
| Start date | Next Monday |

## Phrases Claude understands
- **Add:** "Add Grant Ready Weekly client: <name> — <criteria>"
- **Update:** "Update <name>'s Grant Ready criteria: <change>"
- **Pause:** "Pause Grant Ready Weekly for <name> until <date>"
- **Stop:** "Stop Grant Ready Weekly for <name>"

Each action edits the client's row in the private Drive doc
"Grant Ready Weekly — Client Roster" (Status = Active / Paused until DATE / Stopped).
