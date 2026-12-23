# Weekly Progress Report & Targets

**Progress Period:** December 1 – December 7, 2026  
**Targets Period:** December 8 – December 14, 2026  
**Apps covered:** People360 (school payroll & timekeeping desktop app) and Pulse Biometric Collector (campus time clock helper)

---

## In plain words

**Since the last report** we shipped **People360 1.0.59**, fixed the **13th Month payroll calendar** tab (it no longer 404s), and improved **Employee Request pull** from Skolaris so HR can sync approved forms without HTTP timeouts or generic Pulse API errors. Desktop **1.0.58** items from last week’s targets (13th month flow, employee requests on payroll, ISKOLARIS approve) remain in the field; campuses piloting **13th month** learned that **posted** regular batches must exist before creating a 13th month batch, and that **Post** does not auto-email payslips.

**Pulse Biometric Collector** had **no new release** in the progress week; campuses should stay on **1.0.10**.

**Next week** we plan **1.0.59 rollout**, completing **GitHub auto-update assets** for 1.0.59 where uploads were slow, a **13th month pilot** after posting source batches, **stable Employee Request pull** on campus networks, and carry-forward payroll/report items.

---

## What we finished (December 1 – December 7)

### People360 — Desktop release

**People360 1.0.59**  
Mac and Windows installers built (`People360-1.0.59-arm64.dmg`, `People360-1.0.59-setup.exe`). Fixes **13th Month** route on Payroll Calendar. GitHub Release publish tooling timeout increased so large installer uploads are less likely to fail mid-upload.

### People360 — 13th month pay

**Payroll calendar**  
`13th-month` added to pay-type routes so **Payroll Calendar → 13th Month** loads.

**Operations clarified**  
13th month batch creation requires at least one **posted** non–13th-month batch as source; **Processed** alone is not enough. Default **13th Month Pay** line has **no withholding tax**; **Tax Computation** on create is mostly policy labeling for that pay type.

### People360 — HR Employee Request

**Pull reliability**  
Pull approved uses smaller pages (default 15), longer per-page HTTP timeout (300s), optional Pulse API sync with **JWT fallback** when Pulse API fails, incremental `updated_since` after local data exists, and strips signature blobs from list JSON before import. PHP time limit extended during pull. Addresses cURL 28 timeouts and “Skolaris Pulse API request failed” when the API key lacks sync scope.

### People360 — Payroll operations (documented)

**Post vs payslip**  
Posting a batch **locks** payroll lines; **timekeeping memos** may auto-send if configured. **Payslip email** remains manual under **Payroll Transaction → Payslip**.

### People360 — Carried from 1.0.55–1.0.58 (still current in 1.0.59)

Holiday/late/net pay fixes, batch delete, employee request payroll inclusion, teaching load parity with Skolaris attendance, ISKOLARIS approve list fix for older contact updates, length of service on list/report.

### Pulse Biometric Collector

No new version December 1–7. **1.0.10** remains current.

---

## What we plan this week (December 8 – December 14)

### People360 — Rollout

1. **Roll out People360 1.0.59** (auto-update or manual DMG/EXE). Confirm **13th Month** calendar tab and prior 1.0.58 payroll fixes on a sample campus.  
2. **GitHub Release:** confirm **v1.0.59** has Windows EXE, macOS ZIP, and `latest.yml` / `latest-mac.yml` for auto-update (re-run publish if any asset timed out).  
3. **13th month pilot:** post regular 2026 batches as needed → create 13th month batch with sources → process → HR validates **gross ÷ 12** vs worksheets.

### People360 — HR Employee Request

4. **Pull approved** on each campus after Skolaris approvals; verify amendments, job order OT, leave, and return-to-work **Effect** column and payroll on process.  
5. If Pulse API key is used, ensure **`employee_requests` + sync** scope—or rely on JWT fallback with valid `SKOLARIS_API_IDENTIFIER` / password.

### People360 — Still open (from prior weeks)

6. **Chairman batch:** payroll without automatic statutory/other deductions unless HR adds lines manually.  
7. **Attendance Report daily rate:** salary basis ÷ days employee actually came in; validate vs ARO workbook.  
8. **Allowance and consultation:** one faculty and one staff allowance period; confirm **ALWD**.

### People360 — Support

9. Re-process faculty batches where teaching load or holiday lines still look wrong on campus samples.  
10. Campus fixes on 13th month posted-batch workflow, employee request pull timeouts, ISKOLARIS approve, and employment-type government deductions.

### Pulse Biometric Collector

11. **Roll out Pulse Collector 1.0.10** where not updated; confirm departments, DTR filter, template download.  
12. **Fix campus feedback** on DTR header, weekday column, and department upload.

---

*Report date: 7 December 2026 · Technical detail: `pulse/docs/changelog/` and `biometric-collector/docs/changelog/`.*