#!/usr/bin/env python3
"""Parkenrobot van welkvakantiepark.nl: kijkt per run een paar parken na en zet ze op 'volledig'.

Werkwijze per park:
  1. pagina's van de eigen site van het park ophalen (alleen dat domein);
  2. een schrijver haalt er de feiten uit (alleen wat er echt staat, met bron per feit);
  3. een aparte controleur, die het schrijven niet zag, loopt elke bewering na tegen dezelfde pagina's;
  4. fouten: één herstelronde en opnieuw controleren; wat dan nog betwist is wordt geschrapt (lukt dat niet, bv. bij de samenvatting, dan blijft het park 'basis');
  5. goed: parken/<slug>.json bijwerken, versie in parken/index.json ophogen, pushen.

Gebruik (vanuit de map van de repository):
  python3 tools/robot/parken.py nakijken            # volgende parken (aantal: parken_per_run)
  python3 tools/robot/parken.py nakijken --slug x   # één bepaald park
  python3 tools/robot/parken.py nakijken --proef    # alles behalve opslaan en pushen
Sleutel uit de omgeving: ANTHROPIC_API_KEY.
"""
import argparse, datetime, html, json, os, pathlib, re, subprocess, sys, time
from urllib.parse import urljoin, urlparse

import anthropic
import requests

try:
    import trafilatura
except ImportError:
    trafilatura = None

HIER = pathlib.Path(__file__).resolve().parent
ROOT = HIER.parent.parent
CFG = json.loads((HIER / "robot.json").read_text(encoding="utf-8"))
PARKEN = ROOT / "parken"
LOGBOEK = HIER / "logboek.txt"
STAAT_PAD = pathlib.Path(os.environ.get("ROBOT_STAAT", str(pathlib.Path.home() / ".parkenrobot-staat.json")))
VANDAAG = datetime.date.today().isoformat()
UA = {"User-Agent": "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) "
                    "Chrome/131.0 Safari/537.36",
      "Accept": "text/html,application/xhtml+xml;q=0.9,*/*;q=0.8",
      "Accept-Language": "nl-NL,nl;q=0.9,en;q=0.5"}
PROVINCIES = {"drenthe", "flevoland", "friesland", "gelderland", "groningen", "limburg", "noord-brabant",
              "noord-holland", "overijssel", "utrecht", "zeeland", "zuid-holland"}
LINKWOORDEN = ("zwembad", "faciliteit", "voorziening", "op-en-rond", "praktisch", "praktische", "info", "hond",
               "huisdier", "aqua", "route", "activiteit", "restaurant", "eten", "faq", "veelgestelde", "kosten",
               "inbegrepen", "omgeving", "park-info", "parkinfo", "wellness", "accommodatie", "huisje", "bungalow",
               "verblijf", "aankomst", "vertrek", "bereikbaar", "contact", "ligging")

client = anthropic.Anthropic()
verbruik = []


def log(t):
    print(f"{time.strftime('%H:%M:%S')} {t}", flush=True)


def logboek(regel):
    with LOGBOEK.open("a", encoding="utf-8") as f:
        f.write(f"{time.strftime('%Y-%m-%d %H:%M')} parken: {regel}\n")


def staat():
    try:
        return json.loads(STAAT_PAD.read_text(encoding="utf-8"))
    except Exception:
        return {}


def staat_opslaan(s):
    STAAT_PAD.write_text(json.dumps(s, ensure_ascii=False, indent=1), encoding="utf-8")


def lees_json(pad):
    return json.loads(pad.read_text(encoding="utf-8"))


def schrijf_json(pad, data, indent=1):
    pad.write_text(json.dumps(data, ensure_ascii=False, indent=indent) + "\n", encoding="utf-8")


# ---------------------------------------------------------------- welke parken

