# Specifikáció — SalesAutopilot Mini Integráció

## 1. Áttekintés

Egyszerű, Dockerben futtatható PHP webalkalmazás, amely a SalesAutopilot REST API-ját
integrálja. A felhasználó megtekintheti az API-fiókjában lévő listákat és azok feliratkozóit,
szűrési/rendezési lehetőséggel.

**Időkeret**: ~60 perc  
**Stack**: Vanilla PHP 8.3, Tailwind CSS CDN, Docker (Apache), cURL  
**Deliverable**: Publikus GitHub repó

---

## 2. API referencia

### Két API réteg

| API | Base URL | Mire való |
|-----|----------|-----------|
| Régi SAPI API (v1) | `http://USERNAME:PASSWORD@restapi.emesz.com/` | Lista listing, feliratkozók |
| SalesAutopilot APIv2 | `https://api.salesautopilot.com/v2` | Form fields, mailing, global vars |

### Használt endpointok (v1 — fő funkcionalitás)

| Endpoint | Metódus | Leírás | Válasz mezők |
|----------|---------|--------|--------------|
| `/getlists` | GET | Összes lista | `nl_id`, `nl_name`, `count`, `created` |
| `/list/{nl_id}` | GET | Lista összes feliratkozója | összes mező |
| `/filteredlist/{nl_id}/order/{field}/{dir}/{limit}` | GET | Rendezett + limitált lista | összes mező |
| `/listtotalcount/{nl_id}` | GET | Feliratkozók száma | `count` |
| `/listfields/{nl_id}` | GET | Lista mezői | mezőnevek |

### APIv2 rate limiting (kritikus!)

- **1 aktív kérés per endpoint per user** — párhuzamos kérés → `429 Too Many Requests`
- Különböző `newsletterId`-kre párhuzamos kérés megengedett
- Implementáció: **kizárólag szekvenciális kérések**, retry 1x `429` esetén

### Autentikáció

```
HTTP Basic Auth: Authorization: Basic base64(username:password)
Alternatív: http://username:password@restapi.emesz.com/endpoint
```

---

## 3. Fájlstruktúra

```
/
├── docker-compose.yml          ← docker compose up → localhost:8080
├── .env.example                ← SAPI_USERNAME= és SAPI_PASSWORD= (üres)
├── .env                        ← gitignored! valódi credentials
├── src/
│   ├── public/
│   │   └── index.php           ← Front controller + router
│   ├── SapiClient.php          ← API wrapper osztály
│   └── views/
│       ├── layout.php          ← HTML shell, Tailwind CDN
│       ├── login.php           ← API kulcs form
│       ├── lists.php           ← Listák táblázata
│       ├── subscribers.php     ← Feliratkozók + filter/sort UI
│       └── error.php           ← Általános hibaoldal
├── AI_LOG.md
└── REFLECTION.md
```

---

## 4. Funkcionális követelmények

### F1 — Autentikáció

**Mit kell tudnia:**
- `.env`-ből automatikusan betölti `SAPI_USERNAME` és `SAPI_PASSWORD` értékeket
- Login form megjelenítése (pre-fill az env értékekkel ha megvannak)
- Form submit → PHP session-be menti a credentials-t
- Session aktív → automatikusan átugorja a login oldalt
- Logout gomb minden oldalon

**Oldalak flow:**
```
GET /          → ha nincs session → login.php
               → ha van session  → lists.php

POST /login    → validál → session set → redirect /lists
GET /logout    → session destroy → redirect /
```

**Session kulcsok:** `sapi_username`, `sapi_password`

**UI elemek (login.php):**
- Tailwind card-ban: két input (username, password)
- Submit gomb: "Bejelentkezés / Listák megtekintése"
- Ha `.env` prefill van: info szöveg "Adatok betöltve a .env fájlból"
- Hiba esetén: piros alert box az input felett

---

### F2 — Lista listing

**Mit kell tudnia:**
- Session credentials-szel `GET /getlists` hívás
- Táblázatban megjelenít: **Név**, **Méret (feliratkozók száma)**, **Létrehozás dátuma**
- Minden sor kattintható → átvisz a feliratkozók oldalra
- Listák száma megjelenik az oldal tetején

**Táblázat oszlopai:**

| # | Neve | Feliratkozók | Létrehozva | Műveletek |
|---|------|-------------|------------|-----------|
| 1 | Hírlevél 2024 | 1 234 | 2024-01-15 | [Megnyit] |

**Rendezés:** A táblázat fejléce kattintható (client-side JS, mivel a listák száma általában kicsi)

**Üres állapot:** Ha nincs egy lista sem → "Nem találtunk listákat ebben a fiókban."

---

### F3 — Feliratkozó lista (első 20)

**Mit kell tudnia:**
- `GET /filteredlist/{nl_id}/order/{sort_field}/{sort_dir}/20` hívás
- Megjelenik: minden elérhető mező amit a lista tartalmaz
- Fixen megjelenített oszlopok: **Email**, **Státusz**, **Regisztráció dátuma**
- Egyéb mezők: dinamikusan az API válasz alapján
- Felső sorban: lista neve + vissza gomb a listák oldalra
- Feliratkozók száma kiírva: "1-20 / X feliratkozó"

**URL struktúra:**
```
GET /subscribers?list_id={nl_id}&sort_field=email&sort_dir=asc
```

