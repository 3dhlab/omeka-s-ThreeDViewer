"""Build the install ZIP from the committed Git export without modifying module.ini."""

import hashlib
import io
import os
from pathlib import Path, PurePosixPath
import re
import subprocess
import tarfile
import zipfile


def build(version):
    number = r"(?:0|[1-9][0-9]*)"
    if not re.fullmatch(rf"{number}\.{number}\.{number}(?:-(?:alpha|beta|rc)\.{number})?", version):
        raise SystemExit("Expected VERSION like 1.2.3 or 1.2.3-beta.1")
    if version == "0.0.0":
        raise SystemExit("The source placeholder cannot be released")

    root = Path(__file__).resolve().parents[1]
    commit = subprocess.check_output(["git", "rev-parse", "HEAD"], cwd=root).decode().strip()
    export = subprocess.check_output(["git", "archive", "--format=tar", commit], cwd=root)
    files = {}
    roots = {"asset", "config", "docs", "language", "src", "Module.php", "composer.json",
             "CONTRIBUTING.md", "LICENSE", "README.md", "SECURITY.md"}
    with tarfile.open(fileobj=io.BytesIO(export), mode="r:") as archive:
        for entry in archive:
            if entry.isdir():
                continue
            path = PurePosixPath(entry.name)
            if (not entry.isfile() or path.parts[0] not in roots or ".." in path.parts
                    or "\\" in entry.name or entry.name in files):
                raise SystemExit(f"Unexpected export entry {entry.name}")
            files[entry.name] = archive.extractfile(entry).read()

    for name in ("LICENSE", "Module.php", "config/module.ini", "language/es.mo",
                 "asset/vendor/meshoptimizer/LICENSE.md", "src/Media/FileRenderer/QuickLook.php"):
        if not files.get(name):
            raise SystemExit(f"Missing required file {name}")
    ini, count = re.subn(rb'(?m)^(version[ \t]*=[ \t]*)"0\.0\.0"$',
                         rb'\g<1>"' + version.encode() + b'"', files["config/module.ini"])
    if count != 1:
        raise SystemExit("Expected a single version placeholder")
    files["config/module.ini"] = ini

    # Stable ordering, timestamps, permissions and stored bytes across platforms.
    output = Path(f"ThreeDViewer-{version}.zip")
    with zipfile.ZipFile(output, "w", compression=zipfile.ZIP_STORED) as bundle:
        for name, data in sorted(files.items()):
            info = zipfile.ZipInfo("ThreeDViewer/" + name, (1980, 1, 1, 0, 0, 0))
            info.create_system = 3
            info.external_attr = 0o100644 << 16
            bundle.writestr(info, data)
    with zipfile.ZipFile(output) as bundle:
        if bundle.testzip() or len(bundle.namelist()) != len(files):
            raise SystemExit("ZIP verification failed")
    digest = hashlib.sha256(output.read_bytes()).hexdigest()
    output.with_suffix(".zip.sha256").write_bytes(f"{digest}  {output.name}\n".encode())
    print(f"{commit} -> {output} ({len(files)} files, SHA-256 {digest})")


if __name__ == "__main__":
    build(os.environ.get("VERSION", ""))
