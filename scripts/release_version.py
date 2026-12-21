"""Preview or apply the next stable Imazeo plugin version."""

import argparse
import re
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
        if args.apply:
            for name, pattern in FIELDS.items():
                match = pattern.search(sources[name])
                start, end = match.span("version")
                updated = sources[name][:start] + selected + sources[name][end:]
                (ROOT / name).write_text(updated, encoding="utf-8", newline="\n")
    except ValueError as error:
        parser.error(str(error))

    if args.tag_only:
        print(f"v{selected}")
        return
    print(f"Plugin version {selected} | Git tag v{selected} | SVN tag {selected}")
    if args.apply:
        print("Add release notes to CHANGELOG.md and readme.txt before tagging.")


if __name__ == "__main__":
    main()
