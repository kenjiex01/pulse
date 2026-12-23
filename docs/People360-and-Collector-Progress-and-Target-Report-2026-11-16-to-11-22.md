# Weekly Progress Report & Targets

**Progress Period:** November 10 – November 15, 2026  
**Targets Period:** November 16 – November 22, 2026  
**Apps covered:** People360 (school payroll & timekeeping desktop app) and Pulse Biometric Collector (campus time clock helper)

---

## In plain words

**Since the last report** we shipped **People360 1.0.45 through 1.0.49**. Campuses can now receive updates automatically again (**1.0.49** is live on the update feed). Company memos and letters have a **larger, easier-to-read Control No.** lined up with Confidential / Via LBC / Via Registered Mail; on update, desktops keep **only the nine current** memos and letters. **Time and attendance** rules are clearer: a day with **no real time out** counts as **absent**; early leaving can count as **half-day absent** with undertime only for the missing half; the attendance grid shows **Absent**. **Washington and 108 (Baraks)** DTR uploads parse correctly. **Payroll batches** can be **purged** when still open; absence (**ABST**) has a **View days** breakdown like late; **Download** exports one workbook per batch (all employees or selected) with incomes, deductions, loans, and net pay. **Faculty consultation hours** can be entered, uploaded, and checked against **Skolaris class schedules**. **Allowance pay periods** can be basic-only, allowance-only, or both; faculty allowance follows consultation hours; staff allowance follows attendance, with **ALWD** when rules are not met.

**Pulse Biometric Collector** had **no new release** this week; campuses should still move to **1.0.10** (departments, weekday on DTR, template download that does not freeze).

**This week** we plan **rollout and HR validation** of **People360 1.0.49**, finish checks on company PDFs, and close items still open: **chairman payroll batch without deductions**, **Attendance Report daily rate** (actual days present), and campus feedback on allowance and consultation setup.

---

## What we finished (November 10 – November 15)

### People360 — Updates and automatic install

**People360 1.0.45 – 1.0.49**  
Mac and Windows installers were built; **1.0.49** is published for automatic update (earlier 1.0.44–1.0.48 uploads on the feed were incomplete or retried). Campuses that leave the app open should receive the latest fixes without a manual installer.

### People360 — Company memos and letters

**Control No. and header**  
Control No. is larger. On PhilHealth and Letters 1–5 it sits on the **same line** as Confidential or the delivery line (Via LBC / Via Registered Mail). Sample PDFs were emailed again for HR comparison.

**Nine templates on update**  
When the desktop updates, other company documents are removed and the nine current templates are loaded (Absences & Tardiness, Attendance, Company Property, PhilHealth, Letters 1–5).

### People360 — Timekeeping and DTR

**Incomplete and early-out days**  
A second punch that is really another time in is not treated as time out. A very short “out” right after “in” is ignored. **No real time out → absent** for that day. Leaving early can be **half-day absent** with undertime only for time below half the shift.

**Attendance screen**  
Grid and PDF include an **Absent** column (full day / half-day). Half-day early-out no longer shows a full day of undertime by mistake.

**DTR upload**  
108 (Baraks) timesheet layout and **Washington** card report are supported; Washington matches employees by **campus Biometric ID**.

**Philippine time on payroll batches**  
Batch **Date Created** and related dates display in **Philippine time**; older batch records were adjusted once.

**Expired login tab**  
An old login tab no longer shows a blank error page; it returns to sign-in with a short message.

### People360 — Faculty consultation hours

**Consultation Hours tab** (faculty only)  
Monday–Sunday; several time ranges per day; saved separately from shift setup.

**Upload**  
Bulk CSV template with current hours; can replace schedules; warns when hours overlap **Skolaris teaching load** (save still allowed).

### People360 — Payroll calendar and allowance

**For computation of Allowance**  
Each pay period can include **basic pay only**, **allowance only**, or **both** (at least one must be checked).

**Faculty allowance**  
Based on **consultation hours** required in the period vs actual time logs; shortfall posts **ALWD**; no consultation setup → no allowance income in the batch.

**Staff allowance**  
Full allowance if the period is complete with no late, undertime, or absence; otherwise **ALWD** from hourly allowance rate.

### People360 — Payroll batch tools

**Purge**  
Open batches (not posted) can be **purged** from the list when selected.

**Absence detail**  
**ABST** row opens **View days** (including calendar days with no punches when applicable).

**Download**  
**Download** works with no checkboxes → **all employees** in the batch; with checkboxes → selected only. Workbook includes summary and detail tabs (incomes, deductions, loans, disputes, net pay).

### Pulse Biometric Collector

No new version this week. **1.0.10** remains the current release (departments, filters, weekday column, DTR header, fixed template download).

---

## What we plan this week (November 16 – November 22)

### People360 — Rollout

1. **Roll out People360 1.0.49** on campus PCs (leave the app open until it restarts). Confirm payroll batch download, absence rules, and consultation hours where used.  
2. **HR check:** compare latest memo/letter PDFs with Word samples; report any layout still wrong.

### People360 — Still open

3. **Chairman batch:** payroll batch for the chairman **without statutory and other deductions**, unless HR adds a line manually.  
4. **Attendance Report daily rate:** daily rate = salary basis ÷ **days the employee actually came in** during the period (not “days per period” from salary setup). Validate one campus file against the ARO workbook before wide use.  
5. **Allowance and consultation:** test one faculty pay period with consultation hours and one staff allowance period; confirm **ALWD** matches HR expectations.

### People360 — Support

6. **Fix issues HR reports** from re-processed batches, loans, half-day absence, calendar-day pay, and DTR uploads.

### Pulse Biometric Collector

7. **Roll out Pulse Collector 1.0.10** where not yet updated. Confirm departments, DTR filter by department, and template download.  
8. **Fix campus feedback** on DTR header, weekday column, and department upload.

---

*Report date: 16 November 2026 · Technical detail: `pulse/docs/changelog/` and `biometric-collector/docs/changelog/`.*