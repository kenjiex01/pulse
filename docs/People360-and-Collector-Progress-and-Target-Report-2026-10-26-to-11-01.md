# Weekly Progress Report & Targets

**Progress Period:** October 19 – October 25, 2026  
**Targets Period:** October 26 – November 1, 2026  
**Apps covered:** People360 (school payroll & timekeeping desktop app) and Pulse Biometric Collector (campus time clock helper)

---

## In plain words

**Last week** we shipped **People360 1.0.37 and 1.0.39** with **payroll disputes** inside an open batch (unpaid days or overtime, or refunds for over-deducted late/undertime — one employee-day at a time or by upload), **edit and delete only for manually added income and deduction lines**, **Late and Undertime deductions that compute hours and amount from the punch time** (with a clear “View days” list), **Basic Income “Days” filled** for time-in/out staff, and **overtime auto-fill rules** (before shift, after shift, or both) on the timekeeping policy. **Company memos** now get an **automatic control number** each time HR sends (for example `2026-INV/MM-001`). **Desktop fixes:** sending memos by email works on installed laptops again, and **PDF payslips download to Downloads** instead of showing an error.

**This week** the build focus is **Loans on the payroll batch** (add loan deductions per employee and record them in **loan payment history**), **two new dispute types** (overpayment on days and on overtime), an **Attendance Report (lates)** aligned to the **ARO** Excel layout (fixed rate with deductions; daily rate from **actual days present** in the pay period, not the salary “days per period” setup), a **special chairman payroll batch with no deductions**, and **stricter late/absent rules** (very late arrival counts as **half-day absent** with basic from the adjusted start time; **one punch only** or **time in with no time out** counts as **absent**, not late). Campuses on **1.0.39** should keep reporting issues from last week’s releases.

---

## What we finished last week (October 19 – October 25)

### People360 — Payroll disputes

**Disputes tab on batch employee**  
HR can file a dispute for a **work date already paid in an earlier posted period**: unpaid days (including overtime beyond the shift as a separate line), unpaid overtime, or refunds when late or undertime was over-deducted. The form **prefills from logs and shift**, shows **what was paid before**, and **expected pay** before save. Rules block duplicates and conflicting types on the same day. Lines appear on **Process/Reprocess**; dispute date shows on the payslip income line.

**Disputes upload**  
New payroll upload type for bulk dispute rows with the same validation and preview as single filing.

### People360 — Manual lines and attendance deductions

**Manual income and deduction only**  
In a batch, **Edit** and **Delete** appear only on lines HR added manually; system-computed lines stay read-only with an **Auto** label.

**Late and Undertime (LTDE / UTDE)**  
Manual or uploaded lines use **work date + Time In (late) or Time Out (undertime)**; hours and amount are **computed from the shift and policy** (still editable). **View days** works for manual lines too, with source shown (Biometric / Manual / Upload).

**Basic income days**  
For staff paid from time in/out, **Days** on basic income now matches **distinct worked dates** (reprocess an open batch to refresh older runs).

### People360 — Timekeeping policy and memos

**Overtime auto-fill**  
On **Timekeeping Policy → General**, HR chooses whether **Add Overtime** in payroll auto-fills **before shift**, **after shift**, or both (at least one required).

**Memo control numbers**  
Each sent company or timekeeping memo gets **`{year}-INV/MM-{number}`** with a **three-digit** sequence that restarts each calendar year (preview shows sample until send).

**Desktop email for memos**  
Installed apps no longer fail with “not authorized to send email” when HR sends company documents; email keys ship correctly in the desktop bundle.

**Desktop PDF payslips**  
**Payroll Reports → Payslip → PDF** saves a real **PDF to Downloads** on the desktop app (no false “Excel file” error).

### People360 — Desktop releases (19–25 October)

**People360 1.0.37**  
Payroll disputes, manual-line edit/delete, late/undertime auto-compute, BASC days, overtime auto-fill policy.

**People360 1.0.39**  
Desktop PDF payslip download fix; **1.0.38** in between shipped memo control numbers and desktop memo email fix. Paired **macOS and Windows** installers and **automatic updates** (GitHub release **v1.0.39**).

### Pulse Biometric Collector — last week

No new collector release in this week; campuses continue **Pulse 1.0.5** (DTR CSV download) from the prior period.

---

## What we plan to do this week (October 26 – November 1)

### People360 — Loans on payroll batch

1. **Loans tab on batch employee:** HR can **add a loan deduction** for an employee inside the current payroll batch (same place they review incomes and deductions).  
2. **Loan history:** Each deduction posted from the batch must appear in that employee’s **loan payment history** (same trail as payroll-processed loan payments today).  
3. **HR test:** add a loan line on a pending batch, process, and confirm history and payslip deduction.

### People360 — Payroll disputes (new categories)

4. **Overpayment — Days:** new dispute category when basic or day pay for a past date was **paid too much**; adjust in the current open batch.  
5. **Overpayment — Overtime:** same idea for **overpaid overtime** on a past date.  
6. **HR test:** file sample overpayment disputes alongside existing unpaid/refund types; reprocess and confirm expected pay.

### People360 — Attendance Report (lates)

7. **ARO-style report:** build **Attendance Report (lates)** using the **ARO.xlsx** layout HR shared (fixed-rate employees **with deductions** shown on the report).  
8. **Daily rate basis:** for this report, **daily rate = salary basis ÷ actual days present in the period** (days the employee actually reported), **not** the “days per period” number stored on the salary setup.  
9. **HR review:** compare one campus period against the Gmail template before rollout.

### People360 — Special chairman payroll batch

10. **Chairman batch type:** support a **special payroll batch for chairman** where **statutory and other deductions are not applied** (gross/net rules defined with HR).  
11. **HR test:** run a small chairman batch and confirm no deduction lines except what HR explicitly adds.

### People360 — Late vs absent (payroll and timekeeping)

12. **More than half-day late → half-day absent:** if lateness exceeds **half of the scheduled shift**, do **not** treat the day as a normal **late** deduction only — treat as **absent for half the day** (pay basic only for the worked portion).  
13. **Example (HR):** shift **2:00 PM – 11:00 PM**, time in **6:44 PM** → basic pay computed from **7:00 PM through end of shift (11:00 PM)**, not from 2:00 PM.  
14. **Incomplete logs → absent:** if the employee has **only a time in and no time out**, or **only one biometric log** for the day, mark the day **absent** (not late).  
15. **HR test:** sample employees on overnight and single-punch days; reprocess batch and confirm late list and basic hours.

### People360 — rollout support

16. **Continue rollout of 1.0.39** where campuses are not yet updated.  
17. **Fix campus-reported issues** from disputes, memos, and PDF payslip work shipped last week.

### Pulse Biometric Collector

18. **Continue Pulse 1.0.5 rollout** and DTR CSV checks on campuses still pending.

---

*Report date: 26 October 2026 · Technical detail: `pulse/docs/changelog/` and `biometric-collector/docs/changelog/`.*