def kandidaten(slug=None):
    """Basisparken met een website, in volgorde: eerst parken/volgorde.txt, dan op keten en naam.
    Plus volledige parken die langer dan `herzien_na_dagen` geleden zijn nagekeken (eentje per run)."""
    index = lees_json(PARKEN / "index.json")
    alle = {}
    for r in index:
        pad = PARKEN / f"{r['slug']}.json"
        if pad.exists():
            alle[r["slug"]] = lees_json(pad)
    if slug:
        return [alle[slug]] if slug in alle else []
    s = staat()
    mislukt = s.get("mislukt", {})
    grens = (datetime.date.today() - datetime.timedelta(days=int(CFG.get("opnieuw_na_mislukken_dagen", 14)))).isoformat()
    volgorde = []
    vpad = PARKEN / "volgorde.txt"
    if vpad.exists():
        volgorde = [r.strip() for r in vpad.read_text(encoding="utf-8").splitlines() if r.strip() and not r.startswith("#")]
    ketens = CFG.get("keten_voorrang", [])

    def sleutel(p):
        pos = volgorde.index(p["slug"]) if p["slug"] in volgorde else 9999
        kv = ketens.index(p.get("keten", "")) if p.get("keten", "") in ketens else 99
        return (pos, kv, p["naam"].lower())

    basis = [p for p in alle.values() if p.get("status") != "volledig" and p.get("website")
             and mislukt.get(p["slug"], "") < grens]
    basis.sort(key=sleutel)
    herzien_grens = (datetime.date.today() - datetime.timedelta(days=int(CFG.get("herzien_na_dagen", 90)))).isoformat()
    oud = sorted([p for p in alle.values() if p.get("status") == "volledig" and p.get("nagekeken", "") < herzien_grens
                  and p.get("website")], key=lambda p: p.get("nagekeken", ""))
    # Parken uit een ouder schema (zonder huisjes, afstanden, kaart) krijgen voorrang bij het opnieuw nakijken.
    # Ook parken die nagekeken zijn vóór de regel 'vul zwembad, hond, peuterbad, bos, zee en wellness altijd in'
    # (zonder veld 'aangevuld') en waar er nog minstens twee van ontbreken. Sites die de robot weigeren, slaan we over.
    weigeren = set(CFG.get("niet_opnieuw_domeinen", []))

    def ontbreekt(p):
        v = p.get("voorzieningen") or {}
        return sum(1 for k in ("zwembad", "hond", "peuterbad", "bos", "zee", "wellness") if k not in v)

    verouderd = [p for p in alle.values() if p.get("status") == "volledig" and p.get("website")
                 and (int(p.get("schema", 1)) < SCHEMA or ("aangevuld" not in p and ontbreekt(p) >= 2))
                 and domein(p["website"]).removeprefix("www.") not in weigeren
                 and mislukt.get(p["slug"], "") < grens and p not in oud]
    verouderd.sort(key=lambda p: (p.get("nagekeken", ""), sleutel(p)))
    return (oud[:1] + verouderd)[: int(CFG.get("herzien_per_run", 3))] + basis


# ---------------------------------------------------------------- bronnen

def domein(url):
    h = (urlparse(url).hostname or "").lower()
    delen = h.split(".")
    return ".".join(delen[-2:]) if len(delen) >= 2 else h


def ophalen(url):
    try:
        h = requests.get(url, headers=UA, timeout=30, allow_redirects=True)
        if h.status_code != 200 or "html" not in h.headers.get("content-type", "html").lower():
            log(f"  niet opgehaald ({h.status_code}): {url}")
            return None, None
        t = ""
        if trafilatura:
            t = trafilatura.extract(h.text, include_links=False, include_tables=True, favor_recall=True) or ""
        if len(t.split()) < 60:
            t = re.sub(r"<(script|style|noscript)[^>]*>.*?</\1>", " ", h.text, flags=re.S | re.I)
            t = html.unescape(re.sub(r"<[^>]+>", " ", t))
        woorden = t.split()
        if len(woorden) < 60:
            log(f"  te weinig tekst: {url}")
            return None, h.text
        titel = re.search(r"<title[^>]*>(.*?)</title>", h.text, re.S | re.I)
        return ({"url": h.url, "titel": html.unescape(titel.group(1).strip() if titel else url)[:150],
                 "tekst": " ".join(woorden[: int(CFG.get("woorden_per_bron", 2500))])}, h.text)
    except Exception as e:
        log(f"  ophalen mislukt: {url} ({e.__class__.__name__})")
        return None, None


