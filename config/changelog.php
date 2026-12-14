<?php

return [
    [
        'version' => '2.6.51',
        'date' => '15 December 2026',
        'title' => 'Overdue bills show whole days only',
        'changes' => [
            'Overdue Bills Report Days Overdue shows whole calendar days (for example 32) instead of a long decimal from Carbon.',
        ],
    ],

    [
        'version' => '2.6.50',
        'date' => '14 December 2026',
        'title' => 'Payment receipt PDF fits one A5 landscape page',
        'changes' => [
            'Download PDF receipt uses a compact DomPDF table layout (inline EN/TA labels) so the bilingual receipt, bills, settlement, and signature lines stay on a single A5 landscape page.',
        ],
    ],

    [
        'version' => '2.6.49',
        'date' => '14 December 2026',
        'title' => 'Fix Tamil text in payment receipt PDF',
        'changes' => [
            'Payment receipt PDF no longer shows Tamil as question marks. DomPDF now uses Noto Sans Tamil at weight 400/700 only (600 was falling back to a font without Tamil glyphs).',
        ],
    ],

    [
        'version' => '2.6.48',
        'date' => '8 December 2026',
        'title' => 'Payment receipt A5 landscape with authorized signature',
        'changes' => [
            'Payment receipt (view / print / PDF) is A5 landscape with a tighter two-column professional layout.',
            'Receipt footer includes Received by and Authorized signature lines with space to sign, plus name/designation and date hints (English + Tamil).',
        ],
    ],

    [
        'version' => '2.6.47',
        'date' => '8 December 2026',
        'title' => 'Customer detail as a clear customer file',
        'changes' => [
            'Customer page is reworked top to bottom: sticky Who/Now header (with profile photo), starting snapshot, GPS/location card, one History timeline, and Tools (Pay, Wallet, Trends, Account) tucked below.',
            'History has type filters (All, Readings, Bills, Payments, Wallet, Connection) plus search, date range, and quick year/month selectors.',
            'Deleting a customer (Super Admin) requires solving a simple math check before it goes through.',
            'Removed the crowded jump pills and separate readings/bills/payments tables as the main view.',
        ],
    ],

    [
        'version' => '2.6.46',
        'date' => '8 December 2026',
        'title' => 'Customer detail shows initial reading and opening outstanding',
        'changes' => [
            'Customer profile overview lists initial meter reading and initial outstanding alongside current reading and wallet.',
            'New Starting position section shows each meter’s initial vs current reading and opening-balance bill totals (with remaining and links).',
        ],
    ],

    [
        'version' => '2.6.45',
        'date' => '8 December 2026',
        'title' => 'Customer receipt shows full amount paid across bills',
        'changes' => [
            'Take Payment still splits money across selected bills in the ledger, but the customer receipt (view / print / PDF) now shows the full cash paid in that collection, with a breakdown of how much went to each bill.',
            'New collections are linked with a collection batch id so every Open/PDF from any slice of the same Take Payment opens the same customer-facing receipt.',
            'Billing > Payments list shows Customer paid (exact collection total). Multi-bill Take Payments note how much of that total sits on the listed bill.',
        ],
    ],

    [
        'version' => '2.6.44',
        'date' => '7 December 2026',
        'title' => 'Bilingual A5 receipt PDF with clearer office tools',
        'changes' => [
            'Payment receipt is bilingual on one A5 page: English labels with Tamil translation together (view, print, and PDF).',
            'Receipt document is more detailed: customer / payment / settlement sections, phone, division, address, billing period, due date, bill total, notes, and generated timestamp.',
            'One Download PDF action for the bilingual receipt, from the receipt page, Payments, Bill receipts, Customer payments, Operations, and Edit Payment.',
            'Receipt page Send SMS asks for confirmation first, shows if a receipt SMS was already sent (phone + time), and warns before send-again charges.',
        ],
    ],

    [
        'version' => '2.6.43',
        'date' => '2 December 2026',
        'title' => 'Process queued SMS every minute via scheduler',
        'changes' => [
            'Laravel scheduler now runs queue:work --stop-when-empty every minute so Custom SMS (and other queued jobs) leave Pending without a permanent Supervisor worker. Requires the usual server cron: * * * * * php artisan schedule:run.',
        ],
    ],

    [
        'version' => '2.6.42',
        'date' => '2 December 2026',
        'title' => 'Mobile API sends customer disconnected connection status',
        'changes' => [
            'Mobile API: customer payloads now include connection_status and is_disconnected (plus status). Today\'s route, customer search, customer details, QR scan, and payment customer search no longer hide disconnected accounts or leave billing_status stuck on active.',
            'Mobile API documentation updated for the same connection fields on route, search, customer details, QR scan, meter location, and payment search.',
        ],
    ],

    [
        'version' => '2.6.41',
        'date' => '2 December 2026',
        'title' => 'Meter map icons, disconnected filters, clearer meters pagination',
        'changes' => [
            'Water Meters Map View: custom pin icons by status (paid / low / medium / high / no owner / disconnected), clickable legend filters, brighter disconnected markers, richer popup and list badges, and a bounce highlight when a meter is selected.',
            'Water Meters Management: Connection filter and Disconnected card (customer connection, not meter hardware status), connection column with red badge, clearer table pagination with visible page numbers and per-page size.',
        ],
    ],
    [
        'version' => '2.6.40',
        'date' => '2 December 2026',
        'title' => 'Live progress when sending Custom SMS',
        'changes' => [
            'After Send Custom SMS queues messages, the office is taken to a live progress page: pending / sent / failed counts, a progress bar, and the latest deliveries, refreshing every 2 seconds until the batch finishes.',
            'Each custom send batch gets an ID so progress and SMS Logs stay tied to that send.',
        ],
    ],
    [
        'version' => '2.6.39',
        'date' => '2 December 2026',
        'title' => 'SMS Top Up History page',
        'changes' => [
            'New SMS menu page: Top Up History — lists every SMS wallet top-up with amount, balance after, who added it, note, and date filters. Shows current wallet balance and total topped up.',
            'After a Super Admin tops up credit in SMS Settings, they are taken to Top Up History. Usage & Cost and SMS Settings link to the same page.',
        ],
    ],
    [
        'version' => '2.6.38',
        'date' => '2 December 2026',
        'title' => 'SMS credit wallet: top up, low-balance notice, block when empty',
        'changes' => [
            'SMS Settings (Super Admin only): top up an SMS credit wallet in LKR, set the low-balance warning amount, and see wallet history (top-ups and charges).',
            'Each successfully delivered SMS deducts segments × cost per segment from the wallet. When the balance is Rs. 0.00 (or too low for the next message), SMS cannot be sent — bill, receipt, custom, resend and send-again are all blocked.',
            'Office users see an on-screen notice when the wallet is low or empty. Super Admin gets a Top up link to SMS Settings. Usage & Cost also shows the current wallet balance.',
        ],
    ],
    [
        'version' => '2.6.37',
        'date' => '2 December 2026',
        'title' => 'Send Custom SMS rebuilt so Preview and Send keep working',
        'changes' => [
            'Send Custom SMS: after Preview, selected customers stay on the form (they used to disappear, so Send looked broken). Posts now redirect to a fresh page with a new CSRF token, which avoids Page Expired on the next click.',
            'Send Custom SMS UI: clearer audience picker with per-division counts, a selected-customer basket, search “add all”, placeholder chips, live segment/cost hints, confirm + browser confirm on Send, and links into the Custom SMS log.',
            'Send Custom SMS: stronger empty-audience and disabled-SMS checks, richer preview (recipient, segments, estimate), and a success path that points you to pending messages in SMS Logs.',
            'Send Custom SMS: removed the extra browser OK/Cancel popup that blocked Send. Tick the confirm box and press Send SMS once. Inline errors replace silent alerts, and the button shows Sending… only after the request has started.',
        ],
    ],
    [
        'version' => '2.6.36',
        'date' => '1 December 2026',
        'title' => 'Missed readings by month, and no skipped months',
        'changes' => [
            'New report: Reports > Missed Readings by Month. Pick any month to see every active customer with no meter reading in it, with division, phone, address, meter, last reading and outstanding. A table shows every month, and a division breakdown shows the missed count for the chosen month.',
            'A meter cannot take a new reading while an earlier month on that meter is still missing. Enter the missing month first, back-dated, and then continue. The message names the earliest missing month.',
            'The same rule applies to the web reading form, the web bulk entry, the mobile app submit, and the mobile offline sync. Offline sync now saves readings oldest first, so a missing month and the readings after it can be sent together.',
            'Moving an existing reading to another month or meter is blocked if it would leave a month missing. Changing only the values of a reading is not affected.',
            'Mobile API: the System Billing Date (billing day, next billing date, days left) is now sent by GET /utils/billing-date and inside GET /utils/system-info. It is the same date the dashboard shows.',
            'Mobile API: new GET /meter-reading/missed-readings/summary (read and missed counts for every month) and GET /meter-reading/missed-readings (customers not read in a month, with search, division filter and paging). Readers see their own route.',
            'Mobile API: each customer on the route list and in customer details now has reading_status (missed months, and the month to enter first). A blocked submit returns error_code missed_month with the missing months. The API documentation page is updated.',
        ],
    ],
    [
        'version' => '2.6.35',
        'date' => '30 November 2026',
        'title' => 'Division list for the reader app',
        'changes' => [
            'New API: GET /api/v1/divisions returns each division with its id, short code, name, description, whether it is active, and how many customers it has. Names are sorted A to Z.',
            'The filter active=1 (the default) returns active divisions only. active=0 returns inactive divisions only, and active=all returns every division.',
            'GET /api/v1/utils/routes used to return an empty placeholder. It now returns the same list as /divisions, because routes are divisions.',
            'The mobile API documentation lists the new endpoint.',
            'Customer responses in the reader and payment API now include division_id and division (id, code, name, or null). The app matches them to /divisions by id. This covers route/today, customer details and search, meter location, QR lookup, the reader submit response, and the payment customer search, bills and history.',
        ],
    ],
    [
        'version' => '2.6.34',
        'date' => '30 November 2026',
        'title' => 'Send or resend bill and receipt SMS from the pages where you see them',
        'changes' => [
            'If a bill or receipt was made while the customer had no mobile number, no SMS was ever created for it, so adding the number later did nothing. You can now send it afterwards.',
            'Payments page and the receipt page: Receipt SMS shows Sent (with the number and time), Failed (with the reason from the SMS provider), Waiting to send, or Not sent, with a Send SMS, Resend or Send again button. The receipt page button sends in the background, so the receipt does not reload or print again.',
            'Bill Details: a new "SMS to customer" box has Bill SMS, Due reminder and Overdue alert, each with its status and button. Each receipt listed on the bill also has its Receipt SMS button.',
            'Bills list, Meter Readings list and reading page, the customer page (Meter Readings, Bills and Payments), and the Overdue report each show the SMS status with a button, so you do not have to open the SMS pages.',
            'A message already delivered is not sent twice by mistake. Send again asks you first, because it is charged again. A failed one is retried on the same message and uses the customer\'s latest number.',
            'Due reminders are only offered for bills with a balance, and overdue alerts only for overdue bills. Draft and cancelled bills send nothing. A message type turned off in SMS Templates cannot be sent.',
            'Customers with no valid mobile number show "No valid mobile number" with an Add number link. After you save a new number, the message tells you how many of their receipts have no SMS yet.',
            'Cashiers can send receipt SMS only. Bill SMS buttons are for Super Admin, Admin, Billing Officer and Staff. Every send is written to the activity log.',
        ],
    ],
    [
        'version' => '2.6.33',
        'date' => '28 November 2026',
        'title' => 'SMS cost is set in SMS Settings, with a history of changes',
        'changes' => [
            'The cost per SMS segment is now changed on the SMS Settings page by the Super Admin, not in the .env file. The .env value is only the starting rate.',
            'Every change is kept in an SMS cost history on that page with the date and time, the old and new rate, who changed it and an optional reason. It is also written to the activity log.',
            'New messages use the new rate straight away. Messages already sent keep the rate they were sent at.',
            'New report: Reports > No Phone Number lists every customer with no phone number saved, with filters, PDF and Excel export. It is the Customer Summary report with a new Phone number filter (Any, No phone number, Has a phone number).',
            'Take Payment: Outstanding shows in red and Wallet in green for each customer, and the selected customer shows their total outstanding.',
            'Bill Details > Record Payment: the Amount field starts empty instead of filling in the balance.',
            'Failed SMS: removed the fixed "account balance is too low" banner. The real reason from the SMS provider is still shown on each message.',
        ],
    ],
    [
        'version' => '2.6.32',
        'date' => '28 November 2026',
        'title' => 'New Customer Summary report with PDF and Excel export',
        'changes' => [
            'New report: Reports > Customer Summary. One row per customer with Index Number, Ref No, EPF No, Meter No, Name, Phone Number, Division, Customer type, Male / Female, usage this month, this month bill amount and total outstanding.',
            'Filters: month, search (name, ref no, EPF no, meter no, phone), division, customer type, staff group, gender, customer status, owes money or not, and used water or not. The totals above the table cover every customer the filters match.',
            'Export PDF and Export Excel give the same customers as the page, not only the 25 on screen. Excel keeps numbers as numbers so you can sort and sum them.',
            'Customers now have an optional Gender field (Male or Female) on the add and edit pages. The report shows it blank until it is filled in.',
        ],
    ],
    [
        'version' => '2.6.31',
        'date' => '27 November 2026',
        'title' => 'System Settings page redesigned',
        'changes' => [
            'Settings are grouped into sections (Meter readings, Reader mobile app, Billing & rates, Maps, Customer data) with a jump bar that follows your scroll. A header shows whether the system and the reader app are on.',
            'Each switch now shows what it is set to, what that means, and asks Yes or No before it changes. While the system is disabled the Reader app maintenance switch shows as locked.',
            'Divisions and customer types are in one panel with tabs, search, customer counts and one Add/Edit window. A wrong or duplicate Reference ID shows its message in that window and keeps what you typed.',
            'Deleting a division or customer type that customers use now says what will happen to them, including that a customer type decides the tariff a customer is billed on.',
            'The tables show 25 rows per page and stay on the same tab after a save or delete. The page also loads with fewer database queries.',
        ],
    ],
    [
        'version' => '2.6.30',
        'date' => '27 November 2026',
        'title' => 'Disabling the system also puts the reader app in maintenance',
        'changes' => [
            'When the Super Admin disables the system, the meter reader app goes into maintenance automatically. Reader sign-in still works, and reading and payment calls are refused with the maintenance message.',
            'When the system is enabled again, the reader app goes back to the state it was in before the system was disabled.',
            'While the system is disabled, the Reader app maintenance switch in Settings is locked. Turn the system on first.',
        ],
    ],
    [
        'version' => '2.6.29',
        'date' => '27 November 2026',
        'title' => 'Reading edits keep the bill chain consistent',
        'changes' => [
            'Fixed: editing a billed meter reading that has later readings could fail with "Failed to update meter reading". The activity log message was longer than its column, so the whole edit was rolled back. The log column now holds long messages.',
            'Editing a reading that is not billed yet also updates the next readings and their unpaid bills, the same as a billed reading.',
            'An edit that would change the next reading when its bill is already paid or cancelled is stopped with a message, because paid and cancelled bills cannot be changed. Nothing is saved.',
        ],
    ],
    [
        'version' => '2.6.28',
        'date' => '27 November 2026',
        'title' => 'Opening-balance bills follow meter reading changes; clearer activity logs',
        'changes' => [
            'When a billed meter reading is edited, the linked bill is recalculated even if it is an opening-balance bill. The water and fixed charges come from the tariff, and the carried-forward amount stays as it was.',
            'After a reading is saved, the message shows the bill number with its total before and after the change.',
            'Meter reading saves are logged with the old and new values, so you can see what changed.',
            'Opening an Edit page (customer, reading, bill) is logged as a view. Before, it was logged as an update, which made it look like a change had been saved.',
        ],
    ],
    [
        'version' => '2.6.27',
        'date' => '27 November 2026',
        'title' => 'Admin and Super Admin can edit a customer wallet',
        'changes' => [
            'The customer page has a new Wallet section with the balance and the latest 15 wallet entries: what happened, the amount, the note, who did it, and the receipt or bill it belongs to.',
            'Admin and Super Admin can add credit to or deduct credit from a wallet. A reason is required, a deduction cannot be more than the balance, and the change is saved as a new line in the history. Old lines are never edited.',
            'Admin wallet changes are not counted as cash received in the dashboard, collection reports, or the customer summary.',
            'Every change is saved in the Activity Logs (action Wallet adjusted, shown under Data changes) and in the monthly text file, with the balance before and after.',
            'Billing Officer, Staff, and other roles can see the wallet history on the customer page but cannot change the wallet.',
        ],
    ],
    [
        'version' => '2.6.26',
        'date' => '27 November 2026',
        'title' => 'Admins can manage Customer Divisions, Customer Types and the mobile app page',
        'changes' => [
            'Admin and Super Admin can now add, edit and delete Customer Divisions and Customer Types, and open the Download Mobile App page. Admin gets a Settings link in the System menu that shows only these sections (and Rate Management, which Admin could already open).',
            'An Admin still cannot delete a division or customer type that has customers. The other Settings (map key, reader app maintenance, readings rules, Initial Readings switch, Billing Settings, System Billing) and uploading the app stay Super Admin only.',
            'SMS Settings stays Super Admin only: hidden from every other role and blocked if someone opens the link.',
            'About Us now describes what Admin and Super Admin can open.',
        ],
    ],
    [
        'version' => '2.6.25',
        'date' => '27 November 2026',
        'title' => 'Settings switch for the Initial Readings page',
        'changes' => [
            'New switch in Settings ("Initial Readings page"): when off, the Initial Meter Readings page and its Save are closed for every user except the Super Admin, Admin included. Anyone else who opens the link gets an "Initial Readings is turned off" message.',
            'The Initial Readings menu links (desktop and mobile) and the button on Bulk Entry are hidden for them while it is off.',
            'It is on by default, so nothing changes until the Super Admin turns it off. Each change is recorded in the activity log.',
        ],
    ],
    [
        'version' => '2.6.24',
        'date' => '27 November 2026',
        'title' => 'SMS Logs keep 90 days and every SMS is saved in a monthly text file',
        'changes' => [
            'Every SMS is now also saved in a monthly text file (one file per month, for example 2026-11). The file gets a line each time a message is sent or fails, including every resend, with the phone number, customer, status, segments, cost, failure reason and the full message.',
            'The SMS Logs list now keeps the last 90 days. Older rows are removed once a day after they are safely written to the text files, which are never deleted. Download any month from the note at the top of SMS Logs.',
            'The first time the new version runs, the messages already in the list are copied into the monthly files, without the old duplicate rows.',
            'SMS Usage & Cost only counts the days still in the list; for older months use the monthly text files.',
        ],
    ],
    [
        'version' => '2.6.23',
        'date' => '27 November 2026',
        'title' => 'Activity Logs: working filters, complete coverage, safer log',
        'changes' => [
            'Fixed: the statistics cards now follow every filter (search, status, quick view). Before, they ignored some filters and disagreed with the list.',
            'Fixed: Export now downloads exactly what the filtered list shows. Before, it ignored status, search and the quick views and exported everything.',
            'Fixed: the same module no longer appears under two names ("Customer" and "Customers", "Login" and "Authentication", "Mobile api" and "Mobile app"). Old rows were merged, so the Module filter finds all of them.',
            'Fixed: "Login/Logout" and "CRUD" quick views missed most rows (mobile sign-ins, payments, readings, SMS actions). They are now "Sign-ins (web and mobile)" and "Data changes", and click again to turn off.',
            'Fixed: search also looks in the action and module; a "Date To" earlier than "Date From" now shows a message instead of an empty list; page links keep all filters.',
            'New filters: Guest / not signed in, "Hide page views and downloads", and rows per page (25, 50, 100).',
            'Fixed: every sign-in, sign-out and failed login was recorded twice. New ones are recorded once and the old duplicates are removed.',
            'Fewer duplicate rows: when a screen records a detailed entry (payment, SMS resend...), the extra generic entry is no longer added. The activity log page no longer logs its own 30-second refresh.',
            'Now recorded: scheduled and manual system tasks (monthly bills, late fees, SMS processing, backups) as user "System", password resets, SMS resend / send again / bulk resend / delete, and requests that failed early such as a missing record (404).',
            'Security: SMS and Google Maps API keys were saved in plain text inside old activity entries when those settings were saved. They are now hidden in old and new entries, and passwords, tokens and keys are never stored.',
            'Monthly text file: each line now ends with module and IP address, and a "|" inside a value can no longer shift the columns.',
        ],
    ],
    [
        'version' => '2.6.22',
        'date' => '27 November 2026',
        'title' => 'Failed SMS page with resend, easier SMS Logs, duplicate SMS log fix',
        'changes' => [
            'New SMS menu page "Failed SMS": search and filter failed messages, see why each one failed, and resend one or many (up to 50 at a time). The SMS menu shows a count of failed messages.',
            'Resend uses the customer\'s current mobile number if it was corrected after the failure, cannot send the same message twice, and stops early when the SMS account balance is empty.',
            'Delivered SMS can be sent again (SMS Logs row action and SMS details page) when a customer says it never arrived. It asks for confirmation, is logged as a new message with source "Resend", and the extra charge appears in SMS Usage & Cost.',
            'SMS Logs redesigned: status tabs with counts, one search box, quick date ranges, expandable messages, failure reason and cost per row, and a selection bar for bulk resend or delete. Results of resend and delete are now shown on screen.',
            'Fixed: every SMS was written to the log twice (once with the customer, once without), which doubled message counts and costs. New messages are logged once. Run "php artisan sms:remove-duplicate-logs --apply" once to remove the old duplicates.',
            'Fixed: the provider\'s real failure reason (for example "Account balance is not enough") is now saved instead of "Unknown error occurred".',
            'Fixed: bulk delete and the Resend button on the SMS details page returned an error.',
        ],
    ],
    [
        'version' => '2.6.21',
        'date' => '27 November 2026',
        'title' => 'SMS Usage & Cost report',
        'changes' => [
            'New SMS menu page "SMS Usage & Cost" with filters (date range, status, type, source) and day or month grouping, plus CSV export.',
            'Shows messages, segments and estimated cost; only sent messages are charged.',
            'SMS cost per segment is now set in .env as SMS_COST_PER_SEGMENT. Each SMS stores the rate it was sent at, so a rate change does not alter past costs.',
        ],
    ],
    [
        'version' => '2.6.20',
        'date' => '27 November 2026',
        'title' => 'Wallet auto-applied payments no longer show a reader as receiver',
        'changes' => [
            'Wallet credit applied automatically when a bill is created (reading submit, monthly generate) has no staff receiver.',
            'Receipts, payment pages, public SMS receipts, and collection reports show "Wallet (auto-applied)" for these payments.',
            'Activity log describes auto-applied wallet credit as triggered by the user, not as a payment recorded by them.',
        ],
    ],
    [
        'version' => '2.6.19',
        'date' => '22 November 2026',
        'title' => 'Bill due date is 14 days including issue day',
        'changes' => [
            'Due date is 14 days from bill issue including the issue day (issued 22 Nov → due 5 Dec).',
            'Applies to manual bills, monthly generation, meter-reading bills, opening balances, and SMS due dates.',
        ],
    ],
    [
        'version' => '2.6.18',
        'date' => '22 November 2026',
        'title' => 'SMS templates: English only with clear line breaks',
        'changes' => [
            'Tamil text removed from all SMS templates (new bill, maintenance, and related messages).',
            'Templates use short lines and blank-line spacing so messages are easier to read on the phone.',
        ],
    ],
    [
        'version' => '2.6.17',
        'date' => '22 November 2026',
        'title' => 'Bill PDF download and collection date-range report',
        'changes' => [
            'System bill print screen and bill detail page include Download PDF (A4 English layout via Dompdf).',
            'New Bill Collection (Range) office report filters payments by from/to dates with CSV export.',
        ],
    ],
    [
        'version' => '2.6.16',
        'date' => '21 November 2026',
        'title' => 'Fix live Meter Map height collapsing to blank',
        'changes' => [
            'Production Meter Map no longer collapses to 0px height when Vite CSS has not yet included new Tailwind size classes.',
            'Map canvas uses inline height styles so pins and tiles show on the live server the same as localhost.',
        ],
    ],
    [
        'version' => '2.6.15',
        'date' => '21 November 2026',
        'title' => 'Clearer Google Maps API key failure on Meter Map',
        'changes' => [
            'If Google rejects the Maps API key, the Meter Map shows setup steps instead of a blank grey map.',
        ],
    ],
    [
        'version' => '2.6.14',
        'date' => '21 November 2026',
        'title' => 'Meter map upgrade and Google Maps key for mobile',
        'changes' => [
            'Water Meters Map View is larger, with search by meter/owner/account.',
            'Map pins are coloured by outstanding balance; click shows meter number, owner, status, water usage, and outstanding.',
            'Mobile API returns google_maps_api_key from System Settings on login app_config, app-info, check-token, and system-info.',
            'Meter CRUD URLs use /meters/{id} (e.g. /meters/415/edit); old /water-meters links redirect.',
        ],
    ],
    [
        'version' => '2.6.13',
        'date' => '21 November 2026',
        'title' => 'Office fixes: receipts, readings, daily CSV, SMS outstanding, map key',
        'changes' => [
            'Reversed receipts no longer inflate collection cash: only living payment-linked overpayments are counted.',
            'Billed meter readings can be edited from the backend; linked unpaid bills and later readings are recalculated.',
            'Daily Collection report has a CSV export for daily receipt checks.',
            'SMS outstanding_amount / total_due now use the customer total outstanding (all open bills), not only the month bill.',
            'Google Maps API key can be stored in System Settings so the meters map renders.',
        ],
    ],
    [
        'version' => '2.6.12',
        'date' => '21 November 2026',
        'title' => 'SMS public pages, template updates, and safer opening bills',
        'changes' => [
            'Customer SMS bill, receipt, and due links use a water-themed public page with WaSSIP branding, project hotline, and olexto credits.',
            'SMS templates updated (Tamil labels on new bills; maintenance English + Tamil; Sinhala maintenance line removed).',
            'Signed SMS links accept localhost and 127.0.0.1 host differences; opening-balance bills are protected from tariff recalculate.',
            'Reports hub at /reports, safer customer contact save with empty last name, and production SQL for sms_templates bodies.',
        ],
    ],
    [
        'version' => '2.6.11',
        'date' => '21 November 2026',
        'title' => 'Full meter-reading chain sync when a bill is edited',
        'changes' => [
            'Editing previous or current reading on an unpaid bill recalculates charges and syncs the linked meter reading.',
            'Later readings and unpaid later bills on the same meter are adjusted, and the meter dial is refreshed.',
            'If the new bill total is below amount already paid, the excess is credited to the wallet; remaining due can use wallet credit.',
        ],
    ],
    [
        'version' => '2.6.10',
        'date' => '20 November 2026',
        'title' => 'Fix payment delete so bill and wallet overpayment reverse fully',
        'changes' => [
            'Deleting a payment restores the bill paid and balance, and also reverses any overpayment that was added to the customer wallet.',
            'The bill page no longer keeps showing cash received from orphan wallet overpayment rows after the payment is deleted.',
        ],
    ],
    [
        'version' => '2.6.9',
        'date' => '18 November 2026',
        'title' => 'Exact cash paid, Operations hub, and full Reports update',
        'changes' => [
            'Bills, receipts, customer pages, and payments show exact cash paid separately from wallet credit applied to the bill.',
            'Operations hub groups readings, bills, and payments for day-to-day office work.',
            'All reports use consistent cash-received and wallet overpayment totals, cleaner unit display, and overdue actions that open SMS or collect instead of stubs.',
        ],
    ],
    [
        'version' => '2.6.8',
        'date' => '16 November 2026',
        'title' => 'Auto-apply wallet when a reading bill is created',
        'changes' => [
            'When a reading bill is created from the phone, monthly generate, or a new office bill, available wallet credit is applied immediately and the wallet is reduced.',
            'The phone submit response includes paid amount, amount due, and the payment receipt so the reader can print it at once. Mobile API docs cover the new wallet and receipt fields.',
        ],
    ],
    [
        'version' => '2.6.7',
        'date' => '15 November 2026',
        'title' => 'Download reader mobile app from the office',
        'changes' => [
            'System menu includes Download Mobile App for Admin and Super Admin.',
            'Admins can download the current reader APK. Only Super Admin can upload a new APK and set its version.',
        ],
    ],
    [
        'version' => '2.6.6',
        'date' => '15 November 2026',
        'title' => 'Payment controls, receipts, SMS, and office charts',
        'changes' => [
            'Only Super Admin can edit a payment. Collect and delete stay available to the usual office roles.',
            'Payment receipts print in English, Sinhala, and Tamil. Payment date and time are stored together, and SMS is sent when a payment is created.',
            'SMS templates for bill, payment, overdue, and disconnection were refreshed. Make a payment and filter bills or payments from the customer page.',
            'Activity logs cover payment create, update, and delete, plus richer mobile login, route download, and reading upload detail. Health, token check, and sync-pending calls are no longer logged as noise.',
            'The dashboard shows monthly bills, water use, and payments charts above the next system billing date.',
        ],
    ],
    [
        'version' => '2.6.5',
        'date' => '15 November 2026',
        'title' => 'Profile photo crop, lightbox, and API photos',
        'changes' => [
            'Profile pictures are JPG or PNG only, 1:1 square, max 1 MB. Choosing a file opens a crop editor before save.',
            'Click a customer or user profile photo in the office to open it in a lightbox.',
            'The reader API returns profile_photo_url for customers and the signed-in user. Readers can upload or remove their own photo with POST /profile/photo. The Mobile API guide covers the new fields and call.',
        ],
    ],
    [
        'version' => '2.6.4',
        'date' => '14 November 2026',
        'title' => 'Meter GPS API and optional customer fields',
        'changes' => [
            'The reader API can read and update a water meter’s GPS pin, and a reading submit with GPS also saves that pin on the meter. The Mobile API guide documents the new calls.',
            'Phone Number One and Connection Date are optional when creating or editing a customer. Connection date may be left blank in the database.',
        ],
    ],
    [
        'version' => '2.6.3',
        'date' => '26 October 2026',
        'title' => 'Division other charges and profile pictures',
        'changes' => [
            'Add an other charge to every open bill this month in a chosen division. Paid bills and customers with no bill this month are skipped. The amount prints as Other charges.',
            'Office users can upload, replace, and remove a profile picture on their own profile and on the Users pages.',
        ],
    ],
    [
        'version' => '2.6.2',
        'date' => '25 October 2026',
        'title' => 'Filters on the customer and meter lists',
        'changes' => [
            'Filter customers by division, connection dates, meter, phone, wallet, and unpaid bills. Search also matches the meter number, NIC, EPF number, and address.',
            'Filter water meters by division, customer type, assignment, map location, installation dates, and whether the meter was read this month.',
        ],
    ],
    [
        'version' => '2.6.1',
        'date' => '25 October 2026',
        'title' => 'Year charts on the dashboard and customer page',
        'changes' => [
            'The dashboard charts January through December for draft, billed, and collected amounts, and for units and readings.',
            'Each customer page shows the same charts for that customer only.',
            'The mobile app version is no longer shown in the footer or on the About page.',
        ],
    ],
    [
        'version' => '2.6.0',
        'date' => '25 October 2026',
        'title' => 'Wallet payments and reader controls',
        'changes' => [
            'Take a payment from Billing: filter and search a customer, tick open bills, and record the amount. Extra cash is kept in that customer’s wallet and can pay later bills.',
            'The reader app shows the wallet and the amount still due. The wallet is not reduced until the office records the payment.',
            'Super Admin can delete a customer, meter, billed reading, paid bill, division, customer type, or guarantor even when related records remain. Other roles keep the old limits.',
            'Customer type is Staff or Non Staff. The old residential type is removed.',
            'Super Admin can put the reader app in maintenance. The office stays open, and the phone API pauses meter reading and payments while it is on.',
            'Limit each meter to one reading per month from System Settings. The switch starts off.',
            'Add a Reader Statistics report for readings, phone and office entries, faults, and route coverage.',
            'Open a customer or a bill from its name or number on lists and reports.',
            'Show 25 rows per page on office lists.',
            'Generate Bills only for meters that have a reading in that month. A missed month is not billed from an older reading.',
        ],
    ],
    [
        'version' => '2.5.1',
        'date' => '23 October 2026',
        'title' => 'Keep the system out of search',
        'changes' => [
            'Ask search engines not to index the billing system, including bills, receipts, and customer links.',
        ],
    ],
    [
        'version' => '2.5.0',
        'date' => '23 October 2026',
        'title' => 'SMS templates, links, and logs',
        'changes' => [
            'Send bill, payment, overdue, and disconnection SMS with a signed link to that customer’s bill or receipt.',
            'Manage SMS templates, send a custom message to divisions or customers, and review the full SMS log.',
            'Split the main menu into a brand bar and a shorter menu bar, with Customers, Meters, Billing, Reports, SMS, and System in their own submenus.',
            'Set the water tariff for Staff and Non Staff in every division: LKR 200 fixed, then 0, 12, 18, 25, 35, and 40 per unit.',
            'Save the Google Maps API key from System Settings. The meter map uses that key.',
            'Describe the office features, the tariff, and the current version on the About page.',
            'Add a Super Admin level for settings, SMS settings, system on/off, the mobile API, and deleting an administrator. Admin keeps the rest of the office.',
            'Show the profile forms, open New Bill, add a monthly consumption chart on each meter, and add a financial summary on each customer.',
            'On New Bill, select the customer’s meter and previous reading, then show the unit breakdown, damage charge, and total.',
            'Record every mobile API action for each user, with the date and time.',
            'Keep activity logs in the database for 90 days and save each month as a text file.',
            'Ask Yes or No before saving an edit or deleting a record.',
            'Open Edit Bill with the bill’s current readings, charges, and total.',
        ],
    ],
    [
        'version' => '2.4.0',
        'date' => '23 October 2026',
        'title' => 'Customer details and footer',
        'changes' => [
            'Show each customer’s name once on the details page, and stop repeating the title on the customer list.',
            'Show the current system version in the footer, with a link to this changelog.',
        ],
    ],
    [
        'version' => '2.3.0',
        'date' => '23 October 2026',
        'title' => 'Opening bill amounts',
        'changes' => [
            'Enter each customer’s starting bill amount beside the opening dial on the Initial Readings page.',
            'The amount is saved as one opening bill. A blank cell is left as it is, and no SMS is sent.',
        ],
    ],
    [
        'version' => '2.2.0',
        'date' => '23 October 2026',
        'title' => 'Initial meter readings',
        'changes' => [
            'Enter each meter’s opening dial on one Initial Readings page, linked from Bulk Meter Reading Entry.',
            'Save only the rows you fill in. A blank row is left as it is, and no bill is created.',
            'Count every active, suspended, and inactive customer on the customer list, not only the page on screen.',
        ],
    ],
    [
        'version' => '2.1.0',
        'date' => '19 October 2026',
        'title' => 'Office billing, routes, and access',
        'changes' => [
            'Assign divisions or customers to each meter reader, and report who finished or missed the route.',
            'Disconnect and reconnect a customer, with the date, reason, and staff member recorded.',
            'Price office bills and monthly bills with the customer’s own tariff, including the fixed charge. Unpaid bills can be recalculated.',
            'Store each payment as its own receipt, with daily collection, monthly collection, collection efficiency, and age analysis.',
            'Add Billing Officer and Cashier roles, and limit each role to its own screens.',
            'Send bulk SMS, a bill-generated message, and a reconnection message.',
            'Print the Dunsinane bill in English, Tamil, or both, including a narrow thermal layout.',
            'Show billed value, collection percentage, and disconnected connections on the dashboard.',
            'Add the customer register, contacts, new connections, meter faults, usage alerts, and billing summary.',
            'Show every clock and recorded time in 12-hour format with AM/PM.',
        ],
    ],
    [
        'version' => '2.0.0',
        'date' => '18 October 2026',
        'title' => 'AquaBill release',
        'changes' => [
            'Rebrand the office system to AquaBill by olexto.',
            'Generate a QR image for every meter, link it to the customer, and add a button to rebuild it.',
            'Charge the fixed amount on every bill and replace the unit slabs.',
            'Send tariff slabs and a quote to the meter-reader phone, and create the bill on this system when a reading is submitted.',
            'Add the mobile API guide for administrators.',
            'Use Sri Lanka time and full-width pages.',
        ],
    ],
    [
        'version' => '1.0.0',
        'date' => '7 July 2025',
        'title' => 'First release',
        'changes' => [
            'Customers, guarantors, divisions, and customer types.',
            'Water meters, meter readings, and bills.',
            'Users with Admin, Manager, Staff, and Meter Reader roles.',
            'SMS notices, activity logs, and system settings.',
        ],
    ],
];
