#!/usr/bin/env python3
"""Generate user-friendly Word weekly progress report: Nov 10-15 progress / Nov 16-22 targets."""

from pathlib import Path

from docx import Document
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUT = Path(__file__).with_name(
    "People360-and-Collector-Progress-and-Target-Report-2026-11-16-to-11-22.docx"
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
    add_meta(doc, "Progress Period: November 10 - November 15, 2026")
    add_meta(doc, "Targets Period: November 16 - November 22, 2026")
    add_meta(doc, "Apps: People360 (school payroll and timekeeping) and Pulse Biometric Collector")

    add_heading(doc, "In plain words", 2)
    add_para(
        doc,
        "Since the last report we shipped People360 1.0.45 through 1.0.49. Campuses can now receive "
        "updates automatically again (1.0.49 is live on the update feed). Company memos and letters have "
        "a larger, easier-to-read Control No. lined up with Confidential / Via LBC / Via Registered Mail; "
        "on update, desktops keep only the nine current memos and letters. Time and attendance rules are "
        "clearer: a day with no real time out counts as absent; early leaving can count as half-day absent "
        "with undertime only for the missing half; the attendance grid shows Absent. Washington and 108 "
        "(Baraks) DTR uploads parse correctly. Payroll batches can be purged when still open; absence "
        "(ABST) has a View days breakdown like late; Download exports one workbook per batch (all employees "
        "or selected) with incomes, deductions, loans, and net pay. Faculty consultation hours can be "
        "entered, uploaded, and checked against Skolaris class schedules. Allowance pay periods can be "
        "basic-only, allowance-only, or both; faculty allowance follows consultation hours; staff allowance "
        "follows attendance, with ALWD when rules are not met.",
    )
    add_para(
        doc,
        "Pulse Biometric Collector had no new release this week; campuses should still move to 1.0.10 "
        "(departments, weekday on DTR, template download that does not freeze). This week we plan rollout "
        "and HR validation of People360 1.0.49, finish checks on company PDFs, and close items still open: "
        "chairman payroll batch without deductions, Attendance Report daily rate (actual days present), "
        "and campus feedback on allowance and consultation setup.",
    )

    add_heading(doc, "What we finished — People360", 2)

    add_heading(doc, "Updates and automatic install", 3)
    add_item(
        doc,
        "People360 1.0.45 - 1.0.49.",
        "Mac and Windows installers were built; 1.0.49 is published for automatic update. Campuses that "
        "leave the app open should receive the latest fixes without a manual installer.",
    )

    add_heading(doc, "Company memos and letters", 3)
    add_item(
        doc,
        "Control No. and header.",
        "Control No. is larger. On PhilHealth and Letters 1-5 it sits on the same line as Confidential or "
        "the delivery line. Sample PDFs were emailed again for HR comparison.",
    )
    add_item(
        doc,
        "Nine templates on update.",
        "When the desktop updates, other company documents are removed and the nine current templates are loaded.",
    )

    add_heading(doc, "Timekeeping and DTR", 3)
    add_item(
        doc,
        "Incomplete and early-out days.",
        "No real time out counts as absent. Leaving early can be half-day absent with undertime only for "
        "time below half the shift.",
    )
    add_item(
        doc,
        "Attendance screen.",
        "Grid and PDF include an Absent column (full day / half-day).",
    )
    add_item(
        doc,
        "DTR upload.",
        "108 (Baraks) timesheet layout and Washington card report are supported; Washington matches by campus Biometric ID.",
    )
    add_item(
        doc,
        "Philippine time on payroll batches.",
        "Batch Date Created and related dates display in Philippine time.",
    )

    add_heading(doc, "Faculty consultation hours", 3)
    add_item(
        doc,
        "Consultation Hours tab.",
        "Faculty only: Monday-Sunday with several time ranges per day.",
    )
    add_item(
        doc,
        "Upload.",
        "Bulk CSV template; warns when hours overlap Skolaris teaching load.",
    )

    add_heading(doc, "Payroll calendar and allowance", 3)
    add_item(
        doc,
        "For computation of Allowance.",
        "Each pay period can include basic pay only, allowance only, or both.",
    )
    add_item(
        doc,
        "Faculty and staff allowance.",
        "Faculty allowance follows consultation hours (ALWD on shortfall); staff allowance follows attendance.",
    )

    add_heading(doc, "Payroll batch tools", 3)
    add_item(
        doc,
        "Purge, absence detail, download.",
        "Purge open batches; ABST View days; Download all employees or selected with full workbook tabs.",
    )

    add_heading(doc, "What we finished — Pulse Biometric Collector", 2)
    add_para(
        doc,
        "No new version this week. 1.0.10 remains the current release (departments, filters, weekday column, "
        "DTR header, fixed template download).",
    )

    add_heading(doc, "What we plan this week (November 16 - November 22)", 2)
    add_heading(doc, "People360 — Rollout", 3)
    add_numbered(
        doc,
        1,
        "Roll out People360 1.0.49 on campus PCs. Confirm payroll batch download, absence rules, and consultation hours where used.",
    )
    add_numbered(
        doc,
        2,
        "HR check: compare latest memo/letter PDFs with Word samples; report any layout still wrong.",
    )
    add_heading(doc, "People360 — Still open", 3)
    add_numbered(
        doc,
        3,
        "Chairman batch: payroll batch for the chairman without statutory and other deductions, unless HR adds a line manually.",
    )
    add_numbered(
        doc,
        4,
        "Attendance Report daily rate: salary basis divided by days the employee actually came in during the period. Validate against the ARO workbook.",
    )
    add_numbered(
        doc,
        5,
        "Allowance and consultation: test one faculty and one staff allowance period; confirm ALWD matches HR expectations.",
    )
    add_heading(doc, "People360 — Support", 3)
    add_numbered(
        doc,
        6,
        "Fix issues HR reports from re-processed batches, loans, half-day absence, calendar-day pay, and DTR uploads.",
    )
    add_heading(doc, "Pulse Biometric Collector", 3)
    add_numbered(
        doc,
        7,
        "Roll out Pulse Collector 1.0.10 where not yet updated. Confirm departments, DTR filter, and template download.",
    )
    add_numbered(
        doc,
        8,
        "Fix campus feedback on DTR header, weekday column, and department upload.",
    )

    add_para(doc, "Report date: 16 November 2026.")
    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    main()