def links_van(pagina_html, basis_url):
    """Links op dezelfde site die waarschijnlijk over voorzieningen, zwembad, honden of praktische info gaan."""
    uit = []
    eigen = domein(basis_url)
    for m in re.finditer(r'<a\b[^>]*href="([^"#]+)"[^>]*>(.*?)</a>', pagina_html or "", re.S | re.I):
        href = urljoin(basis_url, html.unescape(m.group(1)))
        tekst = re.sub(r"<[^>]+>", " ", m.group(2)).lower()
        if domein(href) != eigen or not href.startswith("https://"):
            continue
        pad = urlparse(href).path.lower()
        if re.search(r"\.(pdf|jpe?g|png|webp|zip)$", pad):
            continue
        if any(w in pad or w in tekst for w in LINKWOORDEN) and href.rstrip("/") != basis_url.rstrip("/"):
            uit.append(href.split("?")[0])
    # Eerst links die onder de parkpagina zelf hangen (bv. /parken/x/praktische-info).
    stam = basis_url.rstrip("/")
    uit = list(dict.fromkeys(uit))
    uit.sort(key=lambda u: (0 if u.startswith(stam) else 1, len(u)))
    return uit


def bronnen_voor(park):
    eerste, ruw = ophalen(park["website"])
    if not eerste:
        return []
    bronnen = [eerste]
    for u in links_van(ruw, park["website"]):
        if len(bronnen) >= int(CFG.get("max_paginas", 6)):
            break
        if any(b["url"].rstrip("/") == u.rstrip("/") for b in bronnen):
            continue
        b, _ = ophalen(u)
        if b:
            bronnen.append(b)
    return bronnen


def bronnenblok(bronnen):
    return "\n\n".join(f"[BRON {i + 1}] {b['titel']}\n{b['url']}\n---\n{b['tekst']}" for i, b in enumerate(bronnen))


# ---------------------------------------------------------------- model

def vraag(model, system, tekst, tool, naam, max_tokens=12000):
    berichten = [{"role": "user", "content": tekst + f"\n\nGeef je antwoord met de tool {tool['name']}."}]
    for poging in range(4):
        try:
            for _ in range(2):
                with client.messages.stream(model=model, max_tokens=max_tokens, messages=berichten, tools=[tool],
                                            system=[{"type": "text", "text": system,
                                                     "cache_control": {"type": "ephemeral"}}]) as st:
                    r = st.get_final_message()
                u = r.usage
                verbruik.append((naam, model, u.input_tokens, u.output_tokens))
                for b in r.content:
                    if b.type == "tool_use" and b.name == tool["name"]:
                        return b.input
                berichten += [{"role": "assistant", "content": r.content},
                              {"role": "user", "content": f"Gebruik nu de tool {tool['name']}."}]
            raise RuntimeError(f"geen antwoord via {tool['name']}")
        except (anthropic.RateLimitError, anthropic.APIConnectionError, anthropic.InternalServerError) as e:
            log(f"API-fout ({e.__class__.__name__}), opnieuw over {20 * (poging + 1)} s")
            time.sleep(20 * (poging + 1))
    raise SystemExit("API bleef fouten geven")


PAAR = {"type": "array", "items": {"type": "object", "properties": {
    "wat": {"type": "string", "description": "1 tot 3 woorden"}, "waarde": {"type": "string", "description": "Hooguit 200 tekens"}, "bron": {"type": "integer"},
    "nee": {"type": "boolean", "description": "true als dit een minpunt is (bv. geen honden)"}},
    "required": ["wat", "waarde", "bron"]}}

