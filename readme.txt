=== MBS Event Forms ===
Version: 1.2.0
Requires at least: 5.6
Requires PHP: 7.2

Branded lead-capture landing pages for events.

== What it does ==
After an event you send guests one link. They fill in a short form — first name, last name,
email, up to three optional questions, and a photo authorization tick-box — and then see the photo gallery
on screen. The gallery link is emailed to them as well.

Every form has its own heading, logo, colours, font and wording. Every submission is saved and
can be downloaded as a CSV.

== Installing ==
1. WordPress admin > Plugins > Add New > Upload Plugin > choose mbs-event-forms.zip > Install > Activate.
2. A new "Event Forms" item appears in the admin menu, with the Green Hills / Harvest Festival
   form already set up.
3. Open it, check the wording and colours, tick "Create the page for this form", Save.
4. The saved message shows the page link — that is the link you send to guests.
5. Clear the site cache (SiteGround / WP Rocket) after changing a form so guests see the change.

To update later: upload the new zip the same way and choose "Replace current with uploaded".
Forms and entries are kept.

== How guests get the gallery link (per form) ==
* On screen and by email — quickest for guests.
* By email only — the thank-you screen says "check your inbox" and shows the address they typed.
  A made-up address gets nothing, so every entry is a real, working email.
* On screen only — no email is sent.

== Each event ==
Event Forms > Duplicate the last form > change the name, heading, logo, colours, wording and
gallery link > tick "Create the page" > Save. Each form gets its own page and its own entries.

== Entries ==
Event Forms > Entries & CSV. The CSV has the date, names, email, one column per optional
question (headed by the question itself), whether the guest
authorized photos (Yes/No), whether the gallery email was sent, and the exact authorization
wording that guest saw.

== Notes ==
* Emails go out through the site's normal mail setup (WP Mail SMTP).
* "Full-screen landing page" hides the website header, menu and footer so a client's guests see
  only that client's branded form. Untick it to show the form inside a normal site page.
* Event pages are kept out of the site menus and page lists, and are marked "noindex".
* Spam protection is built in (hidden field, time check, per-visitor limit) — no captcha.
* Deleting a form keeps its page and its entries.

== Changes ==
1.2.0 — Up to 3 optional questions per form (comments + 2 more), each on/off, own wording,
        one-line or paragraph box; each gets its own CSV column headed by the question.
        Per-connection limit raised to 30 per 10 minutes (guests on venue wifi share one address).
1.1.1 — Email-only mode: the (empty) gallery button no longer shows on the thank-you screen.
1.1.0 — Choose per form how guests get the gallery link: on screen and by email, email only, or
        on screen only. In email-only mode the link is never shown or sent to the browser.
1.0.0 — First release.
