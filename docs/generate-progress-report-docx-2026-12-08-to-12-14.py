#!/usr/bin/env python3
"""Generate user-friendly Word weekly progress report: Dec 1-7 progress / Dec 8-14 targets."""

from pathlib import Path

from docx import Document
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUT = Path(__file__).with_name(
    "People360-and-Collector-Progress-and-Target-Report-2026-12-08-to-12-14.docx"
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
    add_meta(doc, "Progress Period: December 1 - December 7, 2026")
    add_meta(doc, "Targets Period: December 8 - December 14, 2026")
    add_meta(doc, "Apps: People360 (school payroll and timekeeping) and Pulse Biometric Collector")

    add_heading(doc, "In plain words", 2)
    add_para(
        doc,
        "Since the last report we shipped People360 1.0.59, fixed the 13th Month payroll calendar tab, "
        "and improved Employee Request pull from Skolaris (smaller pages, longer timeout, JWT fallback). "
        "Campuses piloting 13th month learned that posted regular batches are required before creating a "
        "13th month batch, and that Post does not auto-send payslips.",
    )
    add_para(
        doc,
        "Pulse Biometric Collector had no new release in the progress week; campuses should stay on 1.0.10.",
    )
    add_para(
        doc,
        "Next week we plan 1.0.59 rollout, complete GitHub auto-update assets for 1.0.59, 13th month pilot "
        "after posting sources, stable Employee Request pull, and carry-forward payroll items.",
    )

    add_heading(doc, "What we finished — People360", 2)

    add_heading(doc, "Desktop release", 3)
    add_item(
        doc,
        "People360 1.0.59.",
        "13th Month calendar route fix; installers on Mac and Windows; GitHub publish timeout improvement.",
    )

    add_heading(doc, "13th month pay", 3)
    add_item(
        doc,
        "Payroll calendar.",
        "13th Month tab no longer 404s.",
    )
    add_item(
        doc,
        "Operations.",
        "Source batches must be Posted; 13TH line has no WHT; payslip is manual from Payslip tab.",
    )

    add_heading(doc, "HR Employee Request", 3)
    add_item(
        doc,
        "Pull reliability.",
        "Pagination, timeout, Pulse API with JWT fallback, incremental sync, strip signatures from list JSON.",
    )

    add_heading(doc, "What we finished — Pulse Biometric Collector", 2)
    add_para(doc, "No new version December 1-7. 1.0.10 remains current.")

    add_heading(doc, "What we plan this week (December 8 - December 14)", 2)
    add_heading(doc, "People360 — Rollout", 3)
    add_numbered(doc, 1, "Roll out People360 1.0.59; confirm 13th Month calendar and 1.0.58 payroll fixes.")
    add_numbered(doc, 2, "Confirm GitHub v1.0.59 release assets for auto-update.")
    add_numbered(
        doc,
        3,
        "13th month pilot: post source batches, create batch, process, validate gross / 12.",
    )
    add_heading(doc, "People360 — HR Employee Request", 3)
    add_numbered(doc, 4, "Pull approved after Skolaris approvals; verify Effect and payroll on process.")
    add_numbered(doc, 5, "Pulse API employee_requests sync scope or JWT credentials on each campus.")
    add_heading(doc, "People360 — Still open", 3)
    add_numbered(doc, 6, "Chairman batch without automatic statutory deductions unless HR adds lines.")
    add_numbered(doc, 7, "Attendance Report daily rate vs ARO workbook.")
    add_numbered(doc, 8, "Faculty and staff allowance period; confirm ALWD.")
    add_heading(doc, "People360 — Support", 3)
    add_numbered(doc, 9, "Re-process faculty batches where loads or holidays still look wrong.")
    add_numbered(
        doc,
        10,
        "Campus fixes on 13th month, employee request pull, ISKOLARIS approve, government deductions.",
    )
    add_heading(doc, "Pulse Biometric Collector", 3)
    add_numbered(doc, 11, "Roll out Pulse Collector 1.0.10 where not updated.")
    add_numbered(doc, 12, "Fix campus feedback on DTR header, weekday column, and department upload.")

    add_para(doc, "Report date: 7 December 2026.")
    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    main()