PARK_TOOL = {"name": "park", "description": "De nagekeken feiten van één vakantiepark.", "input_schema": {
    "type": "object", "properties": {
        "plaats": {"type": "string", "description": "Plaats (dorp of stad) zoals de bron die noemt; leeg als onbekend"},
        "ligging": {"type": "string", "description": "Hooguit 6 woorden, bv. 'in het bos op de Veluwe'"},
        "samenvatting": {"type": "string", "description": "Eén of twee zinnen, alleen feiten uit de bronnen"},
        "voorzieningen": {"type": "object", "description": "Alleen sleutels die de bronnen echt bevestigen; laat de rest weg.",
                          "properties": {
                              "zwembad": {"type": "string", "enum": ["subtropisch", "binnen", "buiten", "geen"]},
                              "hond": {"type": "string", "enum": ["ja", "deels", "nee"]},
                              "peuterbad": {"type": "boolean"}, "glijbaan": {"type": "boolean"},
                              "bos": {"type": "boolean"}, "zee": {"type": "boolean"}, "water": {"type": "boolean"},
                              "wellness": {"type": "boolean"}, "binnenspeeltuin": {"type": "boolean"},
                              "restaurant": {"type": "boolean"}, "supermarkt": {"type": "boolean"},
                              "tieners": {"type": "boolean"}}},
        "geschikt": {"type": "array", "maxItems": 4, "items": {"type": "object", "properties": {
            "voor": {"type": "string", "description": "1 of 2 woorden"}, "oordeel": {"type": "string", "description": "Hooguit 4 woorden"},
            "uitleg": {"type": "string", "description": "Hooguit 90 tekens, één korte zin"},
            "toon": {"type": "string", "enum": ["goed", "matig", "nee"]}, "bron": {"type": "integer"}},
            "required": ["voor", "oordeel", "uitleg", "toon", "bron"]}},
        "feiten": PAAR,
        "kosten": PAAR,
        "kosten_toelichting": {"type": "string", "description": "Hooguit 2 korte zinnen (max. 250 tekens)"},
        "huisjes": {"type": "array", "maxItems": 5, "description": "Soorten verblijf die het park zelf noemt",
                    "items": {"type": "object", "properties": {
                        "wat": {"type": "string", "description": "Soort, bv. 'Vrijstaande bungalow' (hooguit 5 woorden)"},
                        "waarde": {"type": "string", "description": "Voor hoeveel personen en wat bijzonder is; hooguit 160 tekens"},
                        "bron": {"type": "integer"}}, "required": ["wat", "waarde", "bron"]}},
        "afstanden": {"type": "array", "maxItems": 6, "description": "Afstanden die de bron noemt, vanaf het park",
                      "items": {"type": "object", "properties": {
                          "wat": {"type": "string", "description": "Waarheen, bv. 'Strand' of 'Efteling'"},
                          "waarde": {"type": "string", "description": "Afstand precies zoals de bron, bv. '2 km'"},
                          "bron": {"type": "integer"}}, "required": ["wat", "waarde", "bron"]}},
        "postcode": {"type": "string", "description": "Postcode van het park als de bron die noemt (1234 AB), anders leeg"},
        "secties": {"type": "array", "maxItems": 3, "items": {"type": "object", "properties": {
            "titel": {"type": "string"}, "anker": {"type": "string"},
            "tekst": {"type": "string", "description": "Een of twee alinea's in <p>-tags, alleen feiten uit de bronnen"},
            "bronnen": {"type": "array", "items": {"type": "integer"}}},
            "required": ["titel", "anker", "tekst", "bronnen"]}},
        "naam_klopt": {"type": "boolean", "description": "false als de bron het park duidelijk anders noemt"},
        "juiste_naam": {"type": "string"},
        "onbruikbaar": {"type": "string", "description": "Vul in als de bronnen niet over dit park gaan of te weinig zeggen"}},
    "required": ["plaats", "ligging", "samenvatting", "voorzieningen", "geschikt", "feiten", "kosten", "secties"]}}

CONTROLE_TOOL = {"name": "controle", "description": "Uitkomst van de feitencontrole.", "input_schema": {
    "type": "object", "properties": {
        "problemen": {"type": "array", "items": {"type": "object", "properties": {
            "veld": {"type": "string"}, "bewering": {"type": "string"},
            "onderdeel": {"type": "string", "enum": ["plaats", "ligging", "samenvatting", "voorzieningen", "geschikt",
                                                     "feiten", "kosten", "kosten_toelichting", "secties", "huisjes",
                                                     "afstanden", "postcode", "anders"],
                          "description": "Waar de bewering staat"},
            "nummer": {"type": "integer", "description": "Bij geschikt, feiten, kosten, secties, huisjes of afstanden: positie in die lijst, tellend vanaf 0"},
            "sleutel": {"type": "string", "description": "Bij voorzieningen: de sleutel, bv. 'peuterbad'"},
            "oordeel": {"type": "string", "enum": ["onjuist", "niet gesteund", "half gesteund"]},
            "bron_zegt": {"type": "string"}, "voorstel": {"type": "string"}},
            "required": ["veld", "bewering", "oordeel", "voorstel", "onderdeel"]}},
        "oordeel": {"type": "string", "enum": ["in orde", "fouten"]}},
    "required": ["problemen", "oordeel"]}}

