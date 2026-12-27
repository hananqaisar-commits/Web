"""Verify the published pages, metadata, contact destinations and crawl policy."""
import json
import re
import xml.etree.ElementTree as ET
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlsplit

root = Path('dist')
robots = (root / 'robots.txt').read_text()
urls = [elem.text for elem in ET.parse(root / 'sitemap.xml').iter('{http://www.sitemaps.org/schemas/sitemap/0.9}loc')]
origin = urls[0].rstrip('/')
assert origin.startswith('https://') and len(urls) == len(set(urls))
production = 'Sitemap:' in robots
assert (f'Sitemap: {origin}/sitemap.xml' in robots) if production else ('Disallow: /\n' in robots)
assert not any('/quote/' in u or '/get-a-quote/' in u for u in urls)
contacts = set()
seen = set()


class Metadata(HTMLParser):
    def __init__(self):
        super().__init__()
        self.meta = {}
        self.canonical = []
        self.headings = self.main = 0

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'meta':
            self.meta[attrs.get('name') or attrs.get('property')] = attrs.get('content')
        if tag == 'link' and attrs.get('rel') == 'canonical':
            self.canonical.append(attrs['href'])
        if tag == 'img':
            assert 'alt' in attrs, page
        if tag == 'h1':
            self.headings += 1
        if tag == 'main':
            self.main += 1
        if tag == 'a':
            href = attrs.get('href', '')
            if href.startswith('mailto:'):
                assert re.fullmatch(r'mailto:[^\s@?]+@[^\s@?]+\.[^\s@?]+', href)
                contacts.add('email')
            if href.startswith('https://wa.me/'):
                assert re.fullmatch(r'https://wa\.me/(?:[1-9][0-9]{6,14}|message/[A-Za-z0-9]+)(?:\?.*)?', href)
                contacts.add('WhatsApp')


for page in root.rglob('*.html'):
    data = Metadata()
    html = page.read_text()
    data.feed(html)
    assert data.main == data.headings == 1, page
    if page.name != 'index.html':
        assert 'noindex' in data.meta['robots'], page
        continue
    url = origin + '/' + str(page.relative_to(root)).removesuffix('index.html')
    assert data.canonical == [url] and data.meta['og:url'] == url, page
    assert data.meta['og:title'] and data.meta['og:description'], page
    image_url = urlsplit(data.meta['og:image'])
    assert image_url.scheme == 'https' and image_url.netloc == urlsplit(origin).netloc, page
    image = root / image_url.path.lstrip('/')
    assert image.is_file(), page
    if page == root / 'index.html':
        assert data.meta['og:title'] == 'Axxis Travels | Umrah Packages from the UK'
        assert data.meta['og:image:alt']
        assert data.meta['og:image:type'] == 'image/jpeg'
        assert (data.meta['og:image:width'], data.meta['og:image:height']) == ('1200', '630')
        assert data.meta['twitter:card'] == 'summary_large_image'
        assert image.read_bytes().startswith(b'\xff\xd8') and image.stat().st_size < 300_000
    else:
        assert data.meta['description'] == data.meta['og:description'], page
    assert (url in urls and production) == ('noindex' not in data.meta.get('robots','')), page
    seen.add(url)
assert set(urls) <= seen
agency = json.loads(re.search(r'<script type="application/ld\+json">(.*?)</script>', (root / 'index.html').read_text())[1])
assert agency['@type'] == 'TravelAgency' and agency['url'] == origin + '/'
print(f'Checked {len(seen)} pages and {len(urls)} sitemap URLs. Contact link types found: {sorted(contacts)}')
