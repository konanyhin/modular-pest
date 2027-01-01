#!/usr/bin/env bash
# Copies the shared files of this package to another modular-* package, or compares them with --check.
# Usage: sync-shared.sh [--check] <path to the other package>
set -euo pipefail

check=false
if [[ "${1:-}" == "--check" ]]; then
    check=true
    shift
fi

source=$(git -C "$(dirname "${BASH_SOURCE[0]}")" rev-parse --show-toplevel)
target=$(git -C "${1:?Usage: sync-shared.sh [--check] <path to the other package>}" rev-parse --show-toplevel)

shared=(
    .agents/mcp_config.json
    .agents/skills/code-review
    .agents/skills/codebase-design
    .agents/skills/diagnosing-bugs
    .agents/skills/maintaining-modular-packages
    .agents/skills/pr
    .agents/skills/tdd
    .agents/skills/writing-for-agents
    .claude/skills
    .commitlintrc.json
    .editorconfig
    .gitattributes
    .github
    .gitignore
    .mcp.json
    LICENSE.md
    boost.json
    phpunit.xml.dist
    pint.json
    rector.php
    skills-lock.json
    testbench.yaml
    workbench/config/boost.php
)

if [[ "$source" == "$target" ]]; then
    echo "The other package is this package: $target" >&2
    exit 2
fi

if [[ "$check" == false ]]; then
    if [[ -n "$(git -C "$target" status --porcelain)" ]]; then
        echo "Commit or stash the changes in $target first." >&2
        exit 2
    fi

    for file in "${shared[@]}"; do
        rm -rf "${target:?}/$file"
        mkdir -p "$(dirname "$target/$file")"
        cp -PR "$source/$file" "$target/$file"
    done
fi

different=0
report() {
    echo "Different: $1"
    different=1
}

for file in "${shared[@]}"; do
    diff -r --no-dereference "$source/$file" "$target/$file" >/dev/null 2>&1 || report "$file"
done

composer_scripts() {
    php -r 'echo json_encode(json_decode(file_get_contents($argv[1]), true)["scripts"] ?? null);' "$1/composer.json"
}

rules() {
    sed -n '/^## Rules$/,/^## /p' "$1/AGENTS.md"
}

[[ "$(composer_scripts "$source")" == "$(composer_scripts "$target")" ]] || report "scripts in composer.json"
[[ "$(rules "$source")" == "$(rules "$target")" ]] || report "Rules in AGENTS.md"

exit "$different"
