#!/usr/bin/env python3
"""Generate user-friendly Word weekly progress report: Nov 24-30 progress / Dec 1-7 targets."""

from pathlib import Path

from docx import Document
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUT = Path(__file__).with_name(
    "People360-and-Collector-Progress-and-Target-Report-2026-12-01-to-12-07.docx"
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
    add_meta(doc, "Progress Period: November 24 - November 30, 2026")
    add_meta(doc, "Targets Period: December 1 - December 7, 2026")
    add_meta(doc, "Apps: People360 (school payroll and timekeeping) and Pulse Biometric Collector")

    add_heading(doc, "In plain words", 2)
    add_para(
        doc,
        "Since the last report we shipped People360 1.0.55 through 1.0.58. Payroll fixes landed for "
        "holiday pay, late and undertime on batches, and batch delete. HR can pull Employee Requests "
        "from Skolaris and have approved requests affect payroll. Teaching loads match the Skolaris "
        "Employee Attendance page. We added 13th Month payroll (posted batches, gross divided by 12). "
        "Approve from ISKOLARIS now finds profile updates hidden behind document rows.",
    )
    add_para(
        doc,
        "Pulse Biometric Collector had no new release in the progress week; campuses should stay on 1.0.10.",
    )
    add_para(
        doc,
        "This week we plan campus rollout of 1.0.58, a pilot 13th month batch, employee-request payroll "
        "checks, and finishing items still open from last week.",
    )

    add_heading(doc, "What we finished — People360", 2)

    add_heading(doc, "Updates", 3)
    add_item(
        doc,
        "People360 1.0.55 - 1.0.58.",
        "Mac and Windows installers with auto-update; Windows setup improvements on 1.0.55-1.0.56.",
    )

    add_heading(doc, "Payroll processing", 3)
    add_item(
        doc,
        "Holiday and basic pay.",
        "Legal vs special holiday rules; undertime and late aligned with Net Pay display without double deduction.",
    )
    add_item(doc, "Batch list.", "Delete non-posted batches from the batch table.")
    add_item(doc, "13th month.", "New pay calendar type; create batch with posted sources; gross / 12 on process.")

    add_heading(doc, "HR Employee Request", 3)
    add_item(
        doc,
        "Pull and payroll.",
        "List approved requests from Skolaris; unpaid effects apply once on process/reprocess.",
    )

    add_heading(doc, "Timekeeping / faculty loads", 3)
    add_item(
        doc,
        "Teaching load pull.",
        "Loads from Skolaris timekeeping attendance schedules; Employee Load tab uses the same data.",
    )

    add_heading(doc, "Employee profile / Skolaris sync", 3)
    add_item(
        doc,
        "Approve from ISKOLARIS.",
        "Full pending list per employee when document rows fill the feed; contact fields can be approved.",
    )
    add_item(doc, "Length of service.", "On employee list and credentials report.")

    add_heading(doc, "What we finished — Pulse Biometric Collector", 2)
    add_para(
        doc,
        "No new version November 24-30. 1.0.10 remains current.",
    )

    add_heading(doc, "What we plan this week (December 1 - December 7)", 2)
    add_heading(doc, "People360 — Rollout", 3)
    add_numbered(doc, 1, "Roll out People360 1.0.58; confirm payroll, Employee Request, and ISKOLARIS approve refresh.")
    add_numbered(
        doc,
        2,
        "13th month pilot: pay period, posted source batches for 2026, one processed batch vs HR worksheet.",
    )
    add_numbered(
        doc,
        3,
        "Employee Request payroll: pull approved requests and verify one batch picks up unpaid effects once.",
    )
    add_heading(doc, "People360 — Still open", 3)
    add_numbered(doc, 4, "Chairman batch without automatic statutory deductions unless HR adds lines.")
    add_numbered(doc, 5, "Attendance Report daily rate vs ARO workbook on one campus file.")
    add_numbered(doc, 6, "Faculty and staff allowance period; confirm ALWD.")
    add_heading(doc, "People360 — Support", 3)
    add_numbered(doc, 7, "Re-process faculty batches where loads or holidays still look wrong.")
    add_numbered(doc, 8, "Campus fixes on employee requests, 13th month, ISKOLARIS approve, government deductions.")
    add_heading(doc, "Pulse Biometric Collector", 3)
    add_numbered(doc, 9, "Roll out Pulse Collector 1.0.10 where not updated.")
    add_numbered(doc, 10, "Fix campus feedback on DTR header, weekday column, and department upload.")

    add_para(doc, "Report date: 1 December 2026.")
    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    main()