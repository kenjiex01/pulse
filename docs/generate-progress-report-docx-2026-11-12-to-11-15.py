#!/usr/bin/env python3
"""Generate user-friendly Word weekly progress report: Nov 4-11 progress / Nov 12-15 targets."""

from pathlib import Path

from docx import Document
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUT = Path(__file__).with_name(
    "People360-and-Collector-Progress-and-Target-Report-2026-11-12-to-11-15.docx"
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
    add_meta(doc, "Progress Period: November 4 - November 11, 2026")
    add_meta(doc, "Targets Period: November 12 - November 15, 2026")
    add_meta(doc, "Apps: People360 (school payroll and timekeeping) and Pulse Biometric Collector")

    add_heading(doc, "In plain words", 2)
    add_para(
        doc,
        "Since the last report we shipped People360 1.0.43, which opens faster. Company memos and "
        "letters now keep the school name on one line, with V.V. Soliven Avenue II, Cainta, Rizal "
        "centered under it. The PDF that arrives by email matches the on-screen preview. People360 "
        "1.0.44 includes that header and replaces older company documents with the nine current memos "
        "and letters. The Mac and Windows installers are ready on this computer. Automatic update for "
        "1.0.44 is not live yet, so other PCs stay on 1.0.43 until that upload is finished. Pulse "
        "Collector 1.0.7 through 1.0.10 are published: each campus can fill its own DTR header, the "
        "time sheet shows the weekday, and departments can be assigned, filtered, and uploaded. "
        "Download template no longer freezes the screen.",
    )
    add_para(
        doc,
        "The rest of this week is to publish People360 1.0.44 so campuses receive the letterhead, and "
        "to roll out Pulse Collector 1.0.10. Still open: a chairman payroll batch with no deductions, "
        "one punch only (or time in with no time out) counted as absent, and the Attendance Report rule "
        "that daily rate uses days the person actually came in.",
    )

    add_heading(doc, "What we finished — People360", 2)

    add_heading(doc, "Faster open", 3)
    add_item(
        doc,
        "People360 1.0.43.",
        "The window no longer waits while the app rebuilds itself every time it opens. This version "
        "is available for automatic update.",
    )

    add_heading(doc, "Company memos and letters", 3)
    add_item(
        doc,
        "Header matches the preview and the email.",
        "The school name and the Cainta address no longer sit on top of the logo. The name stays on "
        "one line. The address is centered under it in the preview and in the PDF that is emailed. "
        "This covers Absences & Tardiness, attendance, company property, PhilHealth, and Letters 1-5. "
        "Sample PDFs were sent so HR can compare them with the Word files.",
    )
    add_item(
        doc,
        "Nine current documents on the next update.",
        "When a campus installs the update, other company documents are removed and these nine "
        "templates are loaded: Absences & Tardiness, Attendance, Company Property, PhilHealth, and "
        "Letters 1-5. A document that was already sent stays hidden so its send history remains.",
    )
    add_item(
        doc,
        "People360 1.0.44.",
        "Mac and Windows installers are built on this computer. Automatic update is not finished, so "
        "campuses do not receive 1.0.44 by themselves yet.",
    )

    add_heading(doc, "What we finished — Pulse Biometric Collector", 2)
    add_item(
        doc,
        "1.0.7 — Campus DTR header.",
        "Each campus can type its own address, contact number, email, and website. Those lines print "
        "on the downloaded time sheet. A blank field stays blank. Download still works, and the screen "
        "reminds which lines are empty.",
    )
    add_item(
        doc,
        "1.0.8 — Weekday on the time sheet.",
        "Each date has the day beside it, such as Monday.",
    )
    add_item(
        doc,
        "1.0.9 — Departments.",
        "There is a Departments screen for adding, renaming, and removing names. A department that is "
        "already assigned to someone cannot be removed. Adding a user requires a department. Download "
        "template already lists each User ID and name; the campus fills only the Department column and "
        "uploads it. A blank cell is skipped. An unknown department name is rejected. A different name "
        "replaces the saved one, and the previous department and the new one are recorded. Device users "
        "and Download DTR can be filtered by department.",
    )
    add_item(
        doc,
        "1.0.10 — Clearer upload, download no longer stuck.",
        "Download template saves the file and the waiting screen goes away. Choose File sits inside "
        "the Upload department box, separate from Download template. This version is published for "
        "automatic update.",
    )

    add_heading(doc, "What we plan the rest of this week (November 12 - November 15)", 2)
    add_heading(doc, "People360 — Company documents", 3)
    add_numbered(doc, 1, "Publish People360 1.0.44 so campuses receive the centered letterhead and the nine memos and letters by automatic update.")
    add_numbered(doc, 2, "HR check: compare the emailed PDFs with the Word samples and report anything that is still off.")
    add_heading(doc, "People360 — Still open", 3)
    add_numbered(doc, 3, "Chairman batch: a special payroll batch for the chairman where statutory and other deductions are not applied, unless HR adds a line.")
    add_numbered(doc, 4, "Incomplete logs: if there is only one punch, or a time in and no time out, mark the day absent (not late).")
    add_numbered(doc, 5, "Attendance Report daily rate: daily rate = salary basis divided by days the employee actually came in during the period, not the days per period on the salary setup. Compare one campus file with the ARO workbook before rollout.")
    add_heading(doc, "People360 — Rollout", 3)
    add_numbered(doc, 6, "Update campuses that are still behind 1.0.43. Move them to 1.0.44 once automatic update is live.")
    add_numbered(doc, 7, "Fix issues HR reports from the new memos, the letterhead, loans, half-day absence, and calendar-day pay.")
    add_heading(doc, "Pulse Biometric Collector", 3)
    add_numbered(doc, 8, "Roll out Pulse Collector 1.0.10. Leave the app open until it restarts by itself. Confirm departments, the DTR department filter, and Download template.")
    add_numbered(doc, 9, "Fix issues campuses report from the DTR header, the weekday column, and department upload.")

    add_para(doc, "Report date: 11 November 2026.")
    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    main()
