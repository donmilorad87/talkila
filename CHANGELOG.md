# Changelog

All notable changes to Talkila. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versions: [SemVer](https://semver.org/). Newest first.

## [Unreleased]

## [1.1.18] - 2026-12-19
### Removed
- The old admin and API Adyen checkout (payment methods, make payment, payment details) and its test page, which logged full payment data. Refunds of Adyen payments and Adyen notifications keep working.

## [1.1.17] - 2026-12-19
### Security
- Booking, profile CV, billing address, talk, favourite and app feedback requests save only the fields a user may set: owner, price, payout and state columns sent along are ignored, a CV entry or billing address of another account can no longer be changed or copied, and only admins can rewrite a booking through the generic booking update.
- Admin forms save only the fields shown on the form (or the fields their validation lists); a user's wallet or verification and a booking's payout columns no longer change through an edit form.
### Removed
- The unused network-quality endpoint and several unrouted controllers that saved raw request input.

## [1.1.16] - 2026-12-19
### Security
- Call log entries keep only what the server records (room, participant, event and the server's own time); fields a client adds to a call event, such as a back-dated time, are ignored.
### Fixed
- A deploy and the every-minute keepalive can no longer start the realtime server twice at the same moment: the keepalive skips while a deploy starts it, and the deploy waits up to 30 seconds for a running keepalive.

## [1.1.15] - 2026-12-19
### Security
- A student removed from a call loses that call's live updates on the server at once, right after they are told why; no change in their app is needed for it.
- The only call signal participants can send each other directly is "I reconnected", and only people in the call can send it. Mic and camera orders and call extension requests and answers always go through the server's checks.
- Only the call's teacher can accept or decline a call extension, and only a student of the call can ask for one or cancel it. Cancelling an extension request works again.
- One account can hold at most 5 live-update streams at once (one per open call page), so a single account cannot tie up the server's capacity for everyone else.
### Changed
- Live call updates come from Talkila's own realtime server instead of Pusher, and arrive at once instead of waiting for the background queue (up to a minute before). Browsers and the mobile apps receive them as server-sent events from `/realtime/stream`; apps first take a 60-second ticket from `/api/realtime/ticket` (see the README). The call page no longer loads the Pusher and Echo libraries.
- On the web call page, the "I reconnected" signal goes straight to the other participants through the realtime server; the teacher's mic and camera orders, kicks, pick-ups, hang-ups and call extensions still go through the server's checks and call log.
- The health check reports whether the realtime server answers, and every deploy starts it and checks it.
### Fixed
- A teacher unmuting a student's microphone on the web call page reaches the student again (the order was sent without its event code).
- A student the teacher muted (or whose camera the teacher switched off) stays muted after refreshing the call page, on the web and in the apps: the teacher's order is now recorded on the student, and the room status reports it as the student's mic or camera state.
### Removed
- Pusher Channels and the unused Reverb WebSocket server, with their keys and the `/broadcasting/auth` signing endpoints.

## [1.1.14] - 2026-12-19
### Security
- Only the teacher of a call can remove a participant from it or switch a participant's microphone or camera, and only for students in that same call.

## [1.1.13] - 2026-12-19
### Security
- A participant the teacher removes from a call stops receiving that call's live updates: their call screen leaves the call's channel, and the server refuses them the channel from then on, also after a reconnect. Mobile apps should leave `private-room.{id}` on `SingleUserEndCall` with `is_kicked: true` (see the README).
### Fixed
- A deploy that stops while locking the payout ledger in the database can simply be run again; the lock migration no longer fails on a half-made lock.
- A student removed from a call sees that the teacher removed them and can review the teacher, instead of a plain "talk ended".

## [1.1.12] - 2026-12-18
### Security
- Live-call updates (call end, extensions, raised hands, screen share, kicks) reach only the people in that call: each user's and each room's channel is private and signed for its own user or the room's participants. Mobile apps must subscribe to `private-user.{id}` / `private-room.{id}` and sign at `/api/broadcasting/auth` with their API token (see the README).
- Names, messages, reviews and billing addresses that users typed are escaped in e-mails and on profile pages, so nobody can put HTML into another person's e-mail or page.
- A call link from the app opens only the one booking it was made for. Links from before this change go to the login page with a message.
- On a call, each participant's app receives only their own call credentials and device data; about the other participants it gets only what the call screen shows (name, picture, audio/video state). Call request details are written to the log without sign-in data.
- The payout ledger (every teacher's balance history) is protected in the database itself: its rows cannot be changed or deleted, only added.
- On the call screen, participants' names in pop-up messages and in the raised-hands list are always shown as plain text, so nobody can put HTML into another participant's call screen.
- An admin can no longer mark a payout failed (which returns the amount to the teacher's balance) once PayPal has it: PayPal may still pay it, so only PayPal's own answer, checked automatically, can fail it. Marking it paid stays possible.
- Older audit log entries of payout destinations show the PayPal e-mail or IBAN masked, like everywhere else; this runs once at the next deploy (`php artisan audit-logs:mask-payout-destinations --dry-run` counts first).
### Added
- Admins can close a payout stuck with an unknown outcome by hand after checking PayPal: mark it paid, or failed (the amount goes back to the teacher's balance and the teacher is e-mailed). A reason is required, the action is written to the payout ledger and the audit log, and no money is sent. It is offered only once automatic resends have stopped.
### Changed
- The old per-user call link token (`users.talk_token`, `talk_token_used_at`) is removed from the database; call links use the per-booking tokens since the change above. Back up the database before deploying this migration.
- Payouts are PayPal-only for now: a bank account (IBAN) can no longer be added as a payout destination, by a teacher or an admin. A teacher whose destination is still an IBAN is asked to add a PayPal account; the old IBAN stays stored, unused, and an admin can still disable it.
### Fixed
- About 300 texts (e-mail subjects and bodies, buttons, messages, admin labels) showed their raw key, like BOOKING_MISSED_TALK_SUBJECT, in every language. They now read as proper text in English, Serbian, German, Croatian and Polish, and the tests fail when code uses a key that has no text.
- The admin form for a payout destination says which destination is stored (masked) in a description that screen readers announce, instead of a placeholder that disappears, and shows the owner as read-only, since it cannot be changed there.
- Live-call messages with a name in them (raised hands) show the name instead of a broken word.
- The teacher's 80 % share and the requested payout amount are computed in whole cents without floating-point maths, rounded half up to the cent.

## [1.1.11] - 2026-12-18
### Security
- Admin pages, the admin destination lists and the monthly payout statement e-mail show payout destinations (PayPal e-mail or IBAN) masked, never in full. An admin can disable a destination without seeing or retyping it.
### Fixed
- The admin payout lists show the method of the teacher's current payout destination, one row per teacher.
### Removed
- The unused CSV import buttons and pages in the admin area.

## [1.1.10] - 2026-12-18
### Security
- Changing the payout destination (PayPal e-mail or IBAN) needs the current password, sends an e-mail notice, and payouts wait 48 hours after a change. Destinations are stored encrypted and shown masked. Payout requests and destination changes are limited to 5 an hour, and the older ways of changing a destination without these checks were removed.
- A payout destination saved or edited by an admin gets the same checks as the teacher's own: it is validated, saved as a new destination with the 48-hour payout wait, and the teacher gets the e-mail notice. An admin can no longer move a destination to another user or reactivate an old one without the wait.
- Connections to PayPal verify the server certificate.
- A teacher can e-mail only their own payout statements, and the app endpoint that created payout statements was removed.
### Added
- Finished talks are completed automatically every 15 minutes and the teacher's share (80 %) is credited to the teacher's balance. It becomes available 14 days after the talk, when no refund is open for it.
- Teachers see their available and pending balance and their payout history on the payout page and request a payout of any amount up to the available balance (one at a time). Payouts are sent to PayPal automatically within minutes, are never sent twice, and a failed payout puts the amount back and e-mails the teacher. Bank (IBAN) payouts are not available yet.
- Admins see every payout request (status, attempts, PayPal reference) and can retry one whose outcome stayed unknown.
- The refund queue warns the admin when the teacher was already paid for the booking; an approved refund takes the teacher's share back from their balance.
### Removed
- The monthly payout run; payouts follow the teacher's requests instead.

## [1.1.9] - 2026-12-18
### Security
- The call join link works only for that booking's teacher and student, from 10 minutes before the call until 10 minutes after its scheduled end, and never replaces a login of someone else; it stays reusable for rejoining. Expired links open the login page with a message.
### Added
- Serbian (Latin script) is a site language: pick it in the language menu. Lists that come from the database (professions, languages, countries) show in Croatian until Serbian versions exist.
### Changed
- Refunds are never automatic. A student asks for a refund on the booking page with a reason (once per booking, up to 14 days after the talk); cancelling in time, a teacher no-show or a closed account opens such a request instead of paying back. Admins review the queue (booking, amount, how it was paid, reason) and either approve it, back to the card, PayPal or Adyen payment or to the wallet, which e-mails both sides, or reject it with a reason the student receives by e-mail.
- Every 10 minutes, a booking the teacher did not show up to gets a refund request for admin review (never an automatic refund).
### Fixed
- Payout lists show country names in Croatian for Serbian instead of German, like the other database lists.
- An approved refund back to an Adyen payment returns exactly the booking's price (Adyen counts in cents); before, the amount was misread and the whole payment was sent back.
- Teachers are never paid for a booking with an open or approved refund request; a rejected request leaves the booking to be completed and paid as usual. The monthly payout run, which failed on every run, works again, and the daily completion run no longer skips bookings.
- Every string of the site, the e-mails, the cookie and privacy pages and the form error messages is translated in English, German, Croatian and Polish; hundreds were empty or still English, and some showed a placeholder or a wrong number.
- The Croatian cookie and privacy texts were in Serbian and are now Croatian.
- The refund request screens and e-mails are translated in every language.
- On phones the cookie banner's buttons could not be tapped: the invisible scroll-to-top button lay over them.
- An unknown language in the address (?hl=) falls back to German instead of breaking database lists.
### Removed
- The old app endpoint that refunded a cancelled call to the wallet directly.

## [1.1.8] - 2026-12-18
### Security
- Passwords, tokens and full request data are no longer written to the logs.
- The frontend API requires a login for every endpoint.
- Cancelling a booking needs a form submission with a CSRF token, so another site cannot trigger it with a link.
- Search results can no longer be filtered through another user's blocked and followed lists.
### Fixed
- E-mails (verification, bookings, no-shows) are sent from the configured sender address; the mail server refused the old one.
- Booking from the wallet or with PayPal works when the card payment script cannot load, and pages with payments no longer throw when card payments are not configured.
- The booking page opens for teachers without statistics yet and for visitors whose time zone is not known yet.
- The bookings calendar pages from the month it shows, so the first "next" click no longer repeats the month.
- Teacher and student no-shows are detected and mailed in the recipient's language; the join time was read in the wrong unit, so a no-show was never caught.
- Adyen and websocket webhooks are processed again (every call failed), and Adyen payment events other than a successful authorisation update the booking.
- Every admin page opens; 18 of them failed with a server error, including the payout pages.
- User pages that failed for some users or without their data open again, and links to pages that no longer exist were removed.
- Creating a user no longer runs its setup once per user loaded earlier, which also stops queue workers from growing.
- The search day filter no longer selects the next day too, and many browser error handlers report the real error instead of failing themselves.
- The mobile menu no longer throws when it closes on scroll, and the video call's mute and video menus work.
- PayPal no longer starts a second session cookie.
- Deploys create the public storage link in a way the live host allows, so they no longer log an error each time.
### Changed
- Lint is blocking in CI: ESLint, Stylelint and Pint must pass. Existing stylesheets keep their class names; new ones use BEM.
- New tests for sign-up and login, bookings, payments, calls, and every user and admin page, plus browser tests that book and pay a talk, page the teacher calendar, open the call page, the admin area and sign-up.
- Browser scripts compare with `===` everywhere (with explicit conversions where data from the page meets data from the server).
- CI runs only the test groups named in a `[test: …]` flag in the commit message or pull request title; without a flag, and on release tags, every group runs.
### Removed
- Unused scripts, stylesheets, admin template demos and routes without a page.

## [1.1.7] - 2026-12-18
### Security
- Closed the holes found in the 2026-12-18 security audit, each with a regression test: account access, payment webhooks, bookings, wallet, feedback, talks, profile photos and availability now act only for the signed-in user and the people a booking belongs to, and admin text is escaped.
- Login, sign-up and password reset are limited to 10 tries a minute per address.
- Dependencies updated: `composer audit` reports no advisories.
### Fixed
- Scheduled tasks run on the live host; they never ran there, and two calendar sync tasks had the wrong name and never ran anywhere.
- Call timing handles every live room at once, not only the first, and one room's error no longer stops the others.
- Deploys seed the legal policies, so the legal pages exist on the live site.
- GDPR package v1.0.2: the retention task runs on the live host, plus consent and mail fixes.
### Changed
- Database indexes for the every-minute room checks and wallet lookups.
- Coding standard: `.editorconfig`, Pint, ESLint and Stylelint (BEM) through `npm run lint` in CI.
### Removed
- Unused controllers, views, test pages and files.

## [1.1.6] - 2026-12-18
### Added
- GDPR through `blazingsun/laravel-gdpr`: consent banner (Google Analytics and Tag Manager wait for consent), data export and erasure, versioned privacy policy and terms, and sign-up records the accepted versions, minimum age and marketing choice. Old policy addresses redirect.
### Changed
- Tests are split into feature groups that can run alone, locally and in CI.

## [1.1.5] - 2026-12-15
### Fixed
- Deploys retry the SSH connection up to 3 times.

## [1.1.4] - 2026-12-15
### Changed
- User images store their full address, and users are notified when an image is approved.

## [1.1.3] - 2026-12-15
### Fixed
- CI creates the API sign-in keys before running the tests.

## [1.1.2] - 2026-12-15
### Fixed
- Tests keep their cache where CI can write it.

## [1.1.1] - 2026-12-15
### Changed
- CI retries package downloads and the Docker image build.
- Licensed under PolyForm Noncommercial 1.0.0.

## [1.1.0] - 2026-12-15
### Added
- Identity confirmation for users.
- Outgoing e-mail over SMTP.
### Changed
- Upgraded to Laravel 13 on PHP 8.6 and MariaDB 12.3, without Redis; the front end is built with Vite and vanilla JavaScript.

## [1.0.2] - 2026-11-26
### Fixed
- Call endpoints use the right address, error reporting has a fallback, and settings are read through the app's configuration.

## [1.0.1] - 2026-11-26
### Changed
- CI runs the test suites as separate jobs; release and deployment guides added.

## [1.0.0] - 2026-11-26
### Added
- First release: a booking-based e-learning marketplace where students book teachers and meet them in video or audio calls in the browser.
- Release tags deploy to talkila.blazingsun.space with maintenance mode during the deploy.

[Unreleased]: https://github.com/donmilorad87/talkila/compare/v1.1.18...HEAD
[1.1.18]: https://github.com/donmilorad87/talkila/compare/v1.1.17...v1.1.18
[1.1.17]: https://github.com/donmilorad87/talkila/compare/v1.1.16...v1.1.17
[1.1.16]: https://github.com/donmilorad87/talkila/compare/v1.1.15...v1.1.16
[1.1.15]: https://github.com/donmilorad87/talkila/compare/v1.1.14...v1.1.15
[1.1.14]: https://github.com/donmilorad87/talkila/compare/v1.1.13...v1.1.14
[1.1.13]: https://github.com/donmilorad87/talkila/compare/v1.1.12...v1.1.13
[1.1.12]: https://github.com/donmilorad87/talkila/compare/v1.1.11...v1.1.12
[1.1.11]: https://github.com/donmilorad87/talkila/compare/v1.1.10...v1.1.11
[1.1.10]: https://github.com/donmilorad87/talkila/compare/v1.1.9...v1.1.10
[1.1.9]: https://github.com/donmilorad87/talkila/compare/v1.1.8...v1.1.9
[1.1.8]: https://github.com/donmilorad87/talkila/compare/v1.1.7...v1.1.8
[1.1.7]: https://github.com/donmilorad87/talkila/compare/v1.1.6...v1.1.7
[1.1.6]: https://github.com/donmilorad87/talkila/compare/v1.1.5...v1.1.6
[1.1.5]: https://github.com/donmilorad87/talkila/compare/v1.1.4...v1.1.5
[1.1.4]: https://github.com/donmilorad87/talkila/compare/v1.1.3...v1.1.4
[1.1.3]: https://github.com/donmilorad87/talkila/compare/v1.1.2...v1.1.3
[1.1.2]: https://github.com/donmilorad87/talkila/compare/v1.1.1...v1.1.2
[1.1.1]: https://github.com/donmilorad87/talkila/compare/v1.1.0...v1.1.1
[1.1.0]: https://github.com/donmilorad87/talkila/compare/v1.0.2...v1.1.0
[1.0.2]: https://github.com/donmilorad87/talkila/compare/v1.0.1...v1.0.2
[1.0.1]: https://github.com/donmilorad87/talkila/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/donmilorad87/talkila/releases/tag/v1.0.0
