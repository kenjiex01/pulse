# Weekly Progress Report & Targets

**Progress Period:** November 4 – November 11, 2026  
**Targets Period:** November 12 – November 15, 2026  
**Apps covered:** People360 (school payroll & timekeeping desktop app) and Pulse Biometric Collector (campus time clock helper)

---

## In plain words

**Since the last report** we shipped **People360 1.0.43**, which opens faster. Company memos and letters now keep the school name on one line, with **V.V. Soliven Avenue II, Cainta, Rizal** centered under it. The PDF that arrives by email matches the on-screen preview. **People360 1.0.44** includes that header and replaces older company documents with the nine current memos and letters. The Mac and Windows installers are ready on this computer. **Automatic update for 1.0.44 is not live yet**, so other PCs stay on **1.0.43** until that upload is finished. **Pulse Collector 1.0.7 through 1.0.10** are published: each campus can fill its own DTR header, the time sheet shows the weekday, and departments can be assigned, filtered, and uploaded. Download template no longer freezes the screen.

**The rest of this week** is to publish **People360 1.0.44** so campuses receive the letterhead, and to roll out **Pulse Collector 1.0.10**. Still open: a **chairman payroll batch with no deductions**, **one punch only** (or time in with no time out) counted as **absent**, and the Attendance Report rule that **daily rate uses days the person actually came in**.

---

## What we finished (November 4 – November 11)

### People360 — Faster open

**People360 1.0.43**  
The window no longer waits while the app rebuilds itself every time it opens. This version is available for automatic update.

### People360 — Company memos and letters

**Header matches the preview and the email**  
The school name and the Cainta address no longer sit on top of the logo. The name stays on one line. The address is centered under it in the preview and in the PDF that is emailed. This covers Absences & Tardiness, attendance, company property, PhilHealth, and Letters 1–5. Sample PDFs were sent so HR can compare them with the Word files.

**Nine current documents on the next update**  
When a campus installs the update, other company documents are removed and these nine templates are loaded: Absences & Tardiness, Attendance, Company Property, PhilHealth, and Letters 1–5. A document that was already sent stays hidden so its send history remains.

**People360 1.0.44**  
Mac and Windows installers are built on this computer. Automatic update is not finished, so campuses do not receive 1.0.44 by themselves yet.

### Pulse Biometric Collector

**1.0.7 — Campus DTR header**  
Each campus can type its own address, contact number, email, and website. Those lines print on the downloaded time sheet. A blank field stays blank. Download still works, and the screen reminds which lines are empty.

**1.0.8 — Weekday on the time sheet**  
Each date has the day beside it, such as Monday.

**1.0.9 — Departments**  
There is a Departments screen for adding, renaming, and removing names. A department that is already assigned to someone cannot be removed. Adding a user requires a department. Download template already lists each User ID and name; the campus fills only the Department column and uploads it. A blank cell is skipped. An unknown department name is rejected. A different name replaces the saved one, and the previous department and the new one are recorded. Device users and Download DTR can be filtered by department.

**1.0.10 — Clearer upload, download no longer stuck**  
Download template saves the file and the waiting screen goes away. Choose File sits inside the Upload department box, separate from Download template. This version is published for automatic update.

---

## What we plan the rest of this week (November 12 – November 15)

### People360 — Company documents

1. **Publish People360 1.0.44** so campuses receive the centered letterhead and the nine memos and letters by automatic update.  
2. **HR check:** compare the emailed PDFs with the Word samples and report anything that is still off.

### People360 — Still open

3. **Chairman batch:** a special payroll batch for the chairman where statutory and other deductions are not applied, unless HR adds a line.  
4. **Incomplete logs:** if there is only one punch, or a time in and no time out, mark the day **absent** (not late).  
5. **Attendance Report daily rate:** daily rate = salary basis ÷ days the employee actually came in during the period, not the “days per period” on the salary setup. Compare one campus file with the ARO workbook before rollout.

### People360 — Rollout

6. **Update campuses** that are still behind **1.0.43**. Move them to **1.0.44** once automatic update is live.  
7. **Fix issues HR reports** from the new memos, the letterhead, loans, half-day absence, and calendar-day pay.

### Pulse Biometric Collector

8. **Roll out Pulse Collector 1.0.10.** Leave the app open until it restarts by itself. Confirm departments, the DTR department filter, and Download template.  
9. **Fix issues campuses report** from the DTR header, the weekday column, and department upload.

---

*Report date: 11 November 2026 · Technical detail: `pulse/docs/changelog/` and `biometric-collector/docs/changelog/`.*
