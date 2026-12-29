"""Check generated markup without a web server or any network requests."""
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlsplit, urljoin

root = Path('dist')
pages = list(root.rglob('*.html'))
assert pages and (root / '404.html').exists()
assert not any(f.suffix in {'.pem', '.key', '.sql', '.env'} for f in root.rglob('*'))
assert {f.relative_to(root).as_posix() for f in root.rglob('*.php')} <= {
    'api/enquiry.php', 'api/enquiry-settings.php',
}
class Links(HTMLParser):
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        links = [attrs.get(k,'') for k in ('href','src','action')]
        links.extend(part.strip().split(' ')[0] for part in attrs.get('srcset','').split(','))
        for link in links:
            if not link or (link == '/api/enquiry.php' and 'Disallow: /\n' in (root / 'robots.txt').read_text()):
                continue
            url = urlsplit(urljoin('/'+str(page.relative_to(root)), link))
            if url.scheme in ('mailto','tel','https'):
                continue
            assert not url.scheme and not url.netloc, (page,link)
            dest = root / url.path.lstrip('/')
            if dest.is_dir():
                dest /= 'index.html'
            assert dest.is_file(), (page,link)
for page in pages:
    html = page.read_text()
    assert '<?php' not in html and 'name="csrf"' not in html and '?page=' not in html, page
    Links().feed(html)
print(f'Checked links and assets on {len(pages)} generated pages.')
