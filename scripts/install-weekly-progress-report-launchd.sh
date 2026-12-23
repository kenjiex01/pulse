#!/usr/bin/env bash
# Install a macOS LaunchAgent: Sunday 8:00 PM, and again at login on Monday if Sunday was missed.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PULSE_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
ISKOLARIS_ROOT="$(cd "${PULSE_ROOT}/.." && pwd)"
APP_SUPPORT="${HOME}/Library/Application Support/People360/weekly-progress-report"
RUNNER="${APP_SUPPORT}/weekly-progress-report.sh"
LABEL="com.people360.weekly-progress-report"
PLIST="${HOME}/Library/LaunchAgents/${LABEL}.plist"
LOG_DIR="${PULSE_ROOT}/storage/logs"
HOUR="${WEEKLY_PROGRESS_REPORT_HOUR:-20}"
MINUTE="${WEEKLY_PROGRESS_REPORT_MINUTE:-0}"

mkdir -p "${APP_SUPPORT}" "${LOG_DIR}" "${HOME}/Library/LaunchAgents"
cp "${SCRIPT_DIR}/weekly-progress-report.sh" "${RUNNER}"
chmod +x "${RUNNER}"

cat >"${PLIST}" <<EOF
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>Label</key>
    <string>${LABEL}</string>
    <key>ProgramArguments</key>
    <array>
        <string>/bin/bash</string>
        <string>${RUNNER}</string>
    </array>
    <key>EnvironmentVariables</key>
    <dict>
        <key>HOME</key>
        <string>${HOME}</string>
        <key>PEOPLE360_ISKOLARIS_ROOT</key>
        <string>${ISKOLARIS_ROOT}</string>
        <key>WEEKLY_PROGRESS_REPORT_HOUR</key>
        <string>${HOUR}</string>
        <key>PATH</key>
        <string>${HOME}/.local/bin:/opt/homebrew/bin:/usr/local/bin:/usr/bin:/bin</string>
    </dict>
    <key>RunAtLoad</key>
    <true/>
    <key>StartCalendarInterval</key>
    <dict>
        <key>Weekday</key>
        <integer>0</integer>
        <key>Hour</key>
        <integer>${HOUR}</integer>
        <key>Minute</key>
        <integer>${MINUTE}</integer>
    </dict>
    <key>StandardOutPath</key>
    <string>${LOG_DIR}/weekly-progress-report.launchd.log</string>
    <key>StandardErrorPath</key>
    <string>${LOG_DIR}/weekly-progress-report.launchd.log</string>
</dict>
</plist>
EOF

launchctl bootout "gui/$(id -u)/${LABEL}" 2>/dev/null || true
launchctl bootstrap "gui/$(id -u)" "${PLIST}"
launchctl enable "gui/$(id -u)/${LABEL}" 2>/dev/null || true

echo "Installed ${LABEL}: Sunday at ${HOUR}:$(printf '%02d' "${MINUTE}"), and at login on Monday if that report is missing."
echo "Runner: ${RUNNER}"
echo "Log: ${LOG_DIR}/weekly-progress-report.log"
echo "Stop: ${SCRIPT_DIR}/uninstall-weekly-progress-report-launchd.sh"
