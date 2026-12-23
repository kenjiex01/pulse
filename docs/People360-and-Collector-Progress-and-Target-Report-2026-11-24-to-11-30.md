# Weekly Progress Report & Targets

**Progress Period:** November 17 – November 23, 2026  
**Targets Period:** November 24 – November 30, 2026  
**Apps covered:** People360 (school payroll & timekeeping desktop app) and Pulse Biometric Collector (campus time clock helper)

---

## In plain words

**Since the last report** we shipped **People360 1.0.50 through 1.0.52**. HR can keep **standing deductions** on an employee file and have them taken in payroll only when that deduction type is checked on the pay period. **Late Details** on a batch now explains **break late** separately from time-in late and lists the punch logs HR expects. **Memos** are faster to use: search filters the list you already loaded; **Apply Filters** runs in one pass; preview matches **company letterhead**; **Memo Setup** can set the **next control number**; **Sent memos** lists everything already mailed with preview and search.

At the **start of this target week** we also published **1.0.53** and **1.0.54** (automatic update): faculty **memo and load** rules (late per class, absent only when the whole day has no clock, legal-holiday pay only on **legal** holidays), **faculty basic pay from teaching loads only** (no basic from time logs when there is no load), **Net Pay** on the batch employee list, and an **employment-type** switch for **government deductions**.

**Pulse Biometric Collector** had **no new release** in the progress week; campuses should stay on **1.0.10** (departments, DTR filter by department, weekday column, template download).

**This week** we plan **campus rollout of 1.0.53 / 1.0.54**, **re-process faculty batches** where basic was wrong without loads, finish items still open from last week (chairman batch, Attendance Report daily rate, allowance checks), and **Collector 1.0.10** where not yet installed.

---

## What we finished (November 17 – November 23)

### People360 — Updates

**People360 1.0.50 – 1.0.52**  
Mac and Windows installers built and published for automatic update. Campuses that leave the app open receive these versions without a manual installer.

### People360 — Employee profile

**Deductions tab**  
HR can add standing deductions (not loans) with date, amount, amortization, and interest. Payroll takes the scheduled amortization only when that deduction type is included on the pay period and the deduction is still active. Government premiums and attendance deductions (late, undertime, absence, allowance deduction) cannot be added here.

### People360 — Payroll batch attendance

**Late Details**  
The modal shows whether minutes are **break late**, **time-in late**, or both. Break late lists Out → In punches, allowed break, and actual break using the **same minutes shown on screen** (seconds dropped so 12:05–12:53 counts as 48 minutes, not 47).

### People360 — Timekeeping memos and company documents

**Memo list performance**  
Search, page size, and paging work on the employees already loaded. Only **Apply Filters** hits the database again, with lighter counts for the first load.

**Memo preview**  
Preview and PDF use the same **ICCT memorandum letterhead** as Company Documents and emailed PDFs.

**Control numbers**  
Memo Setup can set the **next control number**. Numbers already used on a sent memo cannot be saved again. One company-document send to several employees uses **one** control number for the whole send.

**Sent memos tab**  
Lists all sent memos (including company-document memo sends) with filters and preview of what was actually sent.

### People360 — Shipped at week boundary (rollout this target week)

These went live on the update feed just after the progress week; campuses should pick them up with **1.0.53** and **1.0.54**:

- Faculty **late** and **absent** rules aligned with teaching loads and day-level Time In/Out.  
- **Unworked holiday (HOLI)** pay only on **legal** holidays, not special holidays.  
- Faculty **basic income from class schedules only** on faculty cutoffs (zero basic when no teaching load).  
- **Net Pay** column on the payroll batch employee list.  
- **Deduct government deductions** checkbox per employment type (upload and HR Setup).

### Pulse Biometric Collector

No new version November 17–23. **1.0.10** remains current (departments, user/DTR filter by department, weekday on DTR export, fixed template download).

---

## What we plan this week (November 24 – November 30)

### People360 — Rollout

1. **Roll out People360 1.0.54** (or let auto-update reach **1.0.53+**) on campus PCs. Confirm memo sent tab, batch **Net Pay**, and faculty batch re-process where HR reported basic without loads.  
2. **HR check:** send test memos and company documents; confirm control numbers and letterhead on preview and PDF.

### People360 — Still open (from prior weeks)

3. **Chairman batch:** payroll for the chairman **without** statutory and other auto deductions unless HR adds lines manually.  
4. **Attendance Report daily rate:** daily rate = salary basis ÷ **days the employee actually came in** during the period; validate one campus file against the ARO workbook.  
5. **Allowance and consultation:** run one faculty allowance period and one staff allowance period; confirm **ALWD** matches HR expectations.

### People360 — Support

6. **Faculty payroll:** re-process faculty batches after **1.0.54** where employees had **no teaching load** but still received basic from time logs.  
7. **Fix campus issues** on employee deductions, memos, break late, and government deduction toggles on employment type.

### Pulse Biometric Collector

8. **Roll out Pulse Collector 1.0.10** where not yet updated. Confirm departments, DTR filter by department, and template download.  
9. **Fix campus feedback** on DTR header, weekday column, and department upload.

---

*Report date: 25 November 2026 · Technical detail: `pulse/docs/changelog/` and `biometric-collector/docs/changelog/`.*