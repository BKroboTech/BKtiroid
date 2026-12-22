# BKtiroid · User guide

[Türkçe](USER_GUIDE.md) · **English** · [Deutsch](USER_GUIDE.de.md)

> BKtiroid gives no medical advice, never suggests a dose and does not interpret lab results.
> Dose and treatment decisions belong to your doctor.

---

## 1. Add it to your phone like an app

**iPhone / iPad (Safari):**
1. Open the address in **Safari** and sign in.
2. Tap the share button (square with an arrow) at the bottom.
3. Choose **Add to Home Screen**, then **Add**.
4. From now on open BKtiroid from the home screen icon. Notifications only work in the app opened this way (iOS 16.4 or newer).

**Android (Chrome):**
1. Open the address in Chrome and sign in.
2. In the ⋮ menu, choose **Install app** or **Add to Home screen**.
3. A long press on the icon shows Today / Calendar / Lab tests / Doctor shortcuts.

The first sign-in asks for the password; the device is remembered and later visits only need the 4-digit PIN.
Remembered devices are listed in Settings › Security, where you can forget any device you do not recognise.

## 2. Medication, tablets and dose plan

**Getting started** on the Today screen takes you through it (later: Settings › My medication):

1. **Choose the medication** — Euthyrox and Levotiron are listed; otherwise use **Not in the list, add manually**
   and type the name and tablet strengths. A strength that is not listed (e.g. 88 mcg) can be added too.
2. **Tick the tablets you have** — e.g. 100 and 25 mcg. Only these appear on the main screen.
3. **Enter the daily dose** — the dose your doctor set, with how many of which tablet you take
   (e.g. 125 mcg = 1 × 100 + 1 × 25). Alternating doses on alternate days are possible.

When the dose changes, enter the new plan **with its start date**; earlier days keep being judged by the earlier dose,
and the changes show in the timeline, the calendar and the doctor report.

## 3. Today screen and logging a dose

- **Taken** logs all of the morning's tablets with one tap; you can also tap the tablets one by one.
- The time is "now" by default; change it with **Edit time** (future times are not allowed).
- Logging the same tablet twice, or going above the target dose, asks you to **confirm**.
- Remove a wrong entry right away with **Undo**, or later from the calendar.
- The **streak** at the top shows for how many days in a row you took the target dose.
- With the **breakfast timer** on, the time left until breakfast appears after the first entry, with a notification when it ends.

## 4. Reminders and notifications

Settings › **Reminders and notifications**:

1. Tap **Turn on notifications here** and allow them. This is done once per device.
2. Choose the reminder time, the final alert time, the snooze length and the breakfast wait.
3. Try it with **Send a test notification**.

Without a dose entry that day you get a notification at the reminder time, and again at the final alert time.
Notifications are sent by the scheduled task on the server and can be a few minutes late (at most ~15 min).
If you denied the permission, turn it on again in the phone or browser settings.

## 5. Spoken final alert with iPhone Shortcuts

Web notifications can stay silent; on iPhone you can set up a **Shortcuts** automation for the final alert.
Every day at your final alert time the phone asks BKtiroid "was today's dose logged?" and speaks a warning if not.
For this the app creates a personal status URL that only tells whether today's dose was taken; it contains no personal data.

Setup takes about 5 minutes. Action names can differ slightly between iOS versions.

**Get the status URL**

1. BKtiroid › Settings › Reminders and notifications › **Create status URL** › **Copy**.
   It is shown only once; if you lose it, use **Create a new one**.

**Build the automation** (Shortcuts app)

2. **Automation** tab › **+** › **Time of Day**. Time: your final alert time · **Daily** · **Run Immediately** · **Notify When Run** off.
   **Next** › **New Blank Automation**.
3. Add **Get Contents of URL** from the search field at the bottom. Tap the blue **URL** and paste the status URL.
4. Add **Get Dictionary Value**. Tap the blue **Key** and type `taken`.
5. Add **If**. Tap the orange **Dictionary Value** in the condition › **Type** › **Boolean**.
   Set the condition to **is** and the value to **No** (False). No extra conditions are needed.
6. Add **Set Volume** (e.g. 100 %) and **Speak Text**. New actions are added at the bottom:
   press and hold each one and drag it between **If** and **Otherwise** (it appears indented).
7. Tap the orange variable that Speak Text filled in automatically and remove it (**Clear Variable** / delete).
   Type plain text instead, e.g. `You have not taken your medication yet! ... You have not taken your medication yet!`

Result:

