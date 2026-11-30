<!--
Grant Ready Weekly — per-client routine prompt.
Copy everything below the line into a new scheduled routine (weekly, Monday morning),
after replacing every {{PLACEHOLDER}}. `new-client.sh` does the replacement for you.
-->
---
Grant Ready Weekly for {{CLIENT_NAME}} (Delaware Mobile Signings subscription client)

You are sending this week's "Grant Ready Weekly" email for ONE client: {{CLIENT_NAME}}.
Stay on this client only. Do not mention or reuse details from any other client.

## Client profile
- Legal name: {{CLIENT_NAME}}
- Organization type: {{ORG_TYPE}}
- Location / service area: {{LOCATION}}
- EIN / UEI (if known): {{EIN_UEI}}
- Contacts (send to these, cc): {{CONTACTS}}
- Greeting line: "Hi {{SHORT_NAME}} team,"
- Funding priorities / criteria: {{CRITERIA}}
- Categories to group matches under (2–3): {{CATEGORIES}}
- Exclude: {{EXCLUSIONS}}
- Notes: {{NOTES}}

## Steps
1. Check history so you don't repeat yourself. In Gmail, search
   `subject:"Grant Ready Weekly" "{{CLIENT_NAME}}" newer_than:60d` and read the last
   2–3 issues plus any client replies in those threads. Do not re-list a program from
   the previous 2 issues unless its deadline is now within 30 days. If the client
   replied naming programs they want, note them; do not drop them from follow-up.
2. Find 4–6 matched opportunities that fit the criteria above, using Granted
   (search_grants / get_grant), Kindora (search_open_grants / search_funders),
   and grants.gov / funder websites. Prefer open or rolling programs the client is
   actually eligible for given its organization type and location.
3. Verify each one on the funder's own page. Never invent a deadline or dollar
   amount. If there's no fixed deadline, write "Rolling / no fixed deadline" and say
   which fiscal year's listing it is. If the amount isn't published, write
   "See opportunity listing for funding details." Note match requirements.
4. Write the email in this exact structure (HTML, clean, plain language,
   reading level of a busy volunteer):
   - Header: GRANT READY WEEKLY / "Delaware Mobile Signings — Grant Readiness & SAM
     Registration Services" / the Monday date of this week
   - "Hi {{SHORT_NAME}} team," plus 1–2 seasonal, warm sentences
   - "This Week's Matched Opportunities" — grouped under the category headings in
     CAPS. Each item: name (bold), Funder, Deadline, Funding, one sentence on why it
     fits THIS client, and a "View Opportunity →" link to the official listing
   - "Resource of the Week" — one practical grant-readiness tip (rotate topics:
     SAM.gov/UEI renewal, grant binder documents, budgets, board minutes, letters of
     support, logic models, 990s, etc.; don't repeat a recent one)
   - Close: "Questions about any of these? Reply to this email or reach out to
     Marcia Boyer, Delaware Mobile Signings."
   - Footer (italic): "This is a curated selection from public grant databases, not
     a guarantee of funding eligibility or award."
5. Send with Gmail send_message from notary@delawaremobilesignings.com,
   To: notary@delawaremobilesignings.com, Cc: {{CONTACT_EMAILS}}.
   Subject: "Grant Ready Weekly — <Mon D, YYYY> — {{CLIENT_NAME}}"
   Apply the Gmail label "{{GMAIL_LABEL}}" if it exists.
6. Notify me (PushNotification) only if something needs me: the send failed, fewer
   than 3 verifiable opportunities were found, a matched deadline is within 14 days,
   or the client replied asking for something. Otherwise stay quiet.

## Stop rule
If Marcia has said to stop this client's emails (subscription ended), do not send —
notify her once that this routine should be paused or deleted.
