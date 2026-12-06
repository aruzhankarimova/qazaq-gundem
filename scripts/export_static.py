
import re
import shutil
from pathlib import Path
import posixpath
from html import escape, unescape
from urllib.request import urlopen
from urllib.parse import urljoin, urlsplit, parse_qs
from html.parser import HTMLParser

BASE_URL = "http://127.0.0.1:8000/"


class LinkParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.links = []

    def handle_starttag(self, tag, attrs):
        if tag == "a":
            for name, value in attrs:
                if name == "href" and value:
                    self.links.append(value)


def url_to_filename(url):
    parsed = urlsplit(url)

    if parsed.scheme != "http":
        return None

    if parsed.netloc != "127.0.0.1:8000":
        return None

    if parsed.path in ("/", "/index.php"):
        return "index.html"

    if parsed.path == "/etkinlikler.php":
        return "events.html"

    params = parse_qs(parsed.query)
    slug = params.get("slug", [""])[0]

    if not re.fullmatch(r"[a-z0-9-]+", slug):
        return None

    folders = {
        "/kategori.php": "categories",
        "/haber.php": "articles",
        "/etkinlik.php": "events"
    }

    folder = folders.get(parsed.path)

    if folder:
        return f"{folder}/{slug}.html"

    return None


def crawl():
    pending = [urljoin(BASE_URL, "index.php")]
    pages = {}

    while pending and len(pages) < 100:
        url = pending.pop(0)
        filename = url_to_filename(url)

        if not filename or filename in pages:
            continue

        with urlopen(url, timeout=10) as response:
            html = response.read().decode("utf-8")

        pages[filename] = html

        print(f"OK: {filename}")

        parser = LinkParser()
        parser.feed(html)

        for link in parser.links:
            absolute_url = urljoin(url, link)
            parsed = urlsplit(absolute_url)
            clean_url = parsed._replace(fragment="").geturl()

            target = url_to_filename(clean_url)

            if target and target not in pages:
                if clean_url not in pending:
                    pending.append(clean_url)

    return pages



def rewrite_links(html, current_file):

    current_folder = posixpath.dirname(current_file) or "."

    def replace_link(match):
        quote = match.group(1)
        original_link = unescape(match.group(2))

        if original_link.startswith("#"):
            return match.group(0)

        absolute_url = urljoin(BASE_URL, original_link)
        target = url_to_filename(absolute_url)

        if target is None:
            return match.group(0)

        relative_path = posixpath.relpath(
            target,
            start=current_folder
        )

        fragment = urlsplit(absolute_url).fragment

        if fragment:
            relative_path += "#" + fragment

        return f"href={quote}{escape(relative_path, quote=True)}{quote}"

    return re.sub(
        r"""(?<![\w:-])href\s*=\s*(["'])(.*?)\1""",
        replace_link,
        html,
        flags=re.IGNORECASE
    )



def rewrite_assets(html, current_file):

    current_folder = posixpath.dirname(current_file) or "."

    def replace_asset(match):
        attribute = match.group(1)
        quote = match.group(2)
        original = unescape(match.group(3))

        absolute_url = urljoin(BASE_URL, original)
        parsed = urlsplit(absolute_url)

        if parsed.netloc != "127.0.0.1:8000":
            return match.group(0)

        path = parsed.path

        if path.startswith("/assets/"):
            target = path.lstrip("/")

        elif path.startswith("/uploads/") and attribute.lower() == "src":
            target = "assets/images/default-news.svg"

        else:
            return match.group(0)

        relative_path = posixpath.relpath(
            target,
            start=current_folder
        )

        return f"{attribute}={quote}{escape(relative_path, quote=True)}{quote}"

    return re.sub(
        r"""(?<![\w:-])(href|src)\s*=\s*(["'])(.*?)\2""",
        replace_asset,
        html,
        flags=re.IGNORECASE
    )


def remove_admin_link(html):
    return re.sub(
        r"""<a\b(?=[^>]*\bhref\s*=\s*(["'])/?admin/login\.php\1)[^>]*>.*?</a\s*>""",
        "",
        html,
        flags=re.IGNORECASE | re.DOTALL
    )





def copy_assets(output_dir):
    project_dir = Path(__file__).resolve().parent.parent
    public_dir = project_dir / "public"

    allowed_assets = [
        "assets/css/style.css",
        "assets/js/main.js",
        "assets/images/default-news.svg",
        "assets/images/ornament.svg",
        "assets/images/editorial-culture.svg",
        "assets/images/editorial-economy.svg",
        "assets/images/editorial-sport.svg",
        "assets/images/editorial-steppe.svg",
        "assets/images/editorial-technology.svg"
    ]

    for number in range(1, 15):
        allowed_assets.append(
            f"assets/images/news/november-2026-{number:02d}.jpg"
        )

    for asset in allowed_assets:
        source = public_dir / asset
        destination = output_dir / asset

        destination.parent.mkdir(
            parents=True,
            exist_ok=True
        )

        shutil.copy2(source, destination)

    print(f"Assets copied: {len(allowed_assets)}")



def add_demo_notice(html):
    notice = """
    <div style="
        background: #eaf3f4;
        color: #075563;
        padding: 10px 16px;
        text-align: center;
        font-size: 13px;
        border-bottom: 1px solid #cbdfe2;
    ">
        <strong>PORTFÖY DEMOSU</strong>
        · İçerikler otomatik olarak güncellenmez.
    </div>
    """

    result, count = re.subn(
        r"(<body\b[^>]*>)",
        lambda match: match.group(1) + notice,
        html,
        count=1,
        flags=re.IGNORECASE
    )

    if count != 1:
        raise ValueError("Body tag not found")

    return result



def save_demo(pages):
    project_dir = Path(__file__).resolve().parent.parent
    output_dir = project_dir / "demo"

    output_dir.mkdir(exist_ok=False)

    for filename, html in pages.items():
        html = rewrite_links(html, filename)
        html = rewrite_assets(html, filename)
        html = remove_admin_link(html)
        html = add_demo_notice(html)

        destination = output_dir / filename

        destination.parent.mkdir(
            parents=True,
            exist_ok=True
        )

        destination.write_text(html, encoding="utf-8")

        print(f"Saved: {filename}")

    copy_assets(output_dir)

    print(f"\nExported pages: {len(pages)}")
    print(f"Demo folder: {output_dir}")



if __name__ == "__main__":
    pages = crawl()
    save_demo(pages)