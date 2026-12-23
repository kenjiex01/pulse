#!/usr/bin/env python3
"""Generate user-friendly Word weekly progress report: Oct 19-25 progress / Oct 26-Nov 1 targets."""

from pathlib import Path

from docx import Document
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUT = Path(__file__).with_name(
    "People360-and-Collector-Progress-and-Target-Report-2026-10-26-to-11-01.docx"
)


def set_run_font(run, *, size=11, bold=False, color=None):
    run.font.name = "Calibri"
    run._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    run.font.size = Pt(size)
    run.bold = bold
    if color is not None:
        run.font.color.rgb = color


def add_heading(doc, text, level=1):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(14 if level == 1 else 12)
    p.paragraph_format.space_after = Pt(8)
    run = p.add_run(text)
    if level == 1:
        set_run_font(run, size=18, bold=True, color=RGBColor(0x1F, 0x4E, 0x79))
    elif level == 2:
        set_run_font(run, size=13, bold=True, color=RGBColor(0x2E, 0x75, 0xB6))
    else:
        set_run_font(run, size=12, bold=True, color=RGBColor(0x2E, 0x75, 0xB6))
    return p


def add_meta(doc, text):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(4)
    run = p.add_run(text)
    set_run_font(run, size=11, bold=True)
    return p


def add_para(doc, text):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(8)
    p.paragraph_format.line_spacing = 1.15
    run = p.add_run(text)
    set_run_font(run, size=11)
    return p


def add_item(doc, title, body):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(8)
    p.paragraph_format.line_spacing = 1.15
    title_run = p.add_run(title)
    set_run_font(title_run, size=11, bold=True)
    body_run = p.add_run(" " + body)
    set_run_font(body_run, size=11)
    return p


def add_numbered(doc, n, text):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(6)
    run = p.add_run(f"{n}. {text}")
    set_run_font(run, size=11)
    return p


