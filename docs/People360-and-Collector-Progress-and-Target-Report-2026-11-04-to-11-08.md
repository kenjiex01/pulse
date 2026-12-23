# Weekly Progress Report & Targets

**Progress Period:** October 26 – November 3, 2026  
**Targets Period:** November 4 – November 8, 2026  
**Apps covered:** People360 (school payroll & timekeeping desktop app) and Pulse Biometric Collector (campus time clock helper)

---

## In plain words

**Last week through today** we shipped **People360 1.0.40, 1.0.41, and 1.0.42**. HR can **add a loan deduction inside a payroll batch** and see it in **loan payment history**. The **Edit Loan balance** now matches the loans list after payroll has already deducted a payment. **Disputes** can recover **overpaid days** and **overpaid overtime**. If someone is **late for more than half the shift**, the day is a **half-day absence** (full Basic Income, then a half-day Absences deduction — not a late deduction). **Use Payroll Calendar Days** pays the full basic and deducts absences, late, and undertime from that cutoff’s working days; **rest days are not absences**. **Attendance Report** follows the ARO workbook. **Company memos and letters** (Absences & Tardiness, attendance pattern, company property, PhilHealth, and Letters 1–5) follow the Word samples in preview and in the PDF. **Pulse Collector 1.0.6** downloads a DTR time sheet.

**The rest of this week** is for HR to **compare those memos and letters with the Word files**, then a **desktop build** that includes them. Still open from last week: a **chairman payroll batch with no deductions**, and **one punch only** (or time in with no time out) counted as **absent**. The Attendance Report still needs the rule that **daily rate uses days the person actually came in**, not the salary “days per period.”

---

## What we finished (October 26 – November 3)

### People360 — Loans

**Loans tab on the payroll batch**  
On an employee in the batch, HR can add a loan deduction (payment, and a penalty if needed). It shows in that employee’s loan payment history, lowers the balance, and is included in net pay. Reprocessing does not create a second line for the same loan. Only lines HR added can be edited or deleted.

**Loan balance on Edit Loan**  
The balance on Edit Loan now includes amounts already deducted in payroll, so it matches the loans list. A save that would make the balance negative is rejected.

### People360 — Payroll disputes

**Overpaid days and overpaid overtime**  
HR can file **Over Payment - Days** and **Over Payment - Overtime** for a date that was already paid, one employee at a time or by upload. On process, these become deductions in the current batch (not extra income). The same day cannot be both unpaid and overpaid for the same kind of pay.

### People360 — Late that is really a half-day absence

**More than half a shift late**  
If lateness is more than half the scheduled work time, the day is **Half-day Absent**. Basic Income stays a full day. An **Absences** line of **half a day** is deducted. There is no separate late deduction for that day. On the attendance view, Late shows **Absent**.

### People360 — Pay from the payroll calendar

**Use Payroll Calendar Days**  
When this is checked on the salary, Basic Income on the payroll stays the full amount. Absences, late, and undertime are deductions, using the working days in that payroll calendar. Rest days from the employee’s timekeeping setup are not treated as absences, even with no punch. The hourly rate shown on the salary screen is Basic ÷ (Days Per Period ÷ 2) ÷ Hours Per Day (for example 13,000 ÷ 13 ÷ 8 = 125).

### People360 — Attendance Report

**Excel in the ARO layout**  
Timekeeping reports can generate an **Attendance Report** for selected employees and dates. Each person gets a worksheet. Each month shows tardiness, absent or half-day, and minutes late, with remarks for absence, holiday, and rest day.

### People360 — Memos and letters

**Layouts matched to the Word samples**  
Preview and the PDF attachment use the same layout.

- **Internal Memo — Absences & Tardiness** — logo beside the school name, memorandum header, Section 8 and Section 23. The table no longer covers the paragraph under it.
- **Internal Memo — Attendance Pattern** and **Internal Memo — Company Property** — same memorandum header. Company Property includes the Section 19 table.
- **Internal Memo — PhilHealth Number** — its own header, columns, and signature lines.
- **Letters 1–5** — logo beside the school name, control number on the right, Via LBC (Letter 1) or Via Registered Mail (Letters 2–5), then the employee.

These layouts are in the app for preview. They are **not yet in a desktop installer** (the latest installer is **1.0.42**, built before the letter layouts).

### People360 — Desktop releases

**1.0.40, 1.0.41, and 1.0.42**  
Paired Mac and Windows installers, with automatic update. **1.0.41** includes calendar-day pay. **1.0.42** includes the loan balance that matches the loans list.

### Pulse Biometric Collector — 1.0.6

**DTR download**  
Download DTR is an Excel time sheet: school header, date range, employee name, In/Out pairs through 6, and hours columns. One employee is one file; several employees come as a zip. Released as Pulse Collector **1.0.6**.

---

## What we plan the rest of this week (November 4 – November 8)

### People360 — Memos and letters

1. **HR check:** open Document Preview for Absences & Tardiness, Attendance Pattern, Company Property, PhilHealth, and Letters 1–5, and compare each with the Word sample (logo, header, and body).  
2. **Send only after that check** looks right.  
3. **Desktop build** that includes these layouts, for Mac and Windows, after HR accepts the preview.

### People360 — Still open from last week

4. **Chairman batch:** a special payroll batch for the chairman where statutory and other deductions are not applied, unless HR adds a line.  
5. **Incomplete logs:** if there is only one punch, or a time in and no time out, mark the day **absent** (not late).  
6. **Attendance Report daily rate:** for that report, daily rate = salary basis ÷ days the employee actually came in during the period, not the “days per period” on the salary setup. Compare one campus file with the ARO workbook before rollout.

### People360 — Rollout

7. **Update campuses** that are still behind **1.0.42**.  
8. **Fix issues HR reports** from loans, half-day absence, calendar-day pay, and the new memos.

### Pulse Biometric Collector

9. **Roll out Pulse 1.0.6** and confirm DTR download.

---

*Report date: 3 November 2026 · Technical detail: `pulse/docs/changelog/` and `biometric-collector/docs/changelog/`.*