---

### F4 — Szűrés és rendezés (server-side)

**Rendezés:**
- Minden táblázat fejléc kattintható nyíllal (▲ / ▼)
- Kattintásra GET paramétert állít: `?sort_field=email&sort_dir=asc`
- Az API `filteredlist/{nl_id}/order/{field}/{dir}/20` endpointot hívja
- Alapértelmezett: `sort_field=email`, `sort_dir=asc`

**Szűrés:**
- Egy szöveges input mező: "Email szűrő" placeholder
- Submit → GET param: `?filter_value=valami`
- Server-side: a visszakapott 20 találaton belül email contains szűrés
  *(Ha az API nem támogat text filtert, PHP-ban szűrünk az első 20-on)*
- Szűrő + rendezés egyszerre működik: GET paraméterek összeadódnak

**Döntés indoklása (REFLECTION.md-be):**
> Az első 20 feliratkozóra server-side rendezést alkalmazunk (API szintű),
> szűréshez PHP-ban szűrünk a visszakapott találatokon belül. Ez megmutatja
> az API-val való interakciót, miközben realisztikus marad (20 rekordnál
> client-side szűrés is teljesen elfogadható lett volna).

---

## 5. Hibakezelési követelmények

### H1 — Érvénytelen / hibás API kulcs

**Trigger:** API `401 Unauthorized` válasz  
**Viselkedés:**
- Session törlése
- Redirect login oldalra
- Piros alert: "Érvénytelen API kulcs. Kérjük, ellenőrizze a megadott adatokat."
- Soha ne jelenjen meg nyers JSON vagy fehér oldal

### H2 — Üres lista (0 feliratkozó)

**Trigger:** Lista megnyitása, feliratkozó count = 0  
**Viselkedés:**
- Táblázat megjelenik, de üres
- Szürke info box a táblázat helyén: "Ennek a listának még nincs feliratkozója."
- Szűrő/rendező UI is megjelenik (konzisztens layout)
- Ne craselje az alkalmazást

### H3 — API timeout / nem válaszol

**Trigger:** cURL timeout (10 másodperc)  
**Viselkedés:**
- Try/catch a SapiClient-ben
- error.php megjelenik: "A SalesAutopilot API jelenleg nem elérhető. Kérjük, próbáljon néhány perc múlva."
- Retry gomb (egyszerű refresh link)
- Az alkalmazás nem fagy be (PHP process nem blokkolódik)

### H4 — Rate limit (429 Too Many Requests)

**Trigger:** `429` HTTP válasz az API-tól  
**Viselkedés:**
- 1 másodperc várakozás után automatikus retry (1x)
- Ha retry is 429 → hibaüzenet: "Túl sok kérés. Kérjük, várjon egy percet és próbálja újra."
- Log a PHP error_log-ba: `[SAPI] Rate limit hit on endpoint: {endpoint}`
- Minden kérés szekvenciális (párhuzamos cURL multi tiltott)

---

## 6. Docker konfiguráció

```yaml
# docker-compose.yml elvárások
services:
  app:
    image: php:8.3-apache
    ports:
      - "8080:80"
    volumes:
      - ./src/public:/var/www/html
      - ./src:/var/www/src
    env_file:
      - .env
```

**Egyetlen parancs**: `docker compose up` → `http://localhost:8080`  
**Adatbázis**: nem szükséges  
**PHP extensionök**: csak `curl` (alapban benne van az apache image-ben)

---

## 7. UI/UX elvárások

**CSS framework**: Tailwind CSS CDN (Play CDN — development mód)

```html
<script src="https://cdn.tailwindcss.com"></script>
```

**Komponensek:**
- Navigációs sáv: app név + logout gomb (minden oldalon)
- Alert box: piros (hiba), sárga (figyelmeztetés), zöld (siker)
- Táblázat: csíkos sorok, hover highlight, responsive
- Töltés jelzés: form submit-nél spinner vagy disabled állapot

**Responsive**: nem elvárás, de Tailwind alapból mobilbarát

---

## 8. .env.example

```env
# SalesAutopilot API hitelesítési adatok
# Ezeket az adatokat a SalesAutopilot fiókodban találod
SAPI_USERNAME=
SAPI_PASSWORD=
```

---

## 9. Deliverables checklist

| Deliverable | Leírás | Státusz |
|-------------|--------|---------|
| `docker-compose.yml` | `docker compose up` → fut | ☐ |
| `.env.example` | Üres kulcsokkal | ☐ |
| `src/` | PHP alkalmazás | ☐ |
| `AI_LOG.md` | Döntési pontok AI-val | ☐ |
| `REFLECTION.md` | 8–12 mondat | ☐ |
| GitHub repo publikus | Mindenki láthatja | ☐ |

---

## 10. Értékelési szempontok (amit a feladat keres)

1. **Gondolkodásmód**: Hogyan közelíted meg az ismeretlen API-t?
2. **AI használat**: Hogyan használod az AI-t, hol korrigálod?
3. **Nyitott követelmény kezelése**: A 4. pont (szűrés/rendezés) szándékosan nyitva — hogyan értelmezed?
4. **Hibakezelés minősége**: Mind a 4 eset le van-e kezelve értelmesen?
5. **Docker egyszerűség**: `docker compose up` működik-e?
6. **Kódminőség**: Olvasható, strukturált, de nem over-engineered
