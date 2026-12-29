"""Verify the published pages, metadata, contact destinations and crawl policy."""
import json
import os
from datetime import date
import re
import xml.etree.ElementTree as ET
from html.parser import HTMLParser
from html import unescape
from pathlib import Path
from urllib.parse import urlsplit

root = Path('dist')
robots = (root / 'robots.txt').read_text()
urls = [elem.text for elem in ET.parse(root / 'sitemap.xml').iter('{http://www.sitemaps.org/schemas/sitemap/0.9}loc')]
origin = urls[0].rstrip('/')
assert origin == (os.getenv("PRODUCTION_URL") or "https://axxistravel.co.uk").rstrip("/") and len(urls) == len(set(urls))
production = 'Sitemap:' in robots
assert (f'Sitemap: {origin}/sitemap.xml' in robots) if production else ('Disallow: /\n' in robots)
assert not production or 'Disallow: /' not in robots.splitlines()
if production:
    assert "Content-Signal: search=yes, ai-input=yes, ai-train=no" in robots
    assert 'Disallow: /api/' in robots
    guide = (root / 'llms.txt').read_text()
    assert f"({origin}/sitemap.xml)" in guide
    assert len(list(root.rglob("index.md"))) == len(urls)
    if Path('.git').exists():
        dates = ET.parse(root / 'sitemap.xml').findall('.//{*}lastmod')
        assert len(dates) == len(urls) and all(date.fromisoformat(item.text) <= date.today() for item in dates)
else:
    assert not (root / 'llms.txt').exists() and not list(root.rglob("index.md"))
assert not any('/quote/' in u or '/get-a-quote/' in u for u in urls)
contacts = set()
seen = set()
links = {}
titles = set()
descriptions = set()


class Metadata(HTMLParser):
    def __init__(self):
        super().__init__()
        self.meta = {}
        self.canonical = []
        self.headings = self.main = 0
        self.links = set()
        self.landmarks = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'header' and attrs.get('class') == 'site-header':
            self.landmarks.append('header')
        if tag == 'main' or (tag == 'footer' and attrs.get('class') == 'site-footer'):
            self.landmarks.append(tag)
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
            if href.startswith('/') and '?' not in href:
                self.links.add(origin + urlsplit(href).path)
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
    assert data.landmarks == ['header', 'main', 'footer'], page
    language = 'en' if origin == 'https://axxistravel.com' else 'en-GB'
    assert f'<html lang="{language}">' in html and 'id="content"' in html, page
    links[url] = data.links
    entities = [json.loads(item) for item in re.findall(r'<script type="application/ld\+json">(.*?)</script>', html)]
    if production and url in urls:
        path = urlsplit(url).path
        assert re.findall(r'hreflang="([^"]+)" href="([^"]+)"', html) == [
            ('en-GB', 'https://axxistravel.co.uk' + path),
            ('en', 'https://axxistravel.com' + path),
            ('x-default', 'https://axxistravel.com' + path)]
        assert f'type="text/markdown" href="{url}index.md"' in html
        markdown = page.with_suffix('.md').read_text()
        assert markdown.startswith('# ' + data.meta['og:title'] + '\n'), page
        assert f'({url})' in markdown and '<form' not in markdown and '/api/' not in markdown
        assert 'Arabian meals included' not in markdown
    else:
        assert 'hreflang=' not in html and not page.with_suffix('.md').exists()
    if url in urls:
        title, = re.findall(r'<title>(.*?)</title>', html)
        assert unescape(title) == data.meta['og:title'] and title not in titles, page
        assert data.meta['description'] and data.meta['description'] not in descriptions, page
        titles.add(title)
        descriptions.add(data.meta['description'])
        if urlsplit(url).path.startswith('/package/'):
            trail, = [item for item in entities if item['@type'] == 'BreadcrumbList']
            items = trail['itemListElement']
            assert [item['position'] for item in items] == [1, 2, 3], page
            assert [item['item'] for item in items] == [origin + '/', origin + '/umrah-packages/', url], page
            assert items[-1]['name'] == unescape(re.search(r'<h1>(.*?)</h1>', html)[1]), page
    assert data.canonical == [url] and data.meta['og:url'] == url, page
    assert data.meta['og:title'] and data.meta['og:description'], page
    image_url = urlsplit(data.meta['og:image'])
    assert image_url.scheme == 'https' and image_url.netloc == urlsplit(origin).netloc, page
    image = root / image_url.path.lstrip('/')
    assert image.is_file(), page
    if page == root / 'index.html':
        assert url in urls and 'Axxis Travels' in data.meta['description']
        assert data.meta['og:title'] == 'Axxis Travels | Umrah Packages from the UK'
        assert f"<title>{data.meta['og:title']}</title>" in html
        agency, = [item for item in entities if item['@type'] == ['TravelAgency', 'LocalBusiness', 'Organization']]
        website, = [item for item in entities if item['@type'] == 'WebSite']
        assert agency['address']['postalCode'] == 'IG8 9DX'
        assert website['inLanguage'] == language
        assert website['url'] == agency['url'] == url
        assert website['name'] == agency['name'] == data.meta['og:site_name'] == 'Axxis Travels'
        assert website['alternateName'] == agency['alternateName'] == 'Axxis Travel'
        assert website['publisher']['@id'] == agency['@id']
        assert agency['legalName'] == 'Axxis Travel Ltd'
        assert 'https://find-and-update.company-information.service.gov.uk/company/17582867' in agency['sameAs']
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
# A crawler following ordinary HTML links must find every canonical page
# without submitting filters, running JavaScript or traversing a noindex page.
reachable = set()
indexable = set(urls)
pending = {origin + '/'}
while pending:
    current = pending.pop()
    reachable.add(current)
    pending.update((links[current] & indexable) - reachable)
assert indexable == reachable, indexable - reachable
assert {u for u in urls if '/package/' in u} <= links.get(origin + '/umrah-packages/', set())
print(f'Checked {len(seen)} pages and {len(urls)} sitemap URLs. Contact link types found: {sorted(contacts)}')