def main():
    doc = Document()
    section = doc.sections[0]
    section.top_margin = Inches(0.8)
    section.bottom_margin = Inches(0.8)
    section.left_margin = Inches(1.0)
    section.right_margin = Inches(1.0)

    add_heading(doc, "Weekly Progress Report & Targets", 1)
    add_meta(doc, "Progress Period: October 19 - October 25, 2026")
    add_meta(doc, "Targets Period: October 26 - November 1, 2026")
    add_meta(doc, "Apps: People360 (school payroll and timekeeping) and Pulse Biometric Collector")

    add_heading(doc, "In plain words", 2)
    add_para(
        doc,
        "Last week we shipped People360 1.0.37 and 1.0.39 with payroll disputes inside an open batch "
        "(unpaid days or overtime, or refunds for over-deducted late or undertime — one employee-day at a "
        "time or by upload), edit and delete only for manually added income and deduction lines, Late and "
        "Undertime deductions that compute hours and amount from the punch time (with View days), Basic "
        "Income Days filled for time-in/out staff, and overtime auto-fill rules (before shift, after shift, "
        "or both) on the timekeeping policy. Company memos now get an automatic control number each time HR "
        "sends (for example 2026-INV/MM-001). Desktop fixes: sending memos by email works on installed "
        "laptops again, and PDF payslips download to Downloads instead of showing an error.",
    )
    add_para(
        doc,
        "This week the build focus is Loans on the payroll batch (add loan deductions per employee "
        "and record them in loan payment history), two new dispute types (overpayment on days and on "
        "overtime), an Attendance Report (lates) aligned to the ARO Excel layout (fixed rate with "
        "deductions; daily rate from actual days present in the pay period, not the salary days per "
        "period setup), a special chairman payroll batch with no deductions, and stricter late/absent "
        "rules (very late arrival counts as half-day absent with basic from the adjusted start time; "
        "one punch only or time in with no time out counts as absent, not late). Campuses on 1.0.39 "
        "should keep reporting issues from last week's releases.",
    )

    add_heading(doc, "What we finished last week — People360", 2)

    add_heading(doc, "Payroll disputes", 3)
    add_item(
        doc,
        "Disputes tab on batch employee.",
        "File dispute for a work date already paid in an earlier posted period; prefill, expected pay, "
        "rules against duplicates; lines on Process/Reprocess; dispute date on payslip.",
    )
    add_item(
        doc,
        "Disputes upload.",
        "Bulk dispute rows with same validation and preview as single filing.",
    )

    add_heading(doc, "Manual lines and attendance deductions", 3)
    add_item(
        doc,
        "Manual income and deduction only.",
        "Edit and Delete only on manually added lines; system lines read-only (Auto label).",
    )
    add_item(
        doc,
        "Late and Undertime (LTDE / UTDE).",
        "Compute from work date and Time In or Time Out; View days for manual lines with source column.",
    )
    add_item(
        doc,
        "Basic income days.",
        "Days on basic income matches distinct worked dates for time-in/out staff; reprocess to refresh.",
    )

    add_heading(doc, "Timekeeping policy and memos", 3)
    add_item(
        doc,
        "Overtime auto-fill.",
        "Policy General tab: before shift, after shift, or both for Add Overtime in payroll.",
    )
    add_item(
        doc,
        "Memo control numbers.",
        "Each sent memo gets year-INV/MM-number with three-digit sequence per calendar year.",
    )
    add_item(
        doc,
        "Desktop email for memos.",
        "Installed apps send company documents without backup-user email authorization error.",
    )
    add_item(
        doc,
        "Desktop PDF payslips.",
        "Payroll Reports Payslip PDF saves to Downloads on desktop (no false Excel error).",
    )

    add_heading(doc, "Desktop releases", 3)
    add_item(
        doc,
        "People360 1.0.37 and 1.0.39.",
        "1.0.37: disputes, manual lines, LTDE/UTDE auto, BASC days, OT auto-fill. 1.0.38–1.0.39: memo "
        "control, memo email, PDF payslip fix. Paired macOS/Windows and auto-update (GitHub v1.0.39).",
    )

    add_heading(doc, "Pulse Biometric Collector — last week", 2)
    add_item(
        doc,
        "No new collector release.",
        "Campuses continue Pulse 1.0.5 DTR CSV download from the prior period.",
    )

    add_heading(doc, "What we plan to do this week", 2)

    add_heading(doc, "People360 — Loans on payroll batch", 3)
    add_numbered(
        doc,
        1,
        "Loans tab on batch employee: HR can add a loan deduction inside the current payroll batch.",
    )
    add_numbered(
        doc,
        2,
        "Loan history: each batch deduction appears in the employee loan payment history.",
    )
    add_numbered(doc, 3, "HR test: add loan line, process batch, confirm history and payslip.")

    add_heading(doc, "People360 — Payroll disputes (new categories)", 3)
    add_numbered(doc, 4, "Overpayment — Days: adjust when day pay for a past date was paid too much.")
    add_numbered(doc, 5, "Overpayment — Overtime: adjust when overtime for a past date was overpaid.")
    add_numbered(doc, 6, "HR test: sample overpayment disputes; reprocess and confirm expected pay.")

    add_heading(doc, "People360 — Attendance Report (lates)", 3)
    add_numbered(
        doc,
        7,
        "ARO-style report: Attendance Report (lates) using the ARO.xlsx layout (fixed rate with deductions).",
    )
    add_numbered(
        doc,
        8,
        "Daily rate basis: salary basis divided by actual days present in the period, not salary setup days.",
    )
    add_numbered(doc, 9, "HR review: compare one campus period against the Gmail template.")

    add_heading(doc, "People360 — Special chairman payroll batch", 3)
    add_numbered(
        doc,
        10,
        "Chairman batch type: special batch for chairman with no statutory or automatic deductions.",
    )
    add_numbered(doc, 11, "HR test: small chairman batch; confirm only explicit HR deductions appear.")

    add_heading(doc, "People360 — Late vs absent", 3)
    add_numbered(
        doc,
        12,
        "More than half-day late → half-day absent; basic pay only for the worked portion.",
    )
    add_numbered(
        doc,
        13,
        "Example: shift 2 PM–11 PM, in 6:44 PM → basic from 7 PM to 11 PM.",
    )
    add_numbered(
        doc,
        14,
        "Incomplete logs → absent: time in only, or single punch, not late.",
    )
    add_numbered(doc, 15, "HR test: overnight and single-punch samples; reprocess and confirm.")

    add_heading(doc, "People360 — rollout support", 3)
    add_numbered(doc, 16, "Continue rollout of 1.0.39 where campuses are not updated.")
    add_numbered(doc, 17, "Fix campus issues from last week's disputes, memos, and PDF payslip.")

    add_heading(doc, "Pulse Biometric Collector", 3)
    add_numbered(doc, 18, "Continue Pulse 1.0.5 rollout and DTR CSV checks on pending campuses.")

    add_para(doc, "Report date: 26 October 2026.")

    doc.save(OUT)
    print(f"Wrote {OUT}")
    print(f"Size: {OUT.stat().st_size} bytes")


if __name__ == "__main__":
    main()
