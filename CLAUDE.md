# CLAUDE.md — SalesAutopilot Mini Integration

## Projekt kontextus

Próbafeladat: egyszerű, Dockerben futtatható PHP webalkalmazás, amely a SalesAutopilot (SAPI)
REST API-ját integrálja. Cél: megmutatni a gondolkodásmódot, az ismeretlen API kezelését,
az AI-asszisztált fejlesztést, és a nyitva hagyott követelmények önálló értelmezését.

GitHub repó: publikus kell legyen, minden deliverable-lel.

---

## Stack döntések

| Döntés | Választás | Indok |
|--------|-----------|-------|
| PHP | Vanilla PHP 8.3 | 60 perces feladathoz framework overhead felesleges; 8.3 a legfrissebb stabil |
| CSS | Tailwind CSS CDN | Nincs build step, gyors prototipizálás, modern utility-first |
| HTTP kliens | cURL (natív PHP) | Nincs Composer-függőség, elegendő az API hívásokhoz |
| Routing | Front controller pattern (`public/index.php`) | Egyszerű, framework nélkül elegáns |
| Session | PHP natív session | Auth state tárolásához, nincs DB szükséges |
| Filter/sort | Server-side GET paraméterrel | Mutatja az API-val való valódi interakciót |
| Auth | .env prefill + felülírható form | Rugalmas: env-ből tölt be, de manuálisan is megadható |

---

## API referencia (SalesAutopilot REST API)

**Base URL**: `http://USERNAME:PASSWORD@restapi.emesz.com/`
- HTTP Basic Auth: a credentials a URL-ben vagy Authorization headerben

**Kulcs endpointok:**

| Endpoint | Metódus | Leírás |
|----------|---------|--------|
| `getlists` | GET | Összes lista (név, méret, létrehozás dátuma) |
| `list/{nl_id}` | GET | Lista összes feliratkozója |
| `filteredlist/{nl_id}/order/{field}/{dir}/{limit}` | GET | Rendezett + limitált feliratkozók |
| `listtotalcount/{nl_id}` | GET | Feliratkozók száma |
| `listfields/{nl_id}` | GET | Lista mezői (szűréshez) |

**Fontos megszorítások:**
- APIv2: párhuzamos kérések tiltottak → minden hívás szekvenciális
- Timeout: 10 másodperc per kérés
- Encoding: UTF-8, URL-encode a query string értékeket

---

## Fájlstruktúra

```
/
├── docker-compose.yml
├── .env.example
├── .env                    ← gitignored!
├── src/
│   ├── public/
│   │   └── index.php       ← Front controller, Tailwind CDN, routing
│   ├── SapiClient.php      ← API wrapper (cURL, hibakezelés, timeout)
│   ├── Router.php          ← Minimal path-based router
│   └── views/
│       ├── layout.php      ← HTML shell, Tailwind CDN import
│       ├── login.php       ← API kulcs form (.env prefill)
│       ├── lists.php       ← Lista felsorolás
│       ├── subscribers.php ← Feliratkozók (filter/sort UI + tábla)
│       └── error.php       ← Általános hibaoldal
├── AI_LOG.md
└── REFLECTION.md
```

---

## Konvenciók

- **PHP stílus**: PSR-12 közelítő, de nem strict (próbafeladat → pragmatikus)
- **Fájlnév**: PascalCase osztályok, snake_case fájlok a views-ban
- **HTML template**: Inline PHP a views-ban (nincs Twig/template engine)
- **Hibakezelés**: try/catch + user-friendly üzenet minden API hívásnál
- **Session kulcsok**: `sapi_username`, `sapi_password`
- **GET paraméterek**: `?sort_field=email&sort_dir=asc&filter_field=email&filter_value=foo`

---

## Hibakezelési követelmények (mind teljesítendő)

| Eset | Elvárás | Megvalósítás |
|------|---------|--------------|
| Érvénytelen API kulcs | Érthető hibaüzenet, nem fehér oldal / nyers JSON | Flash üzenet + visszadobás login-ra |
| Üres lista (0 feliratkozó) | Ne törjön el, ne maradjon üres magyarázat nélkül | "Nincs feliratkozó" üzenet a táblán belül |
| API timeout | Graceful degradation, ne fagyjon be | 10s curl timeout + error oldal |
| Rate limit (párhuzamos tiltás) | Kezelt | Szekvenciális kérések, retry 1x, majd hibaüzenet |

---

## Deliverables checklist

- [ ] `docker-compose.yml` — `docker compose up` → elindul az app
- [ ] `.env.example` — üres kulcsokkal, valódi `.env` nincs commitolva
- [ ] `src/` — PHP alkalmazás kódja
- [ ] `AI_LOG.md` — AI interakciók főbb döntési pontokkal
- [ ] `REFLECTION.md` — 8–12 mondat: szűrés döntés, AI modell, tanulságok

---

## Amit NE csinálj

- Ne adj hozzá Composer-t / vendor mappát (kivéve ha indokolt és elmagyarázott)
- Ne használj PHP frameworköt (Laravel, Symfony, Slim)
- Ne commitold a `.env`-et
- Ne adj hozzá adatbázist (szükségtelen)
- Ne rakj párhuzamos cURL kéréseket (rate limit!)
- Ne hagyj nyers JSON hibaválaszt a UI-on

---

## Docker setup elvárás

```yaml
# docker-compose.yml-nek ezt kell tudnia:
docker compose up   # → http://localhost:8080 elérhetővé válik
```

PHP verzió: 8.3, Apache, port: 8080 → 80 mapping.
