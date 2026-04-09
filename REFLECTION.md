# REFLECTION.md — SalesAutopilot Mini Integráció

## Szűrés/rendezés értelmezése (4. pont)

A 4. pontot — "legyen lehetőség valamilyen formában szűrni vagy rendezni a feliratkozókat" —
szándékosan nyitott követelménynek értelmeztem, ahol a döntés indoklása fontosabb, mint maga
a döntés. Server-side rendezést választottam az API `filteredlist/{id}/order/{field}/{dir}/20`
endpointján keresztül, mert ez mutatja az API-val való valódi interakciót, és skálázhatóbb
megoldás, mint a client-side JS. Szűrést PHP szinten valósítottam meg az első 20 rekordon
(`array_filter()`), mert az API text-search szintaxisa nem volt egyértelműen dokumentálva,
és 20 rekordnál ez teljesen elfogadható teljesítményű megközelítés — ezt a trade-off-ot
tudatosan vállaltam és az AI_LOG.md-ben dokumentáltam.

## AI modell

Claude Sonnet 4.6-ot (Claude Code CLI) használtam az egész feladathoz: specifikáció
tervezéstől a kódoláson és tesztelésen át a dokumentációig. A modellt azért választottam,
mert erős kód-orientált gondolkodásban, ismeretlen API dokumentáció értelmezésében, és
a döntési pontok strukturált végigvezetésében.

## Ahol segített az AI, és ahol korrigálni kellett

Az AI hatékonyan segített a `SapiClient` cURL wrapper megírásában, a Docker konfiguráció
felállításában (különösen a `DocumentRoot` átállítás és `mod_rewrite` engedélyezés), és a
teljes hibakezelési struktúra megtervezésében. Korrigálnom kellett egy nem-nyilvánvaló PHP
viselkedést: `date_create('')` nem `false`-t ad vissza, hanem az aktuális idővel inicializált
`DateTime` objektumot — ezt egy elbukott unit teszt tárta fel. Szintén korrigáltam a
`renderAlert()` elhelyezését: a `layout.php`-ban definiált függvény nem volt elérhető a
view-k renderelése közben, ezért az `index.php`-ba kellett áthelyezni.

## Mit csinálnék másképp

Ha újra csinálnám, hamarabb teszteltem volna az API-t egy nyers `curl` paranccsal a kód
megírása előtt — ez hamarabb kiderítette volna a tényleges válasz formátumát és mezőneveket,
és elkerültem volna a normalizációs réteg utólagos hozzáadását. Emellett a view-kban lévő
segédfüggvényeket (`formatDate`, `normalizeList`, `renderCell`) egy dedikált `helpers.php`
fájlba szerveztem volna ki, a `function_exists()` guardok helyett — ez tisztább kódstruktúrát
eredményezett volna, még framework nélkül is.

---

*Futtatás: `cp .env.example .env` → kitölteni a credentials-t → `docker compose up` →
`http://localhost:8080`*
