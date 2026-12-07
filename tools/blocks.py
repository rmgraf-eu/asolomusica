"""Piccoli costruttori di markup dei blocchi WordPress (Gutenberg).

Usati da build_pages.py per generare le pagine in content/pages/ e i pattern
del tema (themes/asolomusica/pattern-*.html), così il markup resta coerente.
"""
import json


def _c(name, attrs=None):
    a = {k: v for k, v in (attrs or {}).items() if v not in (None, "", False)}
    return f"<!-- wp:{name} {json.dumps(a, ensure_ascii=False, separators=(",", ":"))} -->" if a else f"<!-- wp:{name} -->"


def _cls(*names):
    n = " ".join(x for x in names if x)
    return f' class="{n}"' if n else ""


def p(html, cls=""):
    return f'{_c("paragraph", {"className": cls})}\n<p{_cls(cls)}>{html}</p>\n<!-- /wp:paragraph -->'


def h(text, level=2, cls="", anchor=""):
    attrs = {}
    if level != 2:
        attrs["level"] = level
    if anchor:
        attrs["anchor"] = anchor
    if cls:
        attrs["className"] = cls
    idattr = f' id="{anchor}"' if anchor else ""
    return f'{_c("heading", attrs)}\n<h{level}{_cls("wp-block-heading", cls)}{idattr}>{text}</h{level}>\n<!-- /wp:heading -->'


def group(*inner, cls=""):
    body = "\n\n".join(inner)
    return f'{_c("group", {"className": cls})}\n<div{_cls("wp-block-group", cls)}>{body}</div>\n<!-- /wp:group -->'


def col(*inner, width="", cls=""):
    attrs = {}
    if width:
        attrs["width"] = width
    if cls:
        attrs["className"] = cls
    style = f' style="flex-basis:{width}"' if width else ""
    body = "\n\n".join(inner)
    return f'{_c("column", attrs)}\n<div{_cls("wp-block-column", cls)}{style}>{body}</div>\n<!-- /wp:column -->'


def cols(*columns, cls=""):
    body = "\n\n".join(columns)
    return f'{_c("columns", {"className": cls})}\n<div{_cls("wp-block-columns", cls)}>{body}</div>\n<!-- /wp:columns -->'


def button(label, href, outline=False, blank=False):
    cls = "is-style-outline" if outline else ""
    tgt = ' target="_blank" rel="noreferrer noopener"' if blank else ""
    attrs = {"className": cls}
    if blank:
        attrs["linkTarget"] = "_blank"
        attrs["rel"] = "noreferrer noopener"
    return (f'{_c("button", attrs)}\n<div{_cls("wp-block-button", cls)}><a class="wp-block-button__link wp-element-button" href="{href}"{tgt}>{label}</a></div>\n<!-- /wp:button -->')


def buttons(*btns):
    body = "\n\n".join(btns)
    return f'{_c("buttons")}\n<div class="wp-block-buttons">{body}</div>\n<!-- /wp:buttons -->'


def lst(items, ordered=False, cls=""):
    tag = "ol" if ordered else "ul"
    lis = "\n\n".join(f"<!-- wp:list-item -->\n<li>{i}</li>\n<!-- /wp:list-item -->" for i in items)
    return f'{_c("list", {"ordered": ordered, "className": cls})}\n<{tag}{_cls("wp-block-list", cls)}>{lis}</{tag}>\n<!-- /wp:list -->'


def table(head, rows, cls=""):
    th = "".join(f"<th>{x}</th>" for x in head)
    trs = "".join("<tr>" + "".join(f"<td>{x}</td>" for x in r) + "</tr>" for r in rows)
    return (f'{_c("table", {"className": cls})}\n<figure{_cls("wp-block-table", cls)}><table class="has-fixed-layout"><thead><tr>{th}</tr></thead><tbody>{trs}</tbody></table></figure>\n<!-- /wp:table -->')


def img(src, alt="", cls=""):
    return (f'{_c("image", {"sizeSlug": "full", "className": cls})}\n<figure{_cls("wp-block-image", "size-full", cls)}><img src="{src}" alt="{alt}"/></figure>\n<!-- /wp:image -->')


def shortcode(code):
    return f"<!-- wp:shortcode -->\n{code}\n<!-- /wp:shortcode -->"


def doc(*blocks):
    return "\n\n".join(blocks) + "\n"


# ---- Sezioni composte (usate sia nelle pagine sia nei pattern) ----

def section(*inner, cls=""):
    return group(*inner, cls=("am-section " + cls).strip())


def intro(eyebrow, title, lead, btns=None, image=None, image_alt=""):
    left = [p(eyebrow, "eyebrow dark"), h(title), p(lead, "am-lead")]
    if btns:
        left.append(buttons(*btns))
    if not image:
        return group(*left, cls="am-intro-solo")
    return cols(col(*left, width="64%"), col(img(image, image_alt, "am-logo"), width="36%"), cls="am-intro")


def stats(items):
    return cols(*[col(p(n, "am-stat-num"), p(t), cls="am-stat") for n, t in items])


def cards(items, per_row=2):
    """items: (occhiello, titolo, testo_html)"""
    rows = []
    for i in range(0, len(items), per_row):
        chunk = items[i:i + per_row]
        rows.append(cols(*[col(group(*([p(e, "eyebrow dark")] if e else []), h(t, 3), *([p(x)] if x else []), cls="am-card")) for e, t, x in chunk]))
    return "\n\n".join(rows)


def people(items):
    """items: (ruolo, nomi_html)"""
    return group(*[group(p(r, "am-role"), p(n, "am-name"), cls="am-person") for r, n in items], cls="am-people")


def docs(items):
    """items: (etichetta, url)"""
    return lst([f'<a href="{u}" target="_blank" rel="noreferrer noopener">{l}</a>' for l, u in items], cls="am-docs")


def prices(items):
    """items: (prezzo, descrizione)"""
    return cols(*[col(p(v, "am-price-num"), p(d), cls="am-price") for v, d in items])


def contact_box(title="Hai domande?", text="Siamo a disposizione per qualsiasi informazione."):
    return group(h(title, 3), p(text),
                 p('Tel. <a href="tel:+390423950150">0423 950150</a> · <a href="mailto:info@asolomusica.com">info@asolomusica.com</a>'),
                 cls="am-section am-card")


def html(code):
    return f"<!-- wp:html -->\n{code}\n<!-- /wp:html -->"
