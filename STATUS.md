# STATUS welkvakantiepark.nl

Laatst bijgewerkt: 16 december 2026 (thema 1.1.2 en plugin 1.0.2 live, 266 parken in het bestand; 248 parken in het bestand).

Lees ook de STATUS van `mdl86/proudkids-artikelen` en `mdl86/energieverstand-artikelen`: daar staan de robot, de server, de weekmail en de vaste afspraken met de eigenaar.

## Wat er draait

- Domein welkvakantiepark.nl (geregistreerd 15 december 2026 bij mijn.host), hoofddomein in het Basic-pakket. WordPress 7.2, Nederlands, https via Let's Encrypt.
- Inloggen: gebruiker `mdl` (de eigenaar). Het beheerdersadres is privé; het thema en de plugin vallen er nooit op terug. Publiek adres: info@welkvakantiepark.nl.
- Ingesteld: permalinks /%postname%/, tijdzone Amsterdam, reacties uit. Zoekmachines toegelaten sinds 16 december 2026, ca. 7:15 (10 nagekeken parken); sitemap /wp-sitemap.xml met pagina's, volledige parken en regio's met minstens 3 volledige parken (nu alleen Limburg). Basisparken blijven noindex.
- LiteSpeed Cache staat aan (door mijn.host meegeïnstalleerd). Na wijzigingen die niet via een bericht gaan (instellingen, thema): in de adminbalk 'alles legen'.
- Thema: `wordpress/thema/` (Welk vakantiepark 1.0.1 sinds 15 december 2026 21:20; eerst 1.0.0, ontwerp versie 2: Young Serif + Figtree, inkt #14232B, meerblauw #0F6E74, koraal #E8664A, zand #F6F3EE). Live sinds 15 december 2026, avond. Bij activeren aangemaakt: 13 regio's, 5 onderwerpen, pagina's Home (voorpagina), Gidsen (berichten), Hoe wij werken, Privacy en cookies, Mijn lijstje; Hallo wereld en voorbeeldpagina naar de prullenbak.
- Plugin: `wordpress/plugin/welkvakantiepark-ophalen.php` (1.0.1 sinds 15 december 2026 21:20: plaats optioneel; eerst 1.0.0), live sinds 15 december 2026, avond. Privacyscan daarna: geen adressen buiten het eigen domein, /wp-json/wp/v2/users 404, auteurspagina's sturen door naar de homepage.

## Opbouw

- `parken/index.json` + `parken/<slug>.json`: het parkenbestand. Status `basis` (naam, plaats, provincie, keten, website; niet in Google) of `volledig` (feiten nagekeken, met `nagekeken`, `feiten` en `bronnen`; wel in Google). Zonder datum, feiten of bronnen zet de plugin een park terug op `basis`.
- Velden van een park: slug, naam, plaats, provincie (een van de 12), eiland (true voor de Waddeneilanden), keten, ligging, website, lat, lon, status, nagekeken (JJJJ-MM-DD), samenvatting, voorzieningen (zwembad: subtropisch/binnen/buiten/geen; hond: ja/deels/nee; peuterbad, glijbaan, bos, zee, water, wellness, binnenspeeltuin, restaurant, supermarkt, tieners: true/false), geschikt (voor, oordeel, uitleg, toon goed/matig/nee), feiten ([wat, waarde, "nee"?]), kosten ([wat, bedrag]), kosten_toelichting, secties (titel, anker, tekst in HTML), bronnen (naam, url, bekeken), aanbieders (winkel, prijs, wat, link = Daisycon-link, datum; alleen uit feeds), beeld + beeld_alt + beeld_bron (Pixabay/Pexels voor sfeer; echte parkfoto's alleen van static-dscn.net uit Daisycon-feeds).
- `index.json` + `artikelen/<slug>.json`: gidsen, zelfde formaat als bij de andere sites. Onderwerpen: zwembad, met-kinderen, met-de-hond, geld-en-boeken, vakanties.
- De plugin haalt elk uur op (40 parken en 5 artikelen per keer) en na een push via `.github/workflows/site-seintje.yml`. Een park wordt alleen bijgewerkt als `versie` in `parken/index.json` hoger is dan op de site.
- WordPress: berichttype `park` (adres /park/<slug>/), regio's als taxonomie (/vakantieparken/<provincie>/, plus waddeneilanden), alle parken op /parken/. Filters en sorteren in de browser; "Mijn lijstje" staat alleen in de browser van de bezoeker (localStorage).
- Google: basisparken noindex en niet in de sitemap; regio-pagina's pas in Google bij minstens 3 nagekeken parken; filteradressen noindex.

## Google

- Search Console onder het eigen Google-account info@welkvakantiepark.nl (aangemaakt door de eigenaar op 16 december 2026; los van de andere sites). Domein-property `sc-domain:welkvakantiepark.nl`, geverifieerd met een TXT-record bij mijn.host (naast het SPF-record; moet blijven staan). Sitemap `https://welkvakantiepark.nl/wp-sitemap.xml` ingediend op 16 december 2026 (eerste status 'Kan niet ophalen', gebruikelijk bij een nieuwe property; robots.txt en sitemap geven 200). In Chrome is dit account nu het standaardaccount voor Search Console; let daarop bij de andere sites (authuser).
- Bing Webmaster Tools: klaar (16 december 2026), onder het account info@welkvakantiepark.nl (Google-login), los van het IQ-account (marc@iq.nl) dat in Chrome ook bij Bing ingelogd is. Site geïmporteerd uit Search Console (alleen leesrecht), sitemap ingediend (status Processing).
- Robotgebruiker van het weekoverzicht (`artikelrobot-rapport@primeval-camera-517013-k3.iam.gserviceaccount.com`) staat er als 'Beperkt' (16 december 2026). daisycon.py heeft welkvakantiepark in SITES: weekoverzicht vanaf 21 december, Daisycon pas na aanmelding.

## Afspraken

- Zie de STATUS van proudkids: "Afspraak inrichting welkvakantiepark" (alle parken meteen in het bestand, volledige pagina's 10 met de hand en daarna 3 per dag, eerst parken met een Daisycon-partner).
- Advertenties: hooguit één banner per scherm; nooit boven het antwoord of tussen filters en het eerste park; vaste ruimte zodat niets verspringt; eigen sub-id per plek (homepage-deals, lijst-<regio>, park-zijbalk); alles gemarkeerd als advertentie of partnerlink. Volgorde van aanbieders op prijs, niet op vergoeding.

## Parkenbestand

- 15 december 2026: 181 basisparken, allemaal live (noindex). Bronnen: de parkenlijst van landal.nl/parken (172 parken; roompot.nl toont dezelfde lijst, de ketens horen bij elkaar, daarom keten "Landal en Roompot") en centerparcs.nl/nl-nl/nederland (9 parken). Provincie volgens de kop op landal.nl; bij de Waddeneilanden is het eiland per park op de parkpagina nagekeken (Vitamaris = Schiermonnikoog, Kaap West en West Terschelling = West-Terschelling, Schuttersbos = Midsland, Boomhiemke = Hollum, Vlieduyn = Oost-Vlieland, Sluftervallei = De Cocksdorp, Bosch en Zee en Vogelmient = De Koog). Plaats ontbreekt nog bij de Landal-parken (de lijst noemt die niet); de robot vult hem bij het nakijken.
- Vijf namen die alleen een plaatsnaam waren, kregen "Park" ervoor zoals in hun adres op landal.nl: Park Gulpen, Park Ameland, Park Zandvoort, Park Callantsoog, Park Bloemendaal aan Zee. Op 16 december 2026 hernoemd volgens landal.nl: Vakantievilla's Kaatsheuvel, Waterpark Volendam, Strandappartementen West Terschelling.
- Let op: Landal "Park Zandvoort" (landal.nl/parken/park-zandvoort) en "Center Parcs Park Zandvoort" staan er allebei in; nakijken of het hetzelfde park is.
- 16 december 2026: 41 EuroParcs-parken in Nederland erbij als basispark (lijst van europarcs.com/map, provincie volgens die kaart; slug europarcs-<naam>, website europarcs.com). molecaten.nl en europarcs.nl weigeren het ophalen via de cloud; bij Molecaten eerst kijken of de server ze wel kan lezen.
- 16 december 2026: 16 Molecaten-parken (molecaten.nl/alle-parken; zonder Van Iterson, Het Landschap en Kruininger Gors, die alleen vaste plaatsen hebben, en zonder Hongarije) en 10 Dormio-parken in Nederland (dormio.nl/resorts-hotels; zonder hotels en buitenland) als basispark. Gelezen via Chrome omdat de cloud die sites niet kan ophalen; of de server ze kan lezen blijkt bij het nakijken.
- Nog toevoegen: TopParken, Vakantieparken van Roompot-dochters en zelfstandige parken. Toevoegen met `python3 tools/parken_toevoegen.py lijst.json` (overschrijft niets).

- 15 december 2026, avond: de 9 Center Parcs-parken volledig nagekeken (status volledig) op basis van centerparcs.nl (parkpagina's, de Aqua Mundo-pagina, plattegronden van Aqua Mundo als pdf voor De Eemhof en Het Heijderbos, praktische informatie De Eemhof). Een aparte controleur liep elke bewering na; correcties verwerkt (huisdier: € 7 per dier per nacht zijn zelf de servicekosten; Eemhof ligt naast het bos, niet erin; Meerdal en Huttenheugte: meren in de omgeving, niet zeker op het park; Bargerveen: veenmoerassen). Peuterbad alleen bij De Eemhof en Het Heijderbos (plattegrond); bij de andere is het onbekend. Limburgse Peel: alleen een opgeslagen kopie van 19 oktober 2026 bereikbaar, daarom die datum als 'nagekeken'. Parc Sandur heeft geen Aqua Mundo.
- Landal "Park Zandvoort" heet volgens landal.nl "Landal Vakantiepark Zandvoort" (Boulevard Barnaart 30, Zandvoort): een ander park dan Center Parcs Park Zandvoort. Naam aangepast naar Vakantiepark Zandvoort.

- 16 december 2026, ochtend: Landal Coldenhove (Eerbeek) volledig nagekeken op basis van drie pagina's van landal.nl, gecontroleerd door een aparte controleur (parkshop niet als supermarkt geteld; spraypark los van het overdekte zwembad). Daarmee 10 volledige parken.

- TradeTracker: publisher-account aangemaakt door de eigenaar op 16 december 2026 (alleen welkvakantiepark.nl), wacht op goedkeuring. Daar zitten Landal (ook Roompot), EuroParcs en Roompot; Center Parcs NL nog nakijken (BE op TradeTracker, andere landen op Awin). Campagnes aanvragen rond vrijdag 18 december (ca. 25 nagekeken parken). Koppeling met de robot (zoals daisycon.py) nog bouwen; daarna mogelijk parkfoto's uit hun materiaal. Daisycon heeft geen Landal, Roompot of EuroParcs.

- Sfeerbeelden (16 december 2026): 14 foto's van Pexels in de mediabibliotheek met slug `wkp-sfeer-<provincie>` en `wkp-sfeer-zwembad` (Pexels-licentie, foto-id in de beschrijving). Het thema toont ze op de homepage (kaartjes, provinciekeuze), op tegels van nagekeken parken zonder eigen foto (met label 'Sfeerbeeld <provincie>') en bovenaan provinciepagina's ('Sfeerbeeld van de streek, geen foto van een park'). Nooit als foto van een park. Vervangen: nieuwe afbeelding uploaden met dezelfde slug. Sinds 1.0.5 krijgt een artikel zonder eigen foto bovenaan een sfeerbeeld op categorie (zwembad→zwembad, vakanties→zeeland, met-kinderen→gelderland, met-de-hond→utrecht, geld-en-boeken→overijssel).

- 16 december 2026: eerste echte parkenrun (10:41 UTC) keurde alle 3 parken af op 1 of 2 restpunten na de herstelronde. Aangepast: na de tweede controle worden betwiste onderdelen geschrapt (functie `schrappen`, controleur geeft onderdeel + nummer); de robot legt het logboek nu ook vast als niets lukt; schrijfregels aangescherpt (geen 'volgens de bron', geen tegenstrijdige of dubbele punten, kosten alleen echte kosten). Handmatig opnieuw gedraaid: 6 parken nagekeken (Hof van Saksen, Het Land van Bartje, De Katjeskelder, Het Grote Zand, Miggelenberg, De Lommerbergen), drie daarvan daarna met de hand opgeschoond. Nu 16 volledige parken. `parken_per_run` naar 6. Eerste artikel live: schoolvakanties-2027 (zonder foto; robot vond geen geschikte).

- 16 december 2026, middag:
  - Search Console: indexering aangevraagd voor artikel schoolvakanties-2027, Hof van Saksen, Limburg, Land van Bartje, Katjeskelder, Grote Zand, Miggelenberg, Lommerbergen, CP Het Meerdal, CP De Kempervennen, CP Parc Sandur (dagquotum ca. 10). Sitemap gelezen, 16 pagina's ontdekt. Coldenhove nog aanvragen.
  - Robot schema 2: haalt ook soorten huisjes (`huisjes`), afstanden (`afstanden`) en postcode op; postcode wordt via PDOK Locatieserver omgezet naar `lat`/`lon`. Volledige parken met schema < 2 worden opnieuw nagekeken, oudste eerst, `herzien_per_run` 3 (binnen `parken_per_run` 6). `max_paginas` 8; meer linkwoorden (accommodatie, aankomst, contact, ligging).
  - Plugin 1.0.2: neemt `huisjes` en `afstanden` over; lat/lon alleen binnen Nederland. Thema 1.0.6: secties Soorten huisjes en Ligging met een OpenStreetMap-kaart die pas na een klik laadt; privacypagina aangevuld (Kaarten).
  - Coördinaten met de hand gezet voor de 6 Landal/Libema-parken van vandaag (PDOK, op postcode).
  - Erbij als basispark: 13 TopParken (zonder Resort Veldhoven, in ontwikkeling), Efteling Bosrijk en Loonsche Land, Safari Resort en Lake Resort Beekse Bergen, Vakantiepark Dierenbos.
- Affiliate-netwerken (16 december 2026): Landal/Roompot en EuroParcs via TradeTracker (aangemeld); Center Parcs NL via TradeDoubler (ook Roompot, EuroParcs, Sunparks daar); TopParken via Awin (8-10%); Beekse Bergen (Lake/Safari Resort) en Bungalows.nl via Daisycon.

- 16 december 2026, eind middag:
  - Daisycon: media 'Welkvakantiepark' (461869, Contentsite, categorie Vakantie, Reizen & Uitgaan) aangemaakt in het bestaande account en geverifieerd met een metatag op de homepage (thema 1.0.7; tag mag niet weg). Wacht op keuring door Daisycon (paar dagen). Daarna aanvragen: Lake Resort & Safari Resort Beekse Bergen en Bungalows.nl.
  - Bing: 23 URL's ingediend via URL Submission (account info@welkvakantiepark.nl gecontroleerd).
  - Thema 1.0.7: zijblok 'Goed om te weten' op parkpagina's (gidsen op hond/zwembad/kinderen, dan geld en vakanties). Thema 1.0.8: onder elke gids tot 4 passende nagekeken parken.
  - Thema 1.0.9: nagekeken parken in de parkenlijst tonen het sfeerbeeld van hun provincie (met label).
  - Thema 1.1.0/1.1.1 (avond 16 december): 31 extra sfeerbeelden van Pexels (slug `wkp-sfeer-<provincie>-2..4` en `wkp-sfeer-algemeen-1..2`, alt-tekst in de mediabibliotheek, foto-id in de beschrijving; alleen foto's waarvan de Pexels-omschrijving een plek in Nederland noemt of die algemeen zijn). Het thema kiest per pagina steeds een nog niet getoonde foto (eerst de provincie, dan algemeen); provinciekeuze op de homepage gebruikt `-2`. Gecontroleerd: geen dubbele foto's op home, Drenthe, Limburg, zwembadlijst en een gids.
  - Kenmerken van de 16 volledige parken nagelopen tegen de feiten: Hof van Saksen kreeg zwembad 'binnen' (bron: 'indoor design zwembad') en wellness; Parc Sandur en Limburgse Peel peuterbad (kinderbad). Sandur: of het zwembad overdekt is staat niet op de bron, dus onbekend gelaten. Robotregel toegevoegd: voorzieningen invullen die bij de feiten horen.
  - Thema 1.1.2: korte inleiding per provincie (functie `wkp_regio_intro`, algemene ligging en natuur, geen cijfers) met link naar Schoolvakanties 2027.
  - Twee extra gidsen handmatig gestart door de eigenaar: voorjaarsvakantie-vakantiepark en bijkomende-kosten-vakantiepark (beide gepubliceerd, controle in orde). Drenthe heeft nu 3+ volledige parken en staat open voor Google.

- TradeDoubler (16 december 2026): account aangemaakt door de eigenaar, site WelkVakantiepark.nl (3515222) wacht op validatie door Network Quality; DAC7-gegevens nog invullen voor uitbetaling. Daar: Center Parcs NL, Roompot, EuroParcs. Awin (16 december 2026): account Welkvakantiepark.nl (3190639) aangemaakt; promotietype Editorial content + Vergelijker. Daar: TopParken. Campagnes aanvragen na goedkeuring, rond vrijdag 18 december. Later eventueel energieverstand en proudkids als extra site toevoegen.

- 17 december 2026: PageSpeed (mobiel) gemeten via pagespeed.web.dev: homepage 100/100/100/100 (LCP 0,9 s), Drenthe 99/100/100/100 (LCP 2,0 s door de grote foto), parkpagina De Lommerbergen 100 overal (LCP 0,9 s), gids bijkomende kosten 100 overal (LCP 1,9 s). CLS overal 0. Geen actie nodig. Search Console: het quotum loopt 24 uur; in Chrome altijd met `authuser=info%40welkvakantiepark.nl` openen, omdat daar ook een ander Google-account standaard is.

- 17 december 2026, parkenrun 10:41 UTC: Port Greve, Beach Resort Kamperland en Noordzee Resort Vlissingen opnieuw nagekeken (schema 2: huisjes, afstanden, kaart). Drie kleine correcties met de hand. De drie Center Parcs-parken (Limburgse Peel, De Eemhof, De Huttenheugte) gaven 'site van het park niet bereikbaar': centerparcs.nl laat de robot op de server niet binnen. Ze worden 14 dagen overgeslagen. Nog zonder kaart: alle negen Center Parcs-parken en Coldenhove.

## Nog te doen

1. (klaar: info@welkvakantiepark.nl is een doorstuuradres, 15 december 2026)
2. Parkenbestand vullen (alle parken als basis) en de eerste 10 volledig nakijken.
3. Robot: `tools/robot/parken.py` (16 december 2026) kijkt per run 3 basisparken na (eerst `parken/volgorde.txt`, dan op keten en naam; daarna elk volledig park na 90 dagen opnieuw). Werkwijze: pagina's van de eigen site van het park (alleen dat domein, hooguit 6), schrijver (Sonnet) met bron per feit, aparte controleur, één herstelronde; blijft er een fout, dan blijft het park basis en komt het 14 dagen niet terug. Logboek: `tools/robot/logboek.txt`. Installatie via `installeer.sh` in mdl86/proudkids-artikelen (vraagt de sleutel ANTHROPIC_API_KEY_WELKVAKANTIEPARK, maakt deploy key `deploykey-welkvakantiepark`, cron dagelijks 10:41 UTC `draai.sh welkvakantiepark parken`). Op de server gezet op 16 december 2026 (deploy key 'artikelrobot hetzner' met schrijfrecht, eigen sleutel ANTHROPIC_API_KEY_WELKVAKANTIEPARK in .env, cron 10:41 UTC). Proefrun op Hof van Saksen geslaagd (5 pagina's, controle in orde, ca. 13.000 tokens in en 6.000 uit); daarna afkappen midden in een woord verholpen. Eerste echte run: 16 december 2026 10:41 UTC. Artikelen ('Goed om te weten'): `tools/robot/robot.py` (kopie van energieverstand) met `REDACTIE.md`, `SJABLONEN.md`, `ONDERWERPEN.md` (18 onderwerpen, schoolvakanties en voorjaarsvakantie met piekmaand voorop), `AFFILIATE.md` (nog leeg) en `tools/robot/controle.md`; bronnen in `robot.json` (rijksoverheid, overheid.nl, ACM/ConsuWijzer, Consumentenbond, ANWB, RIVM, ketens alleen voor eigen aanbod). Cron ma/wo/vr 12:22 UTC `draai.sh welkvakantiepark nieuw` staat in installeer.sh (16 december 2026); werkt pas nadat de eigenaar installeer.sh opnieuw heeft gedraaid.
4. Daisycon aanmelden bij ongeveer 15 volledige parken.

## Onbekend

- Hoeveel parken er in totaal komen (schatting enkele honderden).