REGELS = """Je werkt voor welkvakantiepark.nl, een onafhankelijke Nederlandse site die vakantieparken eerlijk vergelijkt.
Regels:
- Gebruik ALLEEN wat letterlijk of ondubbelzinnig in de bronnen staat. Geen kennis van buiten, geen aannames.
- Een voorziening die de bronnen niet noemen, laat je weg (dat betekent 'onbekend'). Zet iets alleen op false als de bron zegt dat het er niet is.
- 'subtropisch' alleen als de bron dat woord gebruikt; 'binnen' als de bron 'overdekt' of 'binnenzwembad' zegt.
- 'peuterbad' alleen bij een peuterbad of uitdrukkelijk bad voor de kleinsten; een waterspeeltuin is geen peuterbad.
- 'bos', 'zee', 'water' alleen als het park erin of eraan ligt volgens de bron; 'in de buurt' telt niet.
- Getallen, bedragen, leeftijden en tijden precies zoals in de bron. Geen prijzen van huisjes; wel vaste bedragen
  (bijvoorbeeld voor een hond per nacht) als de bron die noemt. 'Inbegrepen' alleen als de bron dat zegt.
- Schrijf in gewoon Nederlands, kort, zonder reclametaal en zonder 'wij zijn er geweest' of 'getest'.
- Elk feit, elke kostenregel, elk 'geschikt'-kaartje en elke sectie verwijst naar het nummer van de bron.
- Schrijf nooit 'volgens de bron' of 'de pagina noemt'; schrijf 'volgens <naam van het park of de keten>' als dat nodig is.
  Superlatieven ('grootste', 'langste') alleen met 'volgens <park>' ervoor.
- Spreken twee bronnen elkaar tegen, laat het punt dan weg. Geen feiten over de bronnen zelf.
- Kosten zijn alleen dingen waarvoor je betaalt of die uitdrukkelijk gratis zijn; geen regels of voorwaarden.
  Zet niets dubbel in feiten en kosten.
- Vul de voorzieningen in die bij je feiten horen: noemt een bron een overdekt of indoor zwembad, zet dan zwembad
  op 'binnen' (of 'subtropisch' als de bron dat zegt); een kinderbad of peuterbad geeft peuterbad: true; sauna of
  wellness op het park geeft wellness: true; honden welkom geeft hond 'ja' of 'deels'. De filters op de site werken hierop.
- Vul zwembad, hond, peuterbad, bos, zee en wellness altijd in als de bronnen of de ligging het laten zien, ook als
  het antwoord nee is: 'geen' zwembad, hond 'nee', of false als de bron duidelijk zegt dat iets er niet is. Bos is true
  als het park volgens de bron in of direct aan het bos ligt; zee is true als het strand of de zee volgens de bron op
  loopafstand of binnen een paar kilometer ligt. Laat een sleutel alleen weg als de bronnen er echt niets over zeggen.
- Geen afkortingen of codes die een lezer niet begrijpt; geen vage kaartjes zonder concreet feit (zoals 'rust en ruimte').
"""


def schrijven(park, bronnen, problemen=None):
    t = (f"Park: {park['naam']} ({park.get('keten') or 'zelfstandig'}), provincie {park['provincie']}.\n"
         f"Website: {park['website']}\n\n"
         "Maak de parkpagina: plaats, ligging, samenvatting, voorzieningen, 2 tot 4 'geschikt'-kaartjes (bijvoorbeeld "
         "Peuters, Hond, Bij regen, Rust, Ligging; alleen waar de bronnen iets over zeggen), 5 tot 10 feiten "
         "(zwembad, voor de kleinsten, honden, binnen spelen, eten, adres als genoemd; en als de bron tijden noemt een feit "
         "'Aankomst' en een feit 'Vertrek' met de tijden), de soorten huisjes (huisjes), afstanden naar strand, dorp, "
         "stad en uitjes (afstanden), de postcode, kosten "
         "(alleen wat de bronnen noemen; anders leeg) met een korte toelichting over wat niet op de pagina staat, en 1 "
         "tot 3 secties (Zwembad, Omgeving).\n\n" + bronnenblok(bronnen))
    if problemen:
        t += ("\n\nEen controleur vond deze problemen in je vorige versie. Herstel ze (weghalen mag altijd) en geef de "
              "volledige parkpagina opnieuw:\n" + json.dumps(problemen, ensure_ascii=False, indent=1))
    return vraag(CFG["model_schrijven"], REGELS, t, PARK_TOOL, "schrijven")


