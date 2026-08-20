#!/usr/bin/env bash
#
# patchmon_checkin.sh - daily check-in probe for Patchmon (Linux). FIRST DRAFT.
#
# Collects the observed-state facts from the check-in design (ant note
# patchmon-yYpms) and prints the JSON envelope to stdout. It does not POST
# anywhere yet - the endpoint does not exist. When it does, this folds into
# record_patched.sh as a second mode rather than staying a separate script.
#
# Design notes baked in:
#   - Facts only, no interpretation: the server owns all matching.
#   - Process names come from the kernel's comm field, which truncates at
#     15 characters. Server-side patterns must be prefix-tolerant.
#   - Kernel threads (children of PID 2) are excluded from the process list.
#   - Container workloads appear in the process list only as their runtime
#     (python, node, ...), so container name+image pairs are reported
#     whenever docker is present.
#   - Package sections are apt-only for now. On non-apt systems "manager"
#     is "none" and the zero counts must NOT be read as "nothing pending".
#   - No jq dependency: the first test box did not have it, so fleet boxes
#     will not either. JSON is assembled with a minimal escaper; all values
#     are machine-generated tokens, not free text.
#
# Manual test checklist (no automated bash tests, as record_patched.sh):
#   1. Debian box with docker     -> all sections populated, `| jq .` parses.
#   2. Box without docker         -> "containers": [] and exit 0.
#   3. Non-apt box                -> packages.manager "none", empty lists.
#   4. Box never apt-updated      -> lists_age_seconds large, not an error.

set -euo pipefail

json_escape() {
    local s=$1
    s=${s//\\/\\\\}
    s=${s//\"/\\\"}
    s=${s//$'\t'/\\t}
    s=${s//$'\r'/}
    printf '%s' "$s"
}

# Newline-separated stdin -> ["a","b",...]
json_string_array() {
    local first=1 line out='['
    while IFS= read -r line; do
        [ -n "${line}" ] || continue
        [ "${first}" -eq 1 ] || out+=','
        out+='"'"$(json_escape "${line}")"'"'
        first=0
    done
    printf '%s]' "${out}"
}

# Tab-separated "name<TAB>image" stdin -> [{"name":...,"image":...},...]
json_container_array() {
    local first=1 name image out='['
    while IFS=$'\t' read -r name image; do
        [ -n "${name}" ] || continue
        [ "${first}" -eq 1 ] || out+=','
        out+='{"name":"'"$(json_escape "${name}")"'","image":"'"$(json_escape "${image}")"'"}'
        first=0
    done
    printf '%s]' "${out}"
}

# Space-separated "package version" stdin -> [{"name":...,"version":...},...]
json_package_array() {
    local first=1 name version out='['
    while read -r name version; do
        [ -n "${name}" ] || continue
        [ "${first}" -eq 1 ] || out+=','
        out+='{"name":"'"$(json_escape "${name}")"'","version":"'"$(json_escape "${version}")"'"}'
        first=0
    done
    printf '%s]' "${out}"
}

FQDN="$(hostname -f 2>/dev/null || hostname)"
COLLECTED_AT="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
KERNEL="$(uname -r)"
PRETTY_NAME="$(. /etc/os-release 2>/dev/null && printf '%s' "${PRETTY_NAME:-unknown}")"

# Producers are guarded with "|| true" because pipefail is set and an
# empty/failed producer (no systemd, no matches today, daemon down) is a
# normal outcome, not an error.
SERVICES_JSON="$( (systemctl list-units --type=service --state=running --plain --no-legend 2>/dev/null || true) | awk '{print $1}' | json_string_array)"

PROCESSES_JSON="$(ps --ppid 2 -p 2 --deselect -o comm= | sort -u | json_string_array)"

CONTAINERS_JSON='[]'
if command -v docker >/dev/null 2>&1; then
    CONTAINERS_JSON="$( (docker ps --format '{{.Names}}\t{{.Image}}' 2>/dev/null || true) | json_container_array)"
fi

PKG_MANAGER="none"
UPDATED_JSON='[]'
PENDING_COUNT=0
PENDING_SECURITY_COUNT=0
LISTS_AGE_SECONDS=null

if command -v apt-get >/dev/null 2>&1; then
    PKG_MANAGER="apt"

    # dpkg.log lines: "2026-08-20 06:25:01 upgrade pkg:arch oldver newver".
    # The log rotates monthly, so the current file always covers today.
    UPDATED_JSON="$( (grep "^$(date +%Y-%m-%d) ..:..:.. upgrade " /var/log/dpkg.log 2>/dev/null || true) | awk '{print $4, $6}' | json_package_array)"

    UPGRADABLE="$(apt list --upgradable 2>/dev/null | grep 'upgradable from' || true)"
    if [ -n "${UPGRADABLE}" ]; then
        PENDING_COUNT="$(printf '%s\n' "${UPGRADABLE}" | grep -c .)"
        PENDING_SECURITY_COUNT="$(printf '%s\n' "${UPGRADABLE}" | grep -c security || true)"
    fi

    # Pending counts are only as fresh as the last "apt update", which the
    # OS's apt-daily timer runs; we report the age rather than updating.
    if [ -d /var/lib/apt/lists ]; then
        LISTS_AGE_SECONDS="$(( $(date +%s) - $(stat -c %Y /var/lib/apt/lists) ))"
    fi
fi

printf '{"fqdn":"%s","os_type":"linux","collected_at":"%s","os":{"pretty_name":"%s","kernel":"%s"},"services":%s,"processes":%s,"containers":%s,"packages":{"manager":"%s","updated_today":%s,"pending_count":%s,"pending_security_count":%s,"lists_age_seconds":%s}}\n' \
    "$(json_escape "${FQDN}")" \
    "${COLLECTED_AT}" \
    "$(json_escape "${PRETTY_NAME}")" \
    "$(json_escape "${KERNEL}")" \
    "${SERVICES_JSON}" \
    "${PROCESSES_JSON}" \
    "${CONTAINERS_JSON}" \
    "${PKG_MANAGER}" \
    "${UPDATED_JSON}" \
    "${PENDING_COUNT}" \
    "${PENDING_SECURITY_COUNT}" \
    "${LISTS_AGE_SECONDS}"
