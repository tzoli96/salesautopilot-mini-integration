# Iteration 8 — Deliverables: AI_LOG.md + REFLECTION.md + GitHub

## Cél

A technikai deliverable-ök mellé elkészíteni az előírt dokumentációt,
amely a gondolkodásmódot és az AI-hasznáaltat mutatja be.

## Deliverables

- `AI_LOG.md` — döntési pontok az AI-val
- `REFLECTION.md` — 8–12 mondat összefoglaló
- GitHub repo: publikus, minden fájl rajta

---

## AI_LOG.md struktúra

A feladat elvárja: "főbb döntési pontok legyenek benne: hogyan kérdeztél,
hogyan javíttattál hibát, hogyan jutottál el egy-egy megoldásig."

**Nem kell minden prompt** — csak a lényeges döntési pontok.

**Ajánlott struktúra:**

```markdown
# AI_LOG.md — SalesAutopilot Mini Integráció

## 1. API endpoint felfedezése
**Kérdés:** ...
**AI válasza:** ...
**Döntés:** ...

## 2. SapiClient hibakezelési architektúra
...

## 3. filteredlist endpoint szintaxis
...

## 4. Rate limit retry logika
...

## 5. Szűrés/rendezés döntés (4. pont)
...

## 6. [Ha volt] Javított hiba
...
```

**Ajánlott döntési pontok dokumentálni:**
1. Melyik API endpointot választottuk listák/feliratkozókhoz és miért
2. A kivétel hierarchia döntés (miért 4 különböző Exception típus)
3. Szűrés/rendezés értelmezése (intentionally open pont)
4. Bármilyen API response format meglepetés (pl. más mezőnév mint vártuk)
5. Bármilyen bug amit az AI segített megoldani

---

## REFLECTION.md — kötelező tartalom

A feladat elvárja: **8–12 mondat** az alábbi négy témáról:

### 1. Szűrés/rendezés döntés indoklása (4. pont)

> *Hogyan értelmezted a 4. pont szűrés/rendezés követelményt, és miért pont úgy döntöttél?*

Template:
> "A 4. pontot úgy értelmeztem, hogy a feliratkozók listáján legyen lehetőség
> valamilyen formában rendezni és/vagy szűrni. Server-side rendezést
> választottam az API `filteredlist/order` endpointján keresztül, mert ez
> mutatja az API-val való valódi interakciót és skálázhatóbb megoldás.
> Szűrést PHP szinten valósítottam meg az első 20 rekordon, mert az API
> text-search szintaxisa nem volt egyértelműen dokumentált, és 20 rekordnál
> ez teljesen elfogadható teljesítményű megközelítés."

### 2. AI modell választás

> *Melyik AI modellt használta és miért?*

Template:
> "Claude Sonnet 4.6-ot használtam az egész feladathoz, mert erős kóddal
> kapcsolatos gondolkodásban és az ismeretlen API dokumentáció értelmezésében.
> [Opcionálisan: GPT-4-et is bevontam X esetben, mert...]"

### 3. Hol segített az AI, hol kellett korrigálni

> *Hol segített az AI, hol kellett korrigálni vagy más modellt bevonni?*

Template:
> "Az AI hatékonyan segített a SapiClient cURL wrapper megírásában és a
> Docker konfiguráció felállításában. Korrigálnom kellett az API endpoint
> URL formátumot — az AI a dokumentált `filteredlist/{id}` helyett más
> szintaxist javasolt, amelyet az API visszautasított. A hibakezelési
> kivétel hierarchiát az AI javasolta, én csak a retry logikát finomítottam."

### 4. Mit csinálnék másképp

> *Mi az, amit ha újra csinálnád, másképp csinálnál?*

Template:
> "Ha újra csinálnám, hamarabb teszteltem volna az API-t egy alap cURL
> paranccsal, még a kód megírása előtt — ez megspórolta volna a mezőnév
> inkonzisztenciák miatti refaktort. Emellett a .env betöltést kiszerveztem
> volna egy külön osztályba a `index.php` zsúfoltságának csökkentése érdekében."

---

## GitHub repo checklist

```
Publikus repó tartalma:
├── docker-compose.yml     ✓
├── .env.example           ✓
├── .gitignore             ✓ (.env nincs benne!)
├── src/
│   ├── public/index.php   ✓
│   ├── SapiClient.php     ✓
│   └── views/             ✓
├── AI_LOG.md              ✓
└── REFLECTION.md          ✓
```

**NEM szerepel a repóban:**
- `.env` (gitignored)
- `vendor/` (ha van Composer)
- IDE fájlok (`.idea/`, `.vscode/`)

**README.md** (opcionális, de ajánlott):
```markdown
## Futtatás

1. `cp .env.example .env` — kitölteni a SAPI credentials-t
2. `docker compose up`
3. Böngészőben: http://localhost:8080
```

---

## Acceptance criteria

- [ ] `AI_LOG.md` tartalmaz legalább 3 döntési pontot részletes kontextussal
- [ ] `REFLECTION.md` tartalmaz 8–12 mondatot, mind a 4 kérdésre válaszol
- [ ] GitHub repo publikus
- [ ] `docker compose up` README-ben dokumentálva (vagy REFLECTION-ban)
- [ ] `.env` nincs a repóban
- [ ] Minden deliverable a repo gyökerében vagy `src/`-ban van

## Időbecslés

| Iteration | Becsült idő |
|-----------|------------|
| 1 — Docker skeleton | 8 perc |
| 2 — SapiClient | 12 perc |
| 3 — Auth flow | 8 perc |
| 4 — Lists oldal | 8 perc |
| 5 — Subscribers oldal | 8 perc |
| 6 — Filter/sort | 6 perc |
| 7 — Hibakezelés | 5 perc |
| 8 — Deliverables | 5 perc |
| **Összesen** | **~60 perc** |