def schrappen(uit, problemen):
    """Haalt betwiste onderdelen weg. Geeft (nieuwe pagina, problemen die niet weg te halen zijn)."""
    import copy
    uit = copy.deepcopy(uit)
    weg = {"geschikt": set(), "feiten": set(), "kosten": set(), "secties": set(), "huisjes": set(), "afstanden": set()}
    rest = []
    for p in problemen:
        o = p.get("onderdeel")
        n = p.get("nummer")
        if o in weg and isinstance(n, int) and 0 <= n < len(uit.get(o) or []):
            weg[o].add(n)
        elif o == "voorzieningen" and p.get("sleutel") in (uit.get("voorzieningen") or {}):
            uit["voorzieningen"].pop(p["sleutel"], None)
        elif o == "kosten_toelichting":
            uit["kosten_toelichting"] = ""
        elif o in ("plaats", "ligging", "postcode"):
            uit[o] = ""
        else:
            rest.append(p)  # samenvatting of onbekende plek: niet veilig weg te halen
    for o, nummers in weg.items():
        if nummers:
            uit[o] = [x for i, x in enumerate(uit.get(o) or []) if i not in nummers]
    return uit, rest


def controleren(park, uit, bronnen):
    t = ("Je bent een strenge feitencontroleur en hebt het schrijven niet gezien. Controleer ELKE bewering in deze "
         "parkpagina tegen de bronnen: plaats, ligging, samenvatting, elke voorziening, elk kaartje, elk feit, elke "
         "kostenregel en elke zin in de secties. Een voorziening die ontbreekt is geen fout. Meld alleen echte "
         "problemen: onjuist, niet gesteund of half gesteund. Wees precies bij getallen, bedragen, 'inbegrepen', "
         "peuterbad, subtropisch, hondenregels en ligging. Geef bij elk probleem het onderdeel en, bij een lijst, het "
         "nummer (vanaf 0) of bij voorzieningen de sleutel.\n\n"
         f"Park: {park['naam']}\n\nPARKPAGINA:\n{json.dumps(uit, ensure_ascii=False, indent=1)}\n\n" + bronnenblok(bronnen))
    return vraag(CFG["model_controle"], REGELS, t, CONTROLE_TOOL, "controle")


# ---------------------------------------------------------------- opslaan

SCHEMA = 2  # Parken met een lager schema worden opnieuw nagekeken (zie kandidaten).
# Provincies zonder Noordzeekust.
BINNENLAND = {"drenthe", "overijssel", "gelderland", "utrecht", "flevoland", "noord-brabant", "limburg"}


def geocode(postcode):
    """Middelpunt van een postcode via de PDOK Locatieserver (Kadaster, open data). Geeft (lat, lon) of None."""
    try:
        r = requests.get("https://api.pdok.nl/bzk/locatieserver/search/v3_1/free", timeout=20,
                         params={"q": postcode, "fq": "type:postcode", "rows": 1})
        doc = (r.json().get("response", {}).get("docs") or [None])[0]
        m = re.match(r"POINT\(([0-9.]+) ([0-9.]+)\)", (doc or {}).get("centroide_ll", ""))
        if m:
            return round(float(m.group(2)), 5), round(float(m.group(1)), 5)
    except Exception as e:
        log(f"  postcode niet gevonden ({e.__class__.__name__})")
    return None


def tekst_schoon(s, n):
    """Spaties opschonen en inkorten tot n tekens, maar nooit midden in een woord: eerst op de laatste zin
    proberen, anders op het laatste hele woord."""
    t = re.sub(r"\s+", " ", str(s or "")).strip()
    if len(t) <= n:
        return t
    stuk = t[:n]
    zin = max(stuk.rfind(". "), stuk.rfind("! "), stuk.rfind("? "))
    if zin >= n // 2:
        return stuk[:zin + 1]
    return stuk[:stuk.rfind(" ")].rstrip(",;:") + "…"