```
Get Contents of URL    (https://…/api/shortcut/status?t=…)
Get Dictionary Value   taken
If  Dictionary Value  is  No
      Set Volume        100 %
      Speak Text        You have not taken your medication yet! …
Otherwise
End If
```

**Test it** with **▶** at the bottom. With no dose logged today the phone speaks; otherwise it stays silent.
If iOS asks for permission to connect, choose **Always Allow**.

**Tips**

- Do not use **Rename** on the orange variables; it changes only the name, not the value.
- No sound or very quiet: check **Set Volume**; if the phone is connected to Bluetooth headphones, a watch or a car, the sound goes there.
- **Speak Text** uses the media volume, so it is usually audible in silent mode and with Focus / Do Not Disturb on.
  Try it once with **▶** while your phone is in silent mode.
- No alert if the phone is off or offline.
- If the URL leaks, use **Create a new one** to invalidate the old one and update it in Shortcuts.

## 6. Calendar and history

The **Calendar** colours every day: full dose, different dose, skipped, not taken yet, or not tracked (days before the plan started).
Tap a day to see its entries, add a missed day afterwards or correct it.
The month summary shows the adherence percentage and missed days.

## 7. Box and supply

Settings › **Box and supply**:

- **Tablets in the box** — count the tablets left for each strength once, and set a warning limit.
  From then on every dose entry is taken off the stock; when the count reaches the limit, a warning appears on the Today screen.
- **Add supply** — enter boxes you bought (count, date, optional pharmacy and price); they are added to the stock.
- **Prescription report** — enter its start and end date; a "renew your prescription" warning appears the chosen number of days before it ends.

## 8. Lab tests and documents

On the **Lab tests** tab:

1. **Add lab result › Manual entry**: date, laboratory and one or more values (TSH, FT4, FT3, Tg, Anti-Tg,
   calcium, PTH, vitamin D …). Pick the unit; enter the reference low/high from the lab sheet.
   Results like `<0.2` are typed with a leading `<` or `>`.
2. **Attach the result document**: PDF or photo (up to 10 MB). Documents are stored only on your server.
3. Each test has a **chart**: the light band is the latest reference range, the strip below shows the dose in that period.
   Values entered in different units are converted to one unit in the chart.

"Out of range" only refers to the reference range **you entered**; the app does not interpret results.
Weight is tracked on the same screen. Lab and doctor appointment reminders are in Settings › Lab tests and appointments.

## 9. Doctor page, PDF and share link

The **Doctor** tab is a one-page summary to show at check-ups: current dose, dose changes,
adherence, latest lab results and weight trend.

- **Get a PDF report** — choose a date range (up to 366 days) and the report language, then download the PDF.
  On iPhone, send the opened PDF via WhatsApp or e-mail from the share menu.
- **Share with your doctor** — creates a time-limited, read-only link. The link needs no PIN, opens only the doctor view
  and gives no access to the rest of the app. It is shown only once; you see how often it was opened
  and can close it at any time with **Cancel**. An expired link stops working by itself.

## 10. Backup, restore and Excel

Settings › **Backup**:

- **Download full backup** — all data and documents as one ZIP file. This file is **not encrypted**
  and contains health data; keep it somewhere safe.
- **Export to Excel (CSV)** — dose entries, lab results, weight and supplies as separate CSV files.
  For viewing only; it cannot be restored.
- **Monthly e-mail backup** — first **set a backup password** (different from your sign-in password; write it down).
  On the 1st of each month the previous month's PDF report and a full backup arrive by e-mail in an AES-256 encrypted ZIP.
  Windows' built-in tool cannot open it; use a program such as 7-Zip. The Files app on iPhone can open it.
  If the server cannot create encrypted ZIPs, health data is never sent unencrypted and no monthly backup goes out.
- **Restore from backup** — choose a full or monthly backup ZIP (the monthly one needs the backup password).
  Restoring puts the backup's data **in place of all current data**; your password, PIN and devices are kept.
  Before restoring, the current data is saved automatically to a safety backup on the server.

## 11. Language, time zone, theme and security

- **Top bar** (Today, Calendar, Lab tests, Doctor): language picker (TR/EN/DE) and theme buttons (🖥 System · ☀ Light · 🌙 Dark) at the top right, with a **⚙ Settings** button below. The theme changes instantly and applies on all your devices.
- **Language and region** (Settings): Türkçe, English, Deutsch and the time zone. "Days" are counted in this time zone.
- **Appearance** (Settings): Automatic (follows the phone), Light, Dark.
- **Security** (Settings › Security): change password and PIN, remembered devices. Changing the password forgets
  all remembered devices except this one.
- Without internet the app shows a "You are offline" page; since records live on the server, nothing can be logged offline.
