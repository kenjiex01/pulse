# Weekly Progress Report & Targets

**Progress Period:** November 24 – November 30, 2026  
**Targets Period:** December 1 – December 7, 2026  
**Apps covered:** People360 (school payroll & timekeeping desktop app) and Pulse Biometric Collector (campus time clock helper)

---

## In plain words

**Since the last report** we shipped **People360 1.0.55 through 1.0.58**. Payroll fixes landed for **holiday pay** (legal vs special, hours on worked days), **late and undertime** on faculty and staff batches (late shown on Net Pay without deducting twice), and **batch delete** for non-posted payroll batches. HR can **pull Employee Requests** from Skolaris, review them on a new list, and have **approved requests affect payroll** when a batch is processed. **Teaching loads** now come from the same data as the Skolaris Employee Attendance page. We added a **13th Month** pay type on the payroll calendar: HR picks **posted** batches and each employee gets gross on those batches **divided by 12**. **Approve from ISKOLARIS** now finds profile updates that were hidden behind newer document rows (for example contact and emergency fields).

**Pulse Biometric Collector** had **no new release** in the progress week; campuses should stay on **1.0.10**.

**This week** we plan **campus rollout of 1.0.58**, a **pilot 13th month batch**, verification of **employee-request payroll**, and finishing items still open (chairman batch, Attendance Report daily rate, allowance checks, Collector 1.0.10 where not installed).

---

## What we finished (November 24 – November 30)

### People360 — Updates

**People360 1.0.55 – 1.0.58**  
Mac and Windows installers built and published for automatic update. **1.0.55–1.0.56** improved the Windows setup when an old version cannot uninstall cleanly. Campuses on auto-update receive **1.0.58** without a manual installer when the app is left open.

### People360 — Payroll processing

**Holiday and basic pay**  
Worked **legal** holidays pay the day and the hours. **Special** holidays post basic as **Holiday Pay** where configured. **Undertime** follows clock minutes; **late** is reflected in basic once and still appears on Net Pay for visibility without a second deduction.

**Batch list**  
**Delete** on each payroll batch row for batches that are not posted (pending, locked, or processed).

**Net Pay display**  
Late/undertime lines on employee detail stay visible; totals no longer double-count attendance deductions against Net Pay.

### People360 — HR Employee Request

**Pull from Skolaris**  
New Human Resource submodule lists approved requests with People360 employee numbers, job-order schedule fields, and overtime/approval behavior aligned with campus rules.

**Payroll inclusion**  
Approved requests (job order outside period, amendments, leave, return-to-work) apply on process/reprocess once per effect; they do not pay again on later batches.

### People360 — Timekeeping / faculty loads

**Teaching load pull**  
Faculty loads are built from Skolaris **timekeeping employee attendance** (schedule windows), not legacy daily-load fallbacks. Employee Load on the profile uses the same pulled data.

### People360 — 13th month pay

**Payroll calendar**  
New **13th Month** tab next to Daily, Weekly, Semi-Monthly, and Monthly.

**Payroll batch**  
Create batch requires choosing **posted** source batches only; process computes **gross ÷ 12** per employee as **13th Month Pay** income.

### People360 — Employee profile / Skolaris sync

**Approve from ISKOLARIS**  
When the pending feed is full of document verification rows, People360 loads the full pending list per employee so older **contact and address** updates (for example home phone and emergency contact) appear for approval.

**Length of service**  
Shown on the employee list and Employee credentials report.

### People360 — Shipped earlier in the week (1.0.53–1.0.54 carry-over)

Faculty memo/load rules, legal-only unworked HOLI, faculty basic from teaching loads only, **Net Pay** column on batch employees, and **employment-type** government deduction toggle remain in the field on **1.0.54+**.

### Pulse Biometric Collector

No new version November 24–30. **1.0.10** remains current (departments, DTR filter by department, weekday on DTR export, template download).

---

## What we plan this week (December 1 – December 7)

### People360 — Rollout

1. **Roll out People360 1.0.58** (or let auto-update reach **1.0.55+**). Confirm holiday/late/net pay on a sample batch, **Employee Request** list, and **Approve from ISKOLARIS** refresh for employees with pending contact fields.  
2. **13th month pilot:** create a **13th Month** pay period, select posted source batches for calendar year 2026, process one batch, and HR validates amounts against manual worksheets.  
3. **Employee Request payroll:** approve requests in Skolaris, pull into People360, process a batch that should pick up unpaid job order / amendment lines once.

### People360 — Still open (from prior weeks)

4. **Chairman batch:** payroll for the chairman **without** statutory and other auto deductions unless HR adds lines manually.  
5. **Attendance Report daily rate:** daily rate = salary basis ÷ **days the employee actually came in** during the period; validate one campus file against the ARO workbook.  
6. **Allowance and consultation:** run one faculty allowance period and one staff allowance period; confirm **ALWD** matches HR expectations.

### People360 — Support

7. **Faculty payroll:** re-process batches after **1.0.54+** where teaching load or holiday lines still look wrong on campus samples.  
8. **Fix campus issues** on employee requests, 13th month setup, ISKOLARIS approve list, and employment-type government deductions.

### Pulse Biometric Collector

9. **Roll out Pulse Collector 1.0.10** where not yet updated. Confirm departments, DTR filter by department, and template download.  
10. **Fix campus feedback** on DTR header, weekday column, and department upload.

---

*Report date: 1 December 2026 · Technical detail: `pulse/docs/changelog/` and `biometric-collector/docs/changelog/`.*