#!/usr/bin/env python3
"""Kumo theme for Karakeep: show Lucide icons in the sidebar in place of the lists' emoji. https://github.com/alteredpark/Kumo

Reads your lists from the Karakeep API, looks each one up in list-icons.txt and writes list-icons.css: one rule per list
that hides its emoji and draws the chosen Lucide icon (https://lucide.dev/icons) in the same place. Lists that are not
in the table keep their emoji. apply-theme.sh adds list-icons.css after kumo.css when the container starts.

Usage:
  KARAKEEP_URL=https://karakeep.example.com KARAKEEP_API_KEY=... python3 list-icons.py [--table FILE] [--out FILE]

The API key is made in Karakeep under Settings -> API keys. Only Python 3's standard library is needed.
"""
import argparse, json, os, re, sys, urllib.error, urllib.parse, urllib.request

LUCIDE = "https://unpkg.com/lucide-static@latest/icons/{}.svg"   # the same icon set as the rest of Karakeep
BUILT_IN = {"All lists": "/dashboard/lists", "Favourites": "/dashboard/favourites"}   # sidebar links that are not lists
HERE = os.path.dirname(os.path.abspath(__file__))


def fetch(url, key=None):
    req = urllib.request.Request(url, headers={"User-Agent": "kumo-list-icons"})
    if key:
        req.add_header("Authorization", "Bearer " + key)
    with urllib.request.urlopen(req, timeout=30) as r:
        return r.read().decode("utf-8")


def read_table(path):
    """'List name = icon-name' lines, optionally ', top'; # starts a comment. A sub-list can be named 'Parent / Child'."""
    table, problems = {}, []
    with open(path, encoding="utf-8") as f:
        for n, line in enumerate(f, 1):
            line = line.split("#", 1)[0].strip()
            if not line:
                continue
            name, sep, rest = line.rpartition("=")
            icon, _, flag = rest.partition(",")
            name, icon, flag = " / ".join(p.strip() for p in name.split("/")).casefold(), icon.strip().lower(), flag.strip().lower()
            if not sep or not name or not re.fullmatch(r"[a-z0-9-]+", icon) or flag not in ("", "top"):
                problems.append(f"line {n}: expected 'List name = icon-name' or 'List name = icon-name, top', got: {line}")
                continue
            table[name] = (icon, flag == "top")
    return table, problems


def mask(svg):
    """Turn a Lucide SVG into a CSS mask: the icon is drawn in the text colour, like Karakeep's own icons."""
    svg = re.sub(r"<!--.*?-->", "", svg, flags=re.S)
    svg = re.sub(r"<svg[^>]*>", lambda m: re.sub(r'\s(class|width|height)="[^"]*"', "", m.group(0)), svg, count=1)
    svg = " ".join(svg.split()).replace('stroke="currentColor"', 'stroke="black"')
    return "url(\"data:image/svg+xml," + urllib.parse.quote(svg, safe=" =:/'-.,") + "\")"


def main():
    ap = argparse.ArgumentParser(description="Write list-icons.css: Lucide icons in place of the Karakeep lists' emoji.")
    ap.add_argument("--table", default=os.path.join(HERE, "list-icons.txt"), help="the icon table (default: list-icons.txt here)")
    ap.add_argument("--out", default=os.path.join(HERE, "list-icons.css"), help="the CSS to write (default: list-icons.css here)")
    a = ap.parse_args()
    url, key = os.environ.get("KARAKEEP_URL", "").rstrip("/"), os.environ.get("KARAKEEP_API_KEY", "")
    if not url or not key:
        sys.exit("Set KARAKEEP_URL (the address you open Karakeep at) and KARAKEEP_API_KEY (Settings -> API keys).")

    table, problems = read_table(a.table)
    try:
        lists = json.loads(fetch(url + "/api/v1/lists", key))["lists"]
    except (urllib.error.URLError, KeyError, ValueError) as e:
        sys.exit(f"Could not read your lists from {url}/api/v1/lists: {e}")
    by_id = {l["id"]: l for l in lists}

    def path(l):
        parts = [l["name"].strip()]
        while l.get("parentId") in by_id:
            l = by_id[l["parentId"]]
            parts.insert(0, l["name"].strip())
        return " / ".join(parts)

    links = [(name, name, href) for name, href in BUILT_IN.items()]
    links += [(path(l), l["name"].strip(), "/dashboard/lists/" + l["id"]) for l in lists]
    icons, rules, used, missing, tops = {}, [], set(), [], []
    for shown, name, href in sorted(links, key=lambda x: x[0].casefold()):
        key_path, key_name = shown.casefold(), name.casefold()
        k = key_path if key_path in table else key_name if key_name in table else None
        if k is None:
            missing.append(shown)
            continue
        used.add(k)
        icon, top = table[k]
        if icon not in icons:
            try:
                icons[icon] = mask(fetch(LUCIDE.format(icon)))
            except urllib.error.HTTPError:
                problems.append(f"'{icon}' (for {shown}) is not a Lucide icon name: look it up at https://lucide.dev/icons")
                icons[icon] = None
        if icons[icon]:
            rules.append((shown, icon, href))
        if top and href.startswith("/dashboard/lists/") and " / " not in shown:
            tops.append((shown, href))

    sel = 'ul.sidebar-scrollbar li > div > a.px-1[href="{}"] > span:first-child'
    out = ["/* Kumo theme for Karakeep: Lucide icons for the lists, written by list-icons.py from list-icons.txt.",
           "   Do not edit: change list-icons.txt, run list-icons.py again and restart the container. */", ""]
    for shown, icon, href in rules:
        s = sel.format(href)
        out.append(f"/* {shown}: {icon} */")
        out.append(f"{s}, {s} * {{ font-size: 0 !important; }}")
        out.append(f"{s} {{ display: flex; align-items: center; }}")
        out.append(f"{s}::before {{ content: \"\"; flex: none; width: 18px; height: 18px; background-color: var(--kumo-sidebar-icon, currentColor);"
                   f" -webkit-mask: {icons[icon]} center / contain no-repeat; mask: {icons[icon]} center / contain no-repeat; }}")
    if tops:   # lists marked ', top' move up, under All lists and Favourites, in the table's order of names
        out.append("/* Lists marked ', top': under All lists and Favourites. The lists' wrapper stops being a box, so each list")
        out.append("   is a row of the sidebar's own list and can be given a place */")
        out.append("ul.sidebar-scrollbar { display: flex; flex-direction: column; row-gap: 0; }")
        out.append("ul.sidebar-scrollbar > div { display: contents; }")
        out.append("ul.sidebar-scrollbar > li { order: -2; }")
        for shown, href in tops:
            out.append(f"/* {shown}: top */")
            out.append(f'ul.sidebar-scrollbar > div > div:has(> li a.px-1[href="{href}"]) {{ order: -1; }}')
    with open(a.out, "w", encoding="utf-8") as f:
        f.write("\n".join(out) + "\n")

    print(f"Wrote {a.out}: {len(rules)} of {len(links)} sidebar lists get an icon.")
    if missing:
        print("Keep their emoji (not in the table): " + ", ".join(missing))
    unused = sorted(set(table) - used)
    if unused:
        print("In the table but no list has that name: " + ", ".join(unused))
    for p in problems:
        print("Problem: " + p, file=sys.stderr)
    sys.exit(1 if problems else 0)


if __name__ == "__main__":
    main()
