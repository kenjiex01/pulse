#!/usr/bin/env python3
"""Generate user-friendly Word weekly progress report: Oct 26-Nov 3 progress / Nov 4-8 targets."""

from pathlib import Path

from docx import Document
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUT = Path(__file__).with_name(
    "People360-and-Collector-Progress-and-Target-Report-2026-11-04-to-11-08.docx"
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


def add_bullet(doc, text):
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Inches(0.25)
    p.paragraph_format.space_after = Pt(4)
    run = p.add_run(text)
    set_run_font(run, size=11)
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
    add_meta(doc, "Progress Period: October 26 - November 3, 2026")
    add_meta(doc, "Targets Period: November 4 - November 8, 2026")
    add_meta(doc, "Apps: People360 (school payroll and timekeeping) and Pulse Biometric Collector")

    add_heading(doc, "In plain words", 2)
    add_para(
        doc,
        "Last week through today we shipped People360 1.0.40, 1.0.41, and 1.0.42. HR can add a loan "
        "deduction inside a payroll batch and see it in loan payment history. The Edit Loan balance now "
        "matches the loans list after payroll has already deducted a payment. Disputes can recover overpaid "
        "days and overpaid overtime. If someone is late for more than half the shift, the day is a half-day "
        "absence (full Basic Income, then a half-day Absences deduction — not a late deduction). Use Payroll "
        "Calendar Days pays the full basic and deducts absences, late, and undertime from that cutoff's "
        "working days; rest days are not absences. Attendance Report follows the ARO workbook. Company memos "
        "and letters (Absences & Tardiness, attendance pattern, company property, PhilHealth, and Letters 1-5) "
        "follow the Word samples in preview and in the PDF. Pulse Collector 1.0.6 downloads a DTR time sheet.",
    )
    add_para(
        doc,
        "The rest of this week is for HR to compare those memos and letters with the Word files, then a "
        "desktop build that includes them. Still open from last week: a chairman payroll batch with no "
        "deductions, and one punch only (or time in with no time out) counted as absent. The Attendance "
        "Report still needs the rule that daily rate uses days the person actually came in, not the salary "
        "days per period.",
    )

    add_heading(doc, "What we finished — People360", 2)

    add_heading(doc, "Loans", 3)
    add_item(
        doc,
        "Loans tab on the payroll batch.",
        "HR can add a loan deduction on an employee in the batch. It shows in loan payment history, "
        "lowers the balance, and is included in net pay. Reprocessing does not create a second line for "
        "the same loan. Only lines HR added can be edited or deleted.",
    )
    add_item(
        doc,
        "Loan balance on Edit Loan.",
        "The balance includes amounts already deducted in payroll, so it matches the loans list. A save "
        "that would make the balance negative is rejected.",
    )

    add_heading(doc, "Payroll disputes", 3)
    add_item(
        doc,
        "Overpaid days and overpaid overtime.",
        "HR can file Over Payment - Days and Over Payment - Overtime for a date already paid, one employee "
        "at a time or by upload. On process these become deductions in the current batch. The same day "
        "cannot be both unpaid and overpaid for the same kind of pay.",
    )

    add_heading(doc, "Late that is really a half-day absence", 3)
    add_item(
        doc,
        "More than half a shift late.",
        "The day is Half-day Absent. Basic Income stays a full day. An Absences line of half a day is "
        "deducted. There is no separate late deduction for that day. On the attendance view, Late shows Absent.",
    )

    add_heading(doc, "Pay from the payroll calendar", 3)
    add_item(
        doc,
        "Use Payroll Calendar Days.",
        "When this is checked, Basic Income stays the full amount. Absences, late, and undertime are "
        "deductions, using the working days in that payroll calendar. Rest days are not absences, even "
        "with no punch. The hourly rate on the salary screen is Basic divided by (Days Per Period divided "
        "by 2) divided by Hours Per Day (for example 13,000 / 13 / 8 = 125).",
    )

    add_heading(doc, "Attendance Report", 3)
    add_item(
        doc,
        "Excel in the ARO layout.",
        "Timekeeping reports can generate an Attendance Report for selected employees and dates. Each "
        "person gets a worksheet. Each month shows tardiness, absent or half-day, and minutes late, with "
        "remarks for absence, holiday, and rest day.",
    )

    add_heading(doc, "Memos and letters", 3)
    add_item(
        doc,
        "Layouts matched to the Word samples.",
        "Preview and the PDF attachment use the same layout: Absences & Tardiness (Section 8 and Section 23, "
        "table no longer covers the paragraph under it), Attendance Pattern, Company Property (Section 19), "
        "PhilHealth Number, and Letters 1-5 (Via LBC on Letter 1, Via Registered Mail on Letters 2-5). "
        "These are in the app for preview. They are not yet in a desktop installer. The latest installer "
        "is 1.0.42, built before the letter layouts.",
    )

    add_heading(doc, "Desktop releases", 3)
    add_para(
        doc,
        "People360 1.0.40, 1.0.41, and 1.0.42 shipped as paired Mac and Windows installers, with automatic "
        "update. 1.0.41 includes calendar-day pay. 1.0.42 includes the loan balance that matches the loans list.",
    )

    add_heading(doc, "What we finished — Pulse Biometric Collector", 2)
    add_item(
        doc,
        "DTR download.",
        "Download DTR is an Excel time sheet: school header, date range, employee name, In/Out pairs "
        "through 6, and hours columns. One employee is one file. Several employees come as a zip. "
        "Released as Pulse Collector 1.0.6.",
    )

    add_heading(doc, "What we plan the rest of this week (November 4 - November 8)", 2)
    add_heading(doc, "People360 — Memos and letters", 3)
    add_numbered(doc, 1, "HR check: open Document Preview for Absences & Tardiness, Attendance Pattern, Company Property, PhilHealth, and Letters 1-5, and compare each with the Word sample (logo, header, and body).")
    add_numbered(doc, 2, "Send only after that check looks right.")
    add_numbered(doc, 3, "Desktop build that includes these layouts, for Mac and Windows, after HR accepts the preview.")
    add_heading(doc, "People360 — Still open from last week", 3)
    add_numbered(doc, 4, "Chairman batch: a special payroll batch for the chairman where statutory and other deductions are not applied, unless HR adds a line.")
    add_numbered(doc, 5, "Incomplete logs: if there is only one punch, or a time in and no time out, mark the day absent (not late).")
    add_numbered(doc, 6, "Attendance Report daily rate: daily rate = salary basis divided by days the employee actually came in during the period, not the days per period on the salary setup. Compare one campus file with the ARO workbook before rollout.")
    add_heading(doc, "People360 — Rollout", 3)
    add_numbered(doc, 7, "Update campuses that are still behind 1.0.42.")
    add_numbered(doc, 8, "Fix issues HR reports from loans, half-day absence, calendar-day pay, and the new memos.")
    add_heading(doc, "Pulse Biometric Collector", 3)
    add_numbered(doc, 9, "Roll out Pulse 1.0.6 and confirm DTR download.")

    add_para(doc, "Report date: 3 November 2026.")
    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    main()
