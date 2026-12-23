#!/usr/bin/env python3
"""Generate user-friendly Word weekly progress report: Dec 8-14 progress / Dec 15-21 targets."""

from pathlib import Path

from docx import Document
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUT = Path(__file__).with_name(
    "People360-and-Collector-Progress-and-Target-Report-2026-12-15-to-12-21.docx"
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
    add_meta(doc, "Progress Period: December 8 - December 14, 2026")
    add_meta(doc, "Targets Period: December 15 - December 21, 2026")
    add_meta(doc, "Apps: People360 (school payroll and timekeeping) and Pulse Biometric Collector")

    add_heading(doc, "In plain words", 2)
    add_para(
        doc,
        "Since the last report we shipped People360 1.0.60 through 1.0.62, fixed ISKOLARIS Approve all "
        "so bulk profile sync no longer times out, and hardened database restore when employee phone "
        "numbers are long. We corrected 13th month so holiday pay does not count toward the divide-by-12 "
        "amount, added the Perfect Attendance report (monthly grid plus PDF list per month), and built "
        "Special payroll for leave credits (leave days times daily rate as Basic Income; at least 1 year "
        "of service). 1.0.62 is the latest installer; it does not yet include holiday exclusion, Perfect "
        "Attendance, or Special payroll — those are queued for the next desktop build.",
    )
    add_para(doc, "Pulse Biometric Collector had no new release in the progress week; campuses should stay on 1.0.10.")
    add_para(
        doc,
        "Next week we plan 1.0.63 with the new reports and payroll features, rollout of 1.0.62, Skolaris "
        "server update for faster Approve all, 13th month and Special leave pilots with HR, and "
        "carry-forward payroll items.",
    )

    add_heading(doc, "What we finished — People360", 2)

    add_heading(doc, "Desktop releases", 3)
    add_item(doc, "People360 1.0.60.", "Approve all batching and Employee Request pull hardening.")
    add_item(doc, "People360 1.0.61.", "Approve all marks only saved profile fields; clearer errors.")
    add_item(
        doc,
        "People360 1.0.62.",
        "Wider employee phone columns for backup restore; Mac and Windows installers on GitHub.",
    )

    add_heading(doc, "ISKOLARIS Approve all", 3)
    add_item(
        doc,
        "Bulk approve reliability.",
        "Batched mark-applied; failed ISKOLARIS no longer fails the whole approve. Skolaris bulk API "
        "needs deploy on live ISKOLARIS for best speed.",
    )

    add_heading(doc, "13th month pay", 3)
    add_item(
        doc,
        "Holiday pay excluded.",
        "Gross from posted batches divided by 12, excluding Holiday Pay lines. Pending next installer after 1.0.62.",
    )

    add_heading(doc, "Timekeeping reports", 3)
    add_item(
        doc,
        "Perfect Attendance.",
        "Month range and categories; 1/0 grid in Excel; PDF list one month per page. Pending next installer.",
    )

    add_heading(doc, "Special payroll (leave credits)", 3)
    add_item(
        doc,
        "Calendar and batch.",
        "Special pay type; Leave Days only; pay as Basic Income; 1+ year service rule; include all eligible. "
        "Pending next installer.",
    )

    add_heading(doc, "What we finished — Pulse Biometric Collector", 2)
    add_para(doc, "No new version December 8-14. 1.0.10 remains current.")

    add_heading(doc, "What we plan this week (December 15 - December 21)", 2)
    add_heading(doc, "People360 — Build and rollout", 3)
    add_numbered(
        doc,
        1,
        "Build and publish People360 1.0.63 with holiday exclusion, Perfect Attendance, and Special leave payroll.",
    )
    add_numbered(doc, 2, "Roll out 1.0.62 where needed, then 1.0.63 when ready.")
    add_numbered(doc, 3, "Confirm GitHub Release assets and auto-update YAML for each version.")
    add_heading(doc, "People360 — Payroll pilots", 3)
    add_numbered(doc, 4, "13th month pilot with holiday pay excluded vs worksheets.")
    add_numbered(doc, 5, "Special leave pilot: calendar, batch, 1+ year list, Basic Income lines.")
    add_numbered(doc, 6, "Perfect Attendance: HR UAT vs sample faculty list.")
    add_heading(doc, "People360 — ISKOLARIS / HR", 3)
    add_numbered(doc, 7, "Deploy Skolaris bulk mark-applied on ISKOLARIS API server.")
    add_numbered(doc, 8, "Pull approved Employee Requests; verify payroll on process.")
    add_numbered(doc, 9, "Fix bad hire dates found during Special batch lists.")
    add_heading(doc, "People360 — Still open", 3)
    add_numbered(doc, 10, "Chairman batch without automatic statutory deductions unless HR adds lines.")
    add_numbered(doc, 11, "Attendance Report daily rate vs ARO workbook.")
    add_numbered(doc, 12, "Faculty and staff allowance period; confirm ALWD.")
    add_heading(doc, "People360 — Support", 3)
    add_numbered(doc, 13, "Re-process faculty batches where loads or holidays still look wrong.")
    add_numbered(doc, 14, "Campus support on 13th month, employee request pull, government deductions.")
    add_heading(doc, "Pulse Biometric Collector", 3)
    add_numbered(doc, 15, "Roll out Pulse Collector 1.0.10 where not updated.")
    add_numbered(doc, 16, "Fix campus feedback on DTR header, weekday column, and department upload.")

    add_para(doc, "Report date: 13 December 2026.")
    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    main()