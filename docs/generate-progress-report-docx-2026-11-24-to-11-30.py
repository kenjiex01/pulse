#!/usr/bin/env python3
"""Generate user-friendly Word weekly progress report: Nov 17-23 progress / Nov 24-30 targets."""

from pathlib import Path

from docx import Document
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUT = Path(__file__).with_name(
    "People360-and-Collector-Progress-and-Target-Report-2026-11-24-to-11-30.docx"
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
    add_meta(doc, "Progress Period: November 17 - November 23, 2026")
    add_meta(doc, "Targets Period: November 24 - November 30, 2026")
    add_meta(doc, "Apps: People360 (school payroll and timekeeping) and Pulse Biometric Collector")

    add_heading(doc, "In plain words", 2)
    add_para(
        doc,
        "Since the last report we shipped People360 1.0.50 through 1.0.52. HR can keep standing "
        "deductions on an employee file and have them taken in payroll only when that deduction type "
        "is checked on the pay period. Late Details on a batch now explains break late separately "
        "from time-in late and lists the punch logs HR expects. Memos are faster to use: search filters "
        "the list you already loaded; Apply Filters runs in one pass; preview matches company letterhead; "
        "Memo Setup can set the next control number; Sent memos lists everything already mailed with "
        "preview and search.",
    )
    add_para(
        doc,
        "At the start of this target week we also published 1.0.53 and 1.0.54 (automatic update): "
        "faculty memo and load rules, legal-holiday pay only on legal holidays, faculty basic pay from "
        "teaching loads only, Net Pay on the batch employee list, and an employment-type switch for "
        "government deductions.",
    )
    add_para(
        doc,
        "Pulse Biometric Collector had no new release in the progress week; campuses should stay on "
        "1.0.10. This week we plan campus rollout of 1.0.53 / 1.0.54, re-process faculty batches where "
        "basic was wrong without loads, finish items still open from last week, and Collector 1.0.10 "
        "where not yet installed.",
    )

    add_heading(doc, "What we finished — People360", 2)

    add_heading(doc, "Updates", 3)
    add_item(
        doc,
        "People360 1.0.50 - 1.0.52.",
        "Mac and Windows installers built and published for automatic update.",
    )

    add_heading(doc, "Employee profile", 3)
    add_item(
        doc,
        "Deductions tab.",
        "Standing deductions (not loans) with amortization; payroll takes them only when the type is "
        "checked on the pay period. Government and attendance deductions cannot be added here.",
    )

    add_heading(doc, "Payroll batch attendance", 3)
    add_item(
        doc,
        "Late Details.",
        "Shows break late vs time-in late with punch breakdown; break minutes match the clock display "
        "(seconds dropped).",
    )

    add_heading(doc, "Memos and company documents", 3)
    add_item(
        doc,
        "Memo list.",
        "Search and paging on loaded employees; Apply Filters is the only heavy database pass.",
    )
    add_item(
        doc,
        "Preview and control numbers.",
        "Preview matches company letterhead; Memo Setup sets next control number; one control number "
        "per multi-employee company-document send.",
    )
    add_item(doc, "Sent memos tab.", "Searchable list with preview of what was sent.")

    add_heading(doc, "Shipped at week boundary (rollout now)", 3)
    add_para(
        doc,
        "1.0.53 and 1.0.54: faculty memo/load and absent rules; legal-only unworked HOLI; faculty basic "
        "from teaching loads only; Net Pay on batch list; employment-type government deduction toggle.",
    )

    add_heading(doc, "What we finished — Pulse Biometric Collector", 2)
    add_para(
        doc,
        "No new version November 17-23. 1.0.10 remains current (departments, DTR filter, weekday column, "
        "fixed template download).",
    )

    add_heading(doc, "What we plan this week (November 24 - November 30)", 2)
    add_heading(doc, "People360 — Rollout", 3)
    add_numbered(
        doc,
        1,
        "Roll out People360 1.0.54 (or auto-update to 1.0.53+). Confirm memo sent tab, batch Net Pay, "
        "and faculty batch re-process where basic was wrong without loads.",
    )
    add_numbered(
        doc,
        2,
        "HR check: test memos and company documents; confirm control numbers and letterhead on preview and PDF.",
    )
    add_heading(doc, "People360 — Still open", 3)
    add_numbered(
        doc,
        3,
        "Chairman batch without automatic statutory and other deductions unless HR adds lines manually.",
    )
    add_numbered(
        doc,
        4,
        "Attendance Report daily rate: salary basis divided by actual days present; validate against ARO workbook.",
    )
    add_numbered(
        doc,
        5,
        "Allowance and consultation: one faculty and one staff allowance period; confirm ALWD matches HR expectations.",
    )
    add_heading(doc, "People360 — Support", 3)
    add_numbered(
        doc,
        6,
        "Re-process faculty batches after 1.0.54 where there was no teaching load but basic came from time logs.",
    )
    add_numbered(
        doc,
        7,
        "Fix campus issues on employee deductions, memos, break late, and employment-type government deductions.",
    )
    add_heading(doc, "Pulse Biometric Collector", 3)
    add_numbered(
        doc,
        8,
        "Roll out Pulse Collector 1.0.10 where not yet updated. Confirm departments, DTR filter, and template download.",
    )
    add_numbered(
        doc,
        9,
        "Fix campus feedback on DTR header, weekday column, and department upload.",
    )

    add_para(doc, "Report date: 25 November 2026.")
    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    main()