def samenvoegen(park, uit, bronnen):
    nieuw = {k: v for k, v in park.items() if k in ("slug", "naam", "provincie", "eiland", "keten", "website", "lat", "lon")}
    if uit.get("naam_klopt") is False and uit.get("juiste_naam"):
        nieuw["naam"] = tekst_schoon(uit["juiste_naam"], 120)
    nieuw["plaats"] = tekst_schoon(uit.get("plaats") or park.get("plaats", ""), 80)
    nieuw["ligging"] = tekst_schoon(uit.get("ligging"), 80)
    nieuw["status"] = "volledig"
    nieuw["nagekeken"] = VANDAAG
    nieuw["aangevuld"] = VANDAAG
    nieuw["samenvatting"] = tekst_schoon(uit.get("samenvatting"), 400)
    nieuw["voorzieningen"] = {k: v for k, v in (uit.get("voorzieningen") or {}).items() if v is not None}
    # Provincies zonder Noordzeekust: daar ligt een park nooit aan zee.
    if "zee" not in nieuw["voorzieningen"] and nieuw.get("provincie") in BINNENLAND:
        nieuw["voorzieningen"]["zee"] = False
    nieuw["geschikt"] = [{k: tekst_schoon(g.get(k), 160) for k in ("voor", "oordeel", "uitleg", "toon")}
                         for g in uit.get("geschikt", [])][:4]
    nieuw["feiten"] = [[tekst_schoon(f["wat"], 80), tekst_schoon(f["waarde"], 240)] + (["nee"] if f.get("nee") else [])
                       for f in uit.get("feiten", [])][:12]
    nieuw["kosten"] = [[tekst_schoon(f["wat"], 80), tekst_schoon(f["waarde"], 240)] for f in uit.get("kosten", [])][:10]
    if uit.get("kosten_toelichting"):
        nieuw["kosten_toelichting"] = tekst_schoon(uit["kosten_toelichting"], 300)
    # Wat geen kosten zijn (wifi gratis, handdoeken liggen klaar) hoort bij de feiten, niet dubbel.
    nieuw["huisjes"] = [[tekst_schoon(f["wat"], 60), tekst_schoon(f["waarde"], 180)] for f in uit.get("huisjes", [])][:5]
    nieuw["afstanden"] = [[tekst_schoon(f["wat"], 60), tekst_schoon(f["waarde"], 40)] for f in uit.get("afstanden", [])][:6]
    for k in ("huisjes", "afstanden"):
        if not nieuw[k]:
            del nieuw[k]
    pc = re.sub(r"\s+", "", str(uit.get("postcode") or "")).upper()
    if re.fullmatch(r"[1-9][0-9]{3}[A-Z]{2}", pc):
        plek = geocode(pc)
        if plek:
            nieuw["lat"], nieuw["lon"] = plek
    nieuw["schema"] = SCHEMA
    nieuw["secties"] = [{"titel": tekst_schoon(s["titel"], 80), "anker": re.sub(r"[^a-z0-9-]", "", s["anker"].lower())[:40] or "info",
                         "tekst": s["tekst"]} for s in uit.get("secties", [])][:3]
    gebruikt = set()
    for lijst in ("feiten", "kosten", "geschikt", "huisjes", "afstanden"):
        for f in uit.get(lijst, []):
            gebruikt.add(int(f.get("bron", 0)))
    for s in uit.get("secties", []):
        gebruikt.update(int(b) for b in s.get("bronnen", []))
    nieuw["bronnen"] = [{"naam": tekst_schoon(b["titel"], 120), "url": b["url"], "bekeken": VANDAAG}
                        for i, b in enumerate(bronnen) if (i + 1) in gebruikt] or \
                       [{"naam": tekst_schoon(bronnen[0]["titel"], 120), "url": bronnen[0]["url"], "bekeken": VANDAAG}]
    return nieuw


