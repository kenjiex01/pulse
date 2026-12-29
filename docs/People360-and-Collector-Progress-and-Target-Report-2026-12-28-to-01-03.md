# Weekly Progress Report & Targets

**Progress Period:** December 15 – December 27, 2026  
**Targets Period:** December 28, 2026 – January 3, 2027  
**Apps covered:** People360 (school payroll & timekeeping desktop app) and Pulse Biometric Collector (campus time clock helper)

---

## In plain words

**Since the last report** we delivered **People360 1.0.63** (Mac DMG and Windows installer on GitHub). That build includes **13th month** without holiday pay in the ÷12 base, the **Perfect Attendance** report, **Special payroll** for leave credits, and a stronger **ISKOLARIS Approve all** so large approve lists are less likely to show a generic red **Server Error**. Campuses on **1.0.62 or older** should move to **1.0.63** so HR gets these fixes and reports.

**Pulse Biometric Collector** still has **no new release** in this period; stay on **1.0.10** unless a campus reports a collector-specific issue.

**Next week** the focus is **not new features** — it is **rollout, HR validation, and bug fixes** that staff can actually see: wrong payroll lines, approve/sync errors, empty time cards when uploads stopped, and small report or DTR display issues raised on site.

---

## What we finished (December 15 – December 27)

### People360 — Desktop release

**People360 1.0.63**  
Built and published **23 December 2026**. Installers: `People360-1.0.63-arm64.dmg`, `People360-1.0.63-setup.exe`. Auto-update feed updated on GitHub. Includes everything that was still pending after 1.0.62.

### People360 — ISKOLARIS Approve all

**Clearer bulk approve**  
Approve all now resolves each employee from ISKOLARIS in smaller steps instead of reloading the full pending list every batch. If something fails, the screen should say what to do next instead of only **Server Error**. Deploying the **bulk mark-applied** change on the live **ISKOLARIS server** remains recommended for the fastest approve at 100+ rows.

### People360 — 13th month pay

**Holiday pay excluded (now in 1.0.63)**  
13th month still uses gross from selected **posted** batches ÷ 12, but **Holiday Pay** lines are left out of that base. HR can validate against worksheets after upgrading.

### People360 — Timekeeping reports

**Perfect Attendance (now in 1.0.63)**  
Under Timekeeping → Attendance Reports: month/year range, faculty/staff/admin filters, **1** = perfect / **0** = not in Excel; PDF lists qualifiers **one month per page**.

### People360 — Special payroll (leave credits)

**Calendar and batch (now in 1.0.63)**  
**Special** pay type on Payroll Calendar with **Leave Days**; pay posts as **Basic Income** (leave days × daily rate). Batches can **Include all eligible** (active, in category, **≥ 1 year** service, current salary).

### People360 — Support / investigations

**Blank December calendars**  
Reviewed cases where an employee’s calendar is empty even though Pull shows success — often **no new punches on the cloud** for that campus/device month (collector upload gap), not a broken Pull button. Fix is restoring uploads from the affected campus PC; already-imported days still show **already pulled**.

### Pulse Biometric Collector

No new version December 15–27. **1.0.10** remains current.

---

## What we plan this week (December 28 – January 3)

*Targets this week = fixes and validation only — address what users see wrong after 1.0.63 rollout.*

### People360 — Rollout and install issues

1. **Roll out 1.0.63** on campuses still on 1.0.62 or older so approve, 13th month, Perfect Attendance, and Special leave match what HR tests.  
2. **Fix auto-update gaps** if Mac apps do not pick up 1.0.63 (confirm GitHub release has macOS update files, not Windows-only).  
3. **Approve all:** if bulk approve still fails or stalls, fix per campus (batch size, ISKOLARIS server deploy, or row-level errors shown in the list).

### People360 — Payroll amounts users may flag

4. **13th month:** correct any campus totals that still include holiday pay after upgrade.  
5. **Special leave batch:** wrong employee count, missing Basic Income lines, or **1+ year** rule not matching HR’s expectation.  
6. **Chairman batch:** statutory/other deductions appearing when HR expects **none** unless added manually.  
7. **Faculty batches:** teaching load or holiday lines still wrong on posted payroll — re-process and fix calculation or mapping bugs found in samples.  
8. **Attendance Report daily rate:** amounts that do not match salary ÷ days actually worked (ARO workbook check).  
9. **Allowance / consultation (ALWD):** wrong or missing lines for pilot faculty/staff periods.

### People360 — Timekeeping and employee data

10. **Perfect Attendance:** wrong 1/0 vs HR’s manual list for the same month — fix rules or report filters.  
11. **Employee calendar blank:** when cloud has no punches for the month, improve clarity in-app (if needed) and coordinate **collector upload** with campus IT — not a People360-only bug.  
12. **Bad hire dates** on employment records causing wrong eligibility on Special or other lists — correct data and retest.

### People360 — ISKOLARIS / requests

13. **Employee Request pull** after Skolaris approval — fix rows that do not apply or show wrong payroll on process.  
14. **Government deductions** by employment type when campus says amounts or flags are wrong on process.

### Pulse Biometric Collector

15. **1.0.10 rollout** on PCs still on older collector builds (if time cards never reach the cloud).  
16. **DTR export / header / weekday column / department upload** — fix only issues campuses report as broken in daily use.

---

*Report date: 27 December 2026 · Technical detail: `pulse/docs/changelog/` and `biometric-collector/docs/changelog/`.*