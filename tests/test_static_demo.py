
from pathlib import Path
from html.parser import HTMLParser
from urllib.parse import urljoin, urlsplit, unquote
from urllib.request import urlopen

ROOT = Path(__file__).resolve().parent.parent
DEMO = ROOT / "demo"

BASE_URL = "http://127.0.0.1:8001/"

PREVIEW_URL = "https://example.invalid/qazaq-gundem/"
PREFIX = "/qazaq-gundem/"


class ResourceParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.resources = []

    def handle_starttag(self, tag, attrs):
        for name, value in attrs:
            if name in ("href", "src") and value:
                self.resources.append(value)


def test_demo():
    pages = sorted(DEMO.rglob("*.html"))
    errors = []
    targets = set()

    expected = {
        "categories": 7,
        "articles": 14,
        "events": 4
    }

    if len(pages) != 27:
        errors.append(f"Expected 27 pages, found {len(pages)}")

    for folder, count in expected.items():
        actual = len(list((DEMO / folder).glob("*.html")))

        if actual != count:
            errors.append(f"{folder}: expected {count}, found {actual}")

    for filename in ("index.html", "events.html"):
        if not (DEMO / filename).is_file():
            errors.append(f"Missing page: {filename}")

    for page in pages:
        filename = page.relative_to(DEMO).as_posix()
        targets.add(filename)

        parser = ResourceParser()
        parser.feed(page.read_text(encoding="utf-8"))

        for resource in parser.resources:
            parsed = urlsplit(resource)

            if parsed.hostname in ("localhost", "127.0.0.1"):
                errors.append(f"{filename}: localhost link")
                continue

            if parsed.scheme or parsed.netloc:
                continue

            resolved = urlsplit(
                urljoin(PREVIEW_URL + filename, resource)
            )

            path = unquote(resolved.path)

            if not path.startswith(PREFIX):
                errors.append(f"{filename}: invalid path {resource}")
                continue

            target = path[len(PREFIX):]

            if (
                "admin/" in target
                or "uploads/" in target
                or target.endswith(".php")
            ):
                errors.append(f"{filename}: forbidden link {resource}")
                continue

            if not (DEMO / target).is_file():
                errors.append(f"{filename}: missing {target}")
                continue

            targets.add(target)

    print(f"HTML pages found: {len(pages)}")

    for target in sorted(targets):
        try:
            with urlopen(urljoin(BASE_URL, target), timeout=5) as response:
                if response.status == 200:
                    print(f"PASS: {target}")
                else:
                    errors.append(f"HTTP error: {target}")
        except OSError as error:
            errors.append(f"{target}: {error}")

    print(f"\nResources checked: {len(targets)}")
    print(f"Errors: {len(errors)}")

    if errors:
        for error in errors:
            print("FAIL:", error)

        raise SystemExit(1)

    print("ALL STATIC DEMO TESTS PASSED")


if __name__ == "__main__":
    test_demo()