def bruikbaar(uit):
    if uit.get("onbruikbaar"):
        return f"bronnen onbruikbaar: {uit['onbruikbaar'][:120]}"
    if len(uit.get("feiten", [])) < 4:
        return "te weinig feiten in de bronnen"
    return ""


def git(*args):
    return subprocess.run(["git", *args], cwd=ROOT, capture_output=True, text=True)


def opslaan_en_pushen(namen, proef):
    if proef:
        return True
    git("add", "parken", "tools/robot/logboek.txt")
    bericht = "Parken nagekeken: " + ", ".join(namen) if namen else "Parkenrobot: geen park gelukt (zie logboek)"
    if git("commit", "-m", bericht).returncode:
        return True
    for _ in range(3):
        git("pull", "--rebase", "-q", "origin", "main")
        if git("push", "-q", "origin", "main").returncode == 0:
            return True
        time.sleep(10)
    log("pushen mislukt")
    return False


def een_park(park, proef):
    log(f"== {park['naam']} ({park['slug']})")
    bronnen = bronnen_voor(park)
    if not bronnen:
        return "site van het park niet bereikbaar"
    log(f"  {len(bronnen)} pagina's: " + ", ".join(b["url"] for b in bronnen))
    uit = schrijven(park, bronnen)
    reden = bruikbaar(uit)
    if reden:
        return reden
    for ronde in range(2):
        c = controleren(park, uit, bronnen)
        problemen = [p for p in c.get("problemen", []) if p.get("oordeel") in ("onjuist", "niet gesteund", "half gesteund")]
        if not problemen:
            break
        log(f"  controle ronde {ronde + 1}: {len(problemen)} problemen")
        if ronde == 1:
            # Wat na herstel nog betwist is, gaat eruit (weghalen is altijd veilig). Lukt dat niet, dan blijft het park basis.
            uit, rest = schrappen(uit, problemen)
            if rest:
                return f"na herstel nog {len(rest)} problemen, bv. {rest[0]['bewering'][:80]}"
            log(f"  {len(problemen)} betwiste onderdelen geschrapt")
            reden = bruikbaar(uit)
            if reden:
                return reden
            break
        uit = schrijven(park, bronnen, problemen)
        reden = bruikbaar(uit)
        if reden:
            return reden
    nieuw = samenvoegen(park, uit, bronnen)
    if proef:
        print(json.dumps(nieuw, ensure_ascii=False, indent=1))
        return ""
    schrijf_json(PARKEN / f"{park['slug']}.json", nieuw)
    index = lees_json(PARKEN / "index.json")
    for r in index:
        if r["slug"] == park["slug"]:
            r["versie"] = int(r.get("versie", 1)) + 1
    schrijf_json(PARKEN / "index.json", index, indent=0)
    return ""


def nakijken(slug=None, proef=False):
    lijst = kandidaten(slug)
    aantal = 1 if slug else int(CFG.get("parken_per_run", 3))
    s = staat()
    s.setdefault("mislukt", {})
    klaar, gedaan = [], 0
    for park in lijst:
        if gedaan >= aantal:
            break
        gedaan += 1
        try:
            reden = een_park(park, proef)
        except Exception as e:
            reden = f"fout: {e.__class__.__name__}: {str(e)[:120]}"
        if reden:
            log(f"  niet gelukt: {reden}")
            s["mislukt"][park["slug"]] = VANDAAG
            if not proef:
                logboek(f"{park['slug']} niet nagekeken ({reden})")
        else:
            log("  nagekeken")
            klaar.append(park["naam"])
            s["mislukt"].pop(park["slug"], None)
            if not proef:
                logboek(f"{park['slug']} nagekeken")
    if not proef:
        staat_opslaan(s)
    opslaan_en_pushen(klaar, proef)
    invoer = sum(v[2] for v in verbruik)
    uitvoer = sum(v[3] for v in verbruik)
    log(f"klaar: {len(klaar)} van {gedaan} nagekeken; tokens in {invoer}, uit {uitvoer}")


def main():
    p = argparse.ArgumentParser()
    p.add_argument("soort", choices=["nakijken"])
    p.add_argument("--slug")
    p.add_argument("--proef", action="store_true")
    a = p.parse_args()
    if a.soort == "nakijken":
        nakijken(a.slug, a.proef)


if __name__ == "__main__":
    main()
