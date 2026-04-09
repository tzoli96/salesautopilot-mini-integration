# AI_LOG.md — SalesAutopilot Mini Integráció

Az AI-val (Claude Sonnet 4.6) folytatott munkamenet főbb döntési pontjai.
A teljes interakció Claude Code CLI-n keresztül zajlott.

---

## 1. API dokumentáció felfedezése

**Helyzet:** A SalesAutopilot API nem jól ismert — a feladat elvárja az ismeretlen API kezelését.

**Mit csináltunk:** Claude Code WebSearch + WebFetch eszközöket használtam az API docs felkutatásához.
Megtalált források:
- `salesautopilot.readme.io/reference/limitations` — APIv2 rate limit dokumentáció
- `github.com/GaborTorma/SalesAutopilot-PHP-API` — régi PHP kliens forráskódja (RAW)

**AI válasza:** Két párhuzamos API réteget azonosított:
- **Régi SAPI API** (`restapi.emesz.com`): `getlists`, `filteredlist/{id}/order/{field}/{dir}/{limit}` stb.
- **APIv2** (`api.salesautopilot.com/v2`): form fields, mailing — de list/subscriber endpoint nincs benne

**Döntés:** A fő funkcionalitáshoz (lista listing, feliratkozók) a régi API-t használjuk.
Az APIv2 rate limit szabályát (`1 aktív kérés per endpoint`) alkalmazzuk a teljes alkalmazásra.

---

## 2. SapiClient kivétel hierarchia

**Kérdés:** Hogyan strukturáljuk a hibakezelést — egyetlen generikus kivétel vagy specifikusak?

**AI javaslata:** 4 különálló kivétel típus:
```
SapiException (alap)
├── SapiAuthException    → 401
├── SapiTimeoutException → cURL timeout / connection refused
└── SapiRateLimitException → 429
```

**Indok:** A view-k különbözőképpen kell kezeljenek minden esetet:
- Auth → redirect login-ra
- Timeout → error.php retry gombbal
- Rate limit → **sárga** (warning) alert, nem piros hiba
- Egyéb → általános error.php

**Döntés elfogadva.** A retry logika (1x sleep(1) + újrapróbálás 429 esetén) saját kiegészítés volt.

---

## 3. A szűrés/rendezés (4. pont) értelmezése

**Helyzet:** A feladat szándékosan nyitva hagyta: "A listanézeten lehessen valamilyen formában
szűrni vagy rendezni a feliratkozókat."

**AI-val megbeszélt opciók:**

| Opció | Előny | Hátrány |
|-------|-------|---------|
| Client-side JS | Egyszerű, 20 rekordon gyors | Nem mutatja API integrációt |
| Server-side rendezés (API) + PHP szűrés | API szintű rendezés látható | Szűrés csak az első 20-on |
| Full server-side (API filter) | Legtisztább | API filter szintaxis ismeretlen/komplex |

**Döntés:** Hibrid megközelítés:
- **Rendezés**: `GET /filteredlist/{id}/order/{field}/{dir}/20` — API szintű, mutatja az integrációt
- **Szűrés**: PHP `array_filter()` az első 20 rekordon — biztonságos fallback, dokumentált trade-off

**Miért ez:** A feladat a gondolkodást értékeli, nem a megvalósítást. A döntés indoklása fontosabb
mint maga a döntés. Ezt a REFLECTION.md-ben is dokumentáltam.

---

## 4. `date_create('')` bug azonosítása és javítása

**Helyzet:** A `formatDate()` függvényt teszteltük unit teszttel:
```php
assert(formatDate('') === '—', 'empty date');
```

**Hiba:** A teszt elbukott. Az eredeti kód:
```php
function formatDate(string $dateStr): string {
    $date = date_create($dateStr);
    return $date ? date_format($date, 'Y-m-d') : ($dateStr ?: '—');
}
```

**AI diagnosztizálta:** `date_create('')` PHP-ban **nem** `false`-t ad vissza — egy `DateTime`
objektumot ad vissza az aktuális idővel! Ezért a `$date ?` feltétel mindig igaz volt üres stringre.

**Javítás:**
```php
if ($dateStr === '') return '—';
$date = date_create($dateStr);
return $date !== false ? date_format($date, 'Y-m-d') : '—';
```

---

## 5. `renderAlert()` elérhetőségi probléma

**Helyzet:** A `renderAlert()` segédfüggvényt először a `layout.php`-ba tettem. A view-k
`ob_start()` → tartalom gyűjtés → `require layout.php` mintát követnek.

**Probléma:** A `renderAlert()` hívás a view-ban (`lists.php`, `subscribers.php`) fut,
de a `layout.php` include csak a view végén fut — tehát a függvény még nem volt definiálva
a hívás pillanatában.

**Megoldás:** Az `index.php`-ba mozgattuk a `renderAlert()` definícióját, mert az mindig
betöltődik minden request elején. A `layout.php`-ból eltávolítottuk a duplikációt.

**Tanulság:** Template rendszer nélküli vanilla PHP-ban figyelni kell az include sorrendekre
és a függvény-láthatóságra.

---

## 6. Oszlop prioritás teszt assertion

**Helyzet:** A subscribers.php teszteltük, hogy az `email` mező előbb jelenik-e meg
a HTML-ben mint a `custom_field`:

```php
// Hibás assertion:
$emailPos  = strpos($html, '>Email<');
$customPos = strpos($html, '>custom_field<');
assert($emailPos < $customPos);
```

**Hiba:** Az assertion elbukott. A HTML-ben whitespace van a tag-ek körül:
```html
<a href="...">
    Email          ← nem ">Email<" hanem ">\n    Email\n    <"
    <span>⇅</span>
</a>
```

**Javítás:** Rugalmasabb assertion:
```php
assert(strpos($html, 'Email') < strpos($html, 'custom_field'));
```

Az implementáció helyes volt — csak a teszt volt túl szigorú.

---

## 7. `function_exists()` guard szükségessége

**Helyzet:** A `lists.php` és `subscribers.php` view fájlokban definiált `formatDate()`,
`normalizeList()` stb. függvényeket több tesztben egymás után include-oltuk. A második
include-nál PHP fatális hibát dobott: "Cannot redeclare formatDate()".

**AI döntése:** `function_exists()` guard minden view-ban definiált függvény köré:
```php
if (!function_exists('formatDate')):
function formatDate(string $dateStr): string { ... }
endif;
```

**Megjegyzés:** Éles alkalmazásban ez az include-alapú függvény definíció anti-pattern.
Ideális megoldás osztályok vagy autoloading lenne — de 60 perces feladatnál ez pragmatikus
kompromisszum, amit a REFLECTION.md-ben is jeleztem.
