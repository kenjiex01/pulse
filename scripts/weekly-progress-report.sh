#!/usr/bin/env bash
# Write the weekly People360 + Biometric Collector progress and targets report.
# Sunday at 8:00 PM, or Monday at login when Sunday's report was not written.
set -euo pipefail

ISKOLARIS_ROOT="${PEOPLE360_ISKOLARIS_ROOT:-}"
if [[ -z "${ISKOLARIS_ROOT}" ]]; then
  SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
  ISKOLARIS_ROOT="$(cd "${SCRIPT_DIR}/../.." && pwd)"
fi

PULSE_DOCS="${ISKOLARIS_ROOT}/pulse/docs"
LOG_DIR="${ISKOLARIS_ROOT}/pulse/storage/logs"
LOG_FILE="${LOG_DIR}/weekly-progress-report.log"
DRY_RUN=0

if [[ "${1:-}" == "--dry-run" ]]; then
  DRY_RUN=1
fi

mkdir -p "${LOG_DIR}"

log() {
  printf '%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" | tee -a "${LOG_FILE}"
}

# Week ending on the most recent Sunday, including today when today is Sunday.
# Run on Sunday at or after 8:00 PM, or any time Monday if that report is still missing.
read -r should_run progress_start progress_end targets_start targets_end targets_end_short < <(
  python3 - <<'PY'
import os
from datetime import datetime, timedelta
now = datetime.now()
hour = int(os.environ.get("WEEKLY_PROGRESS_REPORT_HOUR", "20"))
progress_end = now.date() - timedelta(days=(now.weekday() + 1) % 7)
progress_start = progress_end - timedelta(days=6)
targets_start = progress_end + timedelta(days=1)
targets_end = progress_end + timedelta(days=7)
sunday_night = now.weekday() == 6 and now.hour >= hour
monday_catchup = now.weekday() == 0
should_run = "run" if sunday_night or monday_catchup else "skip"
print(
    should_run,
    progress_start.isoformat(),
    progress_end.isoformat(),
    targets_start.isoformat(),
    targets_end.isoformat(),
    targets_end.strftime("%m-%d"),
)
PY
)
base="People360-and-Collector-Progress-and-Target-Report-${targets_start}-to-${targets_end_short}"

log "progress ${progress_start} to ${progress_end}; targets ${targets_start} to ${targets_end}"

if [[ "${should_run}" != "run" ]]; then
  log "skip: not Sunday night and not Monday"
  exit 0
fi

if [[ -f "${PULSE_DOCS}/${base}.docx" ]]; then
  log "skip: ${base}.docx already exists"
  exit 0
fi

if [[ "${DRY_RUN}" -eq 1 ]]; then
  log "dry-run: would write ${PULSE_DOCS}/${base}.md and .docx"
  exit 0
fi

export PATH="${HOME}/.local/bin:/opt/homebrew/bin:/usr/local/bin:/usr/bin:/bin:${PATH:-}"

if ! command -v cursor-agent >/dev/null 2>&1; then
  log "error: cursor-agent is not on PATH"
  exit 1
fi

prompt="$(cat <<EOF
Write this week's People360 and Pulse Biometric Collector progress and targets report for HR and campus staff. Do not commit.

Progress period: ${progress_start} through ${progress_end}.
Targets period: ${targets_start} through ${targets_end}.

Follow the writing rules in .cursor/rules/progress-report.mdc. Use People360 for the payroll app and Pulse Biometric Collector for the time-clock app. Plain language only. Do not mention deleted-log backups, or that month-end cleanup keeps the time clock log.

Read pulse/docs/changelog/ and biometric-collector/docs/changelog/ for the progress period, and the latest People360-and-Collector-Progress-and-Target-Report markdown so unfinished targets carry forward.

Create these files under pulse/docs/:
- ${base}.md
- generate-progress-report-docx-${targets_start}-to-${targets_end_short}.py
- ${base}.docx by running that Python script

Match the structure of the latest report: In plain words, What we finished, What we plan this week. Append one entry to pulse/docs/changelog/ for today. Do not overwrite an existing report for this targets week.
EOF
)"

log "starting cursor-agent"
cd "${ISKOLARIS_ROOT}"
cursor-agent -p --force --trust --workspace "${ISKOLARIS_ROOT}" --output-format text "${prompt}" >>"${LOG_FILE}" 2>&1
log "finished"
