#!/usr/bin/env python3
"""Generate user-friendly Word weekly progress report: Dec 15-27 progress / Dec 28-Jan 3 targets."""

from pathlib import Path

from docx import Document
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUT = Path(__file__).with_name(
    "People360-and-Collector-Progress-and-Target-Report-2026-12-28-to-01-03.docx"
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
    add_meta(doc, "Progress Period: December 15 - December 27, 2026")
    add_meta(doc, "Targets Period: December 28, 2026 - January 3, 2027")
    add_meta(doc, "Apps: People360 (school payroll and timekeeping) and Pulse Biometric Collector")

    add_heading(doc, "In plain words", 2)
    add_para(
        doc,
        "Since the last report we delivered People360 1.0.63 with 13th month (holiday pay excluded), "
        "Perfect Attendance report, Special leave payroll, and stronger ISKOLARIS Approve all. "
        "Campuses on 1.0.62 or older should upgrade to 1.0.63.",
    )
    add_para(doc, "Pulse Biometric Collector had no new release; stay on 1.0.10.")
    add_para(
        doc,
        "Next week we focus on rollout and bug fixes users can see: wrong payroll lines, approve errors, "
        "empty calendars when uploads stopped, and report or DTR issues from campuses.",
    )

    add_heading(doc, "What we finished — People360", 2)
    add_heading(doc, "Desktop release", 3)
    add_item(
        doc,
        "People360 1.0.63.",
        "Shipped 23 December 2026; Mac DMG and Windows EXE on GitHub with auto-update feed.",
    )
    add_heading(doc, "ISKOLARIS Approve all", 3)
    add_item(
        doc,
        "Clearer bulk approve.",
        "Smaller per-employee steps; clearer errors instead of generic Server Error. "
        "ISKOLARIS bulk mark-applied on server still recommended at scale.",
    )
    add_heading(doc, "13th month, reports, Special leave", 3)
    add_item(doc, "13th month.", "Holiday pay excluded from divide-by-12 base in 1.0.63.")
    add_item(doc, "Perfect Attendance.", "1/0 grid in Excel; PDF list per month in 1.0.63.")
    add_item(
        doc,
        "Special payroll.",
        "Leave days as Basic Income; include all eligible with 1+ year service in 1.0.63.",
    )
    add_heading(doc, "Support", 3)
    add_item(
        doc,
        "Blank December calendars.",
        "Often missing cloud punches from campus collector upload, not a broken Pull button.",
    )

    add_heading(doc, "What we finished — Pulse Biometric Collector", 2)
    add_para(doc, "No new version December 15-27. 1.0.10 remains current.")

    add_heading(doc, "What we plan this week (bug fixes and validation)", 2)
    add_heading(doc, "People360 — Rollout", 3)
    add_numbered(doc, 1, "Roll out 1.0.63 where campuses are still on 1.0.62 or older.")
    add_numbered(doc, 2, "Fix Mac auto-update if 1.0.63 does not download (GitHub macOS assets).")
    add_numbered(doc, 3, "Approve all: fix remaining bulk failures per campus.")
    add_heading(doc, "People360 — Payroll bugs users may report", 3)
    add_numbered(doc, 4, "13th month totals still including holiday pay after upgrade.")
    add_numbered(doc, 5, "Special leave: wrong counts, lines, or 1+ year eligibility.")
    add_numbered(doc, 6, "Chairman batch: unwanted statutory deductions.")
    add_numbered(doc, 7, "Faculty batches: wrong teaching load or holiday lines.")
    add_numbered(doc, 8, "Attendance Report daily rate vs ARO workbook.")
    add_numbered(doc, 9, "Allowance / consultation (ALWD) wrong or missing lines.")
    add_heading(doc, "People360 — Timekeeping and data", 3)
    add_numbered(doc, 10, "Perfect Attendance wrong vs HR manual list.")
    add_numbered(doc, 11, "Blank calendar: collector upload plus clearer messaging if needed.")
    add_numbered(doc, 12, "Bad hire dates breaking eligibility lists.")
    add_heading(doc, "People360 — ISKOLARIS", 3)
    add_numbered(doc, 13, "Employee Request pull or payroll on process wrong after approval.")
    add_numbered(doc, 14, "Government deductions wrong for employment type.")
    add_heading(doc, "Pulse Biometric Collector", 3)
    add_numbered(doc, 15, "Roll out 1.0.10 where uploads never reach the cloud.")
    add_numbered(doc, 16, "Fix DTR header, weekday column, or department upload if reported broken.")

    add_para(doc, "Report date: 27 December 2026.")
    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    main()