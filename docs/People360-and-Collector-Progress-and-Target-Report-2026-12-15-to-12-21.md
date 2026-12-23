# Weekly Progress Report & Targets

**Progress Period:** December 8 – December 14, 2026  
**Targets Period:** December 15 – December 21, 2026  
**Apps covered:** People360 (school payroll & timekeeping desktop app) and Pulse Biometric Collector (campus time clock helper)

---

## In plain words

**Since the last report** we shipped **People360 1.0.60 through 1.0.62**, fixed **ISKOLARIS Approve all** so bulk profile sync no longer times out, and hardened **database restore** when employee phone numbers are long. We corrected **13th month** so **holiday pay does not count** toward the ÷12 amount, added the **Perfect Attendance** report (monthly 1/0 grid plus a PDF list per month), and built **Special payroll** for **leave credits** (leave days × daily rate as Basic Income, employees with at least 1 year of service). **1.0.62** is the latest installer; it has the phone fix and Approve all improvements but **not yet** the holiday-pay rule, Perfect Attendance, or Special payroll — those are queued for the **next** desktop build.

**Pulse Biometric Collector** had **no new release** in the progress week; campuses should stay on **1.0.10**.

**Next week** we plan **1.0.63** with the new reports and payroll features, **rollout of 1.0.62** where campuses still need Approve all and restore fixes, **Skolaris server update** for faster Approve all, **13th month** and **Special leave** pilots with HR, and carry-forward payroll and support items.

---

## What we finished (December 8 – December 14)

### People360 — Desktop releases

**People360 1.0.60**  
Shipped ISKOLARIS Approve all batching and Employee Request pull hardening from the prior week.

**People360 1.0.61**  
Shipped the improved Approve all flow (profile fields only, smaller batches, clearer errors).

**People360 1.0.62**  
Mac and Windows installers built and published (`People360-1.0.62-arm64.dmg`, `People360-1.0.62-setup.exe`). Includes wider employee phone columns so restoring a desktop backup does not fail on long numbers.

### People360 — ISKOLARIS Approve all

**Bulk approve reliability**  
Approve all no longer sends one mark-applied call per employee. People360 marks only fields that were saved, in batches. A failed ISKOLARIS confirmation no longer wipes the whole action as “Server Error.” Skolaris has a bulk mark-applied API for one-file sync; **that server change must be deployed** on the live ISKOLARIS host for maximum speed.

### People360 — 13th month pay

**Holiday pay excluded**  
13th month is still gross from selected **posted** batches ÷ 12, but **Holiday Pay** lines (including pay for working on a holiday) are left out. Overtime and basic pay on those batches stay in the base. **Pending next installer** after 1.0.62.

### People360 — Timekeeping reports

**Perfect Attendance**  
New report under Timekeeping → Attendance Reports. HR picks month/year from–to and categories (Faculty, Staff, Admin). Each month shows **1** if perfect, **0** if not. Excel matches the sample grid; PDF downloads a **list of qualifiers, one month per page**.

### People360 — Special payroll (leave credits)

**Calendar and batch**  
New **Special** pay type on Payroll Calendar. HR sets **Leave Days** only (pay posts as **Basic Income**). A Special batch can add employees individually or **Include all eligible** — active, in the pay period category, **at least 1 year of service** as of Date To, with a current Employee Salary. Process posts **leave days × daily rate**. **Pending next installer** after 1.0.62.

### People360 — Carried improvements still in the field

Employee Request pull (pagination, timeout, JWT fallback), 13th Month calendar tab, teaching load and holiday payroll fixes from 1.0.55–1.0.59.

### Pulse Biometric Collector

No new version December 8–14. **1.0.10** remains current.

---

## What we plan this week (December 15 – December 21)

### People360 — Build and rollout

1. **Build and publish People360 1.0.63** with 13th month holiday exclusion, Perfect Attendance, and Special leave payroll.  
2. **Roll out 1.0.62** on any campus still on 1.0.59 or older for Approve all and backup-restore fixes; then move them to **1.0.63** when ready.  
3. **Confirm GitHub Release** assets (Windows EXE, macOS ZIP, auto-update YAML) for each version pushed.

### People360 — Payroll pilots

4. **13th month:** post regular 2026 batches → create 13th month batch → process → HR validates amounts vs worksheets with **holiday pay excluded**.  
5. **Special leave:** create Special calendar (e.g. 5 days), batch for faculty/staff, confirm only **1+ year** employees appear, process, check Basic Income lines.  
6. **Perfect Attendance:** HR generates Excel/PDF for a sample month range vs their prior faculty list.

### People360 — ISKOLARIS / HR

7. **Deploy Skolaris bulk mark-applied** on the ISKOLARIS API server so Approve all is fast at scale.  
8. **Pull approved** Employee Requests after Skolaris approvals; verify payroll on process.  
9. **Fix bad hire dates** spotted during Special batch lists (e.g. year typos) in Employee → Employment.

### People360 — Still open (from prior weeks)

10. **Chairman batch:** payroll without automatic statutory/other deductions unless HR adds lines manually.  
11. **Attendance Report daily rate:** salary basis ÷ days employee actually came in; validate vs ARO workbook.  
12. **Allowance and consultation:** one faculty and one staff allowance period; confirm **ALWD**.

### People360 — Support

13. Re-process faculty batches where teaching load or holiday lines still look wrong on campus samples.  
14. Campus support on 13th month posted-batch workflow, employee request pull, and employment-type government deductions.

### Pulse Biometric Collector

15. **Roll out Pulse Collector 1.0.10** where not updated; confirm departments, DTR filter, template download.  
16. **Fix campus feedback** on DTR header, weekday column, and department upload.

---

*Report date: 13 December 2026 · Technical detail: `pulse/docs/changelog/` and `biometric-collector/docs/changelog/`.*