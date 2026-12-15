#!/usr/bin/env python3
"""Voegt basisparken toe aan het parkenbestand.

Gebruik: python3 tools/parken_toevoegen.py lijst.json
lijst.json: [{"slug", "naam", "provincie", "plaats"?, "eiland"?, "keten"?, "website"?}, ...]

Een park dat al bestaat, wordt niet overschreven (een nagekeken park blijft dus zoals het is).
Werkt parken/index.json bij (versie 1 voor nieuwe parken).
"""
import json, os, re, sys

PROVINCIES = {"drenthe", "flevoland", "friesland", "gelderland", "groningen", "limburg", "noord-brabant",
              "noord-holland", "overijssel", "utrecht", "zeeland", "zuid-holland"}
MAP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "parken")


def main(pad):
    lijst = json.load(open(pad, encoding="utf-8"))
    index_pad = os.path.join(MAP, "index.json")
    index = json.load(open(index_pad, encoding="utf-8")) if os.path.exists(index_pad) else []
    bekend = {r["slug"] for r in index}
    nieuw = 0
    for p in lijst:
        slug = p["slug"]
        if not re.fullmatch(r"[a-z0-9]+(-[a-z0-9]+)*", slug) or len(slug) > 80:
            sys.exit(f"ongeldige slug: {slug}")
        if p["provincie"] not in PROVINCIES:
            sys.exit(f"onbekende provincie bij {slug}: {p['provincie']}")
        bestand = os.path.join(MAP, slug + ".json")
        if os.path.exists(bestand):
            continue
        park = {"slug": slug, "naam": p["naam"], "plaats": p.get("plaats", ""), "provincie": p["provincie"],
                "status": "basis"}
        for veld in ("eiland", "keten", "website", "ligging"):
            if p.get(veld):
                park[veld] = p[veld]
        with open(bestand, "w", encoding="utf-8") as f:
            json.dump(park, f, ensure_ascii=False, indent=1)
            f.write("\n")
        if slug not in bekend:
            index.append({"slug": slug, "versie": 1})
            bekend.add(slug)
        nieuw += 1
    index.sort(key=lambda r: r["slug"])
    with open(index_pad, "w", encoding="utf-8") as f:
        json.dump(index, f, ensure_ascii=False, indent=0)
        f.write("\n")
    print(f"{nieuw} nieuwe parken, {len(index)} in totaal")


if __name__ == "__main__":
    main(sys.argv[1])
