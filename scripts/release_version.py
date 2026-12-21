"""Preview or apply the next stable Imazeo plugin version."""

import argparse
import re
import subprocess
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
VERSION = r"(?P<version>(?:0|[1-9][0-9]*)(?:\.(?:0|[1-9][0-9]*)){2})"
FIELDS = {
    "imazeo.php": re.compile(rf"^ \* Version: {VERSION}$", re.MULTILINE),
    "readme.txt": re.compile(rf"^Stable tag: {VERSION}$", re.MULTILINE),
    "languages/imazeo.pot": re.compile(rf'^"Project-Id-Version: Imazeo {VERSION}\\n"$', re.MULTILINE),
    "includes/class-navigation.php": re.compile(
        rf"wp_enqueue_style\(\s*'imazeo-admin',.*?,\s*'{VERSION}'\s*\)"
    ),
    "includes/class-workspace.php": re.compile(
        rf"wp_enqueue_script\(\s*'imazeo-media-picker',.*?,\s*'{VERSION}',\s*true\s*\)"
    ),
}


def read_version(root: Path) -> tuple[str, dict[str, str]]:
    sources = {name: (root / name).read_text(encoding="utf-8") for name in FIELDS}
    versions = {}
    for name, pattern in FIELDS.items():
        matches = list(pattern.finditer(sources[name]))
        if len(matches) != 1:
            raise ValueError(f"Expected one stable version field in {name}.")
        versions[name] = matches[0]["version"]
    if len(set(versions.values())) != 1:
        details = ", ".join(f"{name}={value}" for name, value in versions.items())
        raise ValueError(f"Plugin version fields disagree: {details}.")
    return versions["imazeo.php"], sources


def next_version(version: str, bump: str) -> str:
    major, minor, patch = map(int, version.split("."))
    if bump == "patch":
        return f"{major}.{minor}.{patch + 1}"
    if bump == "minor":
        return f"{major}.{minor + 1}.0"
    if bump == "major":
        return f"{major + 1}.0.0"
    return version


def changed_areas(version: str) -> str:
    """Describe changed components without publishing raw commit messages."""
    paths = subprocess.check_output(
        ["git", "diff", "--name-only", f"refs/tags/v{version}", "HEAD", "--"],
        cwd=ROOT, text=True,
    ).splitlines()
    areas = {
        "admin interface": ["assets/", "includes/class-admin.", "includes/class-navigation.", "includes/class-workspace."],
        "document processing": ["includes/class-document."],
        "Media Library integration": ["includes/class-media.", "includes/class-featured-media."],
        "Project Library": ["includes/class-project-library."],
        "processing queue": ["includes/class-queue.", "includes/class-worker.", "includes/class-processing."],
        "API integration": ["includes/class-api.", "includes/class-connection.", "includes/class-operations.", "includes/operations.json"],
        "plugin initialization and cleanup": ["imazeo.php", "uninstall.php", "includes/class-lifecycle."],
        "translation template": ["languages/imazeo.pot"],
        "plugin documentation": ["readme.txt", "README.md", "docs/"],
    }
    changed = [area for area, prefixes in areas.items() if any(path.startswith(tuple(prefixes)) for path in paths)]
    if changed:
        return "- Updated components: " + ", ".join(changed) + "."
    commit = subprocess.check_output(["git", "rev-parse", "HEAD"], cwd=ROOT, text=True).strip()
    url = f"https://github.com/Imazeohq/imazeo-wordpress/compare/v{version}...{commit}"
    return f"- [Review changes since {version}]({url})."


def section(text: str, title: str, boundary: str) -> str:
    match = re.search(rf"^{re.escape(title)}\n(.*?)(?={boundary}|\Z)", text, re.M | re.S)
    return match[1].strip() if match else ""


def prepare_notes(sources: dict[str, str], version: str, selected: str) -> str:
    changelog = (ROOT / "CHANGELOG.md").read_text(encoding="utf-8")
    intro, marker, history = sources["readme.txt"].partition("== Changelog ==")
    if not marker:
        raise ValueError("Missing readme.txt changelog section.")
    heading = f"## {selected}"
    listing = f"= {selected} ="

    published = section(changelog, heading, "^## ")
    pending = section(changelog, "## Unreleased", "^## ")
    existing = section(history, listing, "^=+ ")
    notes = published or pending or re.sub(r"^\* ", "- ", existing, flags=re.M)
    if not notes:
        notes = changed_areas(version)
    if not published:
        changelog = re.sub(rf"^{re.escape(heading)}$\s*", "", changelog, flags=re.M)
        if pending:
            changelog = changelog.replace("## Unreleased\n", heading + "\n", 1)
        else:
            start = changelog.index("## ")
            changelog = changelog[:start] + f"{heading}\n\n{notes}\n\n" + changelog[start:]
    if not existing:
        history = re.sub(rf"^{re.escape(listing)}$\s*", "", history, flags=re.M)
        bullets = re.sub(r"^- ", "* ", notes, flags=re.M)
        sources["readme.txt"] = f"{intro}{marker}\n\n{listing}\n{bullets}\n\n{history.lstrip()}"
    sources["CHANGELOG.md"] = changelog
    return notes


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("bump", choices=("current", "patch", "minor", "major"))
    parser.add_argument("--apply", action="store_true", help="Write the selected bump to the version fields.")
    parser.add_argument("--tag-only", action="store_true", help="Print the Git tag for the selected version.")
    args = parser.parse_args()
    if args.apply and args.bump == "current":
        parser.error("The current version already matches the release fields.")

    try:
        version, sources = read_version(ROOT)
        selected = next_version(version, args.bump)
        if args.tag_only:
            print(f"v{selected}")
            return
        if selected != version:
            print(prepare_notes(sources, version, selected))
        else:
            print(section((ROOT / "CHANGELOG.md").read_text(encoding="utf-8"), f"## {selected}", "^## "))
        if args.apply:
            for name, pattern in FIELDS.items():
                match = pattern.search(sources[name])
                start, end = match.span("version")
                sources[name] = sources[name][:start] + selected + sources[name][end:]
            for name, updated in sources.items():
                (ROOT / name).write_text(updated, encoding="utf-8", newline="\n")
    except ValueError as error:
        parser.error(str(error))

    print(f"Plugin version {selected} | Git tag v{selected} | SVN tag {selected}")


if __name__ == "__main__":
    main()
