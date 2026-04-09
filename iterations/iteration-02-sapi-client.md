# Iteration 2 — SapiClient.php

## Cél

Megírni az API wrapper osztályt, amely minden SalesAutopilot API hívást kezel:
autentikáció, timeout, rate limit kezelés, hibadobás.

## Deliverables

- `src/SapiClient.php`

## Részletek

### Osztály felelőssége

```
SapiClient
├── __construct(string $username, string $password)
├── getLists(): array                          → F2: listák lekérése
├── getSubscribers(string $listId, ...): array → F3: első 20 feliratkozó
├── getListFields(string $listId): array       → szűréshez elérhető mezők
└── private request(string $endpoint, ...): array  → cURL wrapper
```

### Konstansok

```php
private const BASE_URL     = 'http://restapi.emesz.com/';
private const TIMEOUT_SEC  = 10;
private const RETRY_ON_429 = 1;     // max 1 retry rate limit esetén
private const RETRY_DELAY  = 1;     // másodperc várakozás retry előtt
```

### `request()` — private cURL wrapper

```php
private function request(string $endpoint, string $method = 'GET', array $body = []): array
```

**cURL beállítások:**
- `CURLOPT_USERPWD` = "username:password" (Basic Auth)
- `CURLOPT_TIMEOUT` = 10
- `CURLOPT_CONNECTTIMEOUT` = 5
- `CURLOPT_RETURNTRANSFER` = true
- `CURLOPT_HTTPHEADER` = `['Accept: application/json']`
- `CURLOPT_FOLLOWLOCATION` = true

**HTTP státusz kezelés:**

| HTTP kód | Kivétel típus | Üzenet |
|----------|--------------|--------|
| 200 | — | OK, return parsed JSON |
| 401 | `SapiAuthException` | "Érvénytelen API kulcs" |
| 429 | `SapiRateLimitException` | Retry 1x, aztán throw |
| 0 (timeout) | `SapiTimeoutException` | "API nem elérhető (timeout)" |
| egyéb | `SapiException` | "Váratlan API hiba: {code}" |

### Retry logika rate limit esetén

```php
// Pszeudokód
for ($attempt = 0; $attempt <= self::RETRY_ON_429; $attempt++) {
    $response = $this->executeCurl($url);
    if ($response->status !== 429) break;
    if ($attempt < self::RETRY_ON_429) {
        sleep(self::RETRY_DELAY);
        error_log("[SAPI] Rate limit hit, retrying: $endpoint");
        continue;
    }
    throw new SapiRateLimitException("Rate limit elérve: $endpoint");
}
```

### `getLists(): array`

```
GET /getlists
```

**Várható válasz:**
```json
[
  {
    "nl_id": "123",
    "nl_name": "Hírlevél 2024",
    "count": 1500,
    "created": "2024-01-15 10:30:00"
  }
]
```

**Return:** tömb a fenti struktúrával.

### `getSubscribers(string $listId, string $sortField, string $sortDir, int $limit = 20): array`

```
GET /filteredlist/{listId}/order/{sortField}/{sortDir}/{limit}
```

**Paraméterek:**
- `$sortField`: pl. "email", "created" — az elérhető mezők egyike
- `$sortDir`: "asc" | "desc"
- `$limit`: fix 20

**Return:** feliratkozók tömbje.

### `getListFields(string $listId): array`

```
GET /listfields/{listId}
```

**Return:** mezőnevek tömbje — szűrő/rendező UI-hoz.

### Kivétel hierarchia

```php
class SapiException extends RuntimeException {}
class SapiAuthException extends SapiException {}
class SapiTimeoutException extends SapiException {}
class SapiRateLimitException extends SapiException {}
```

Ezeket a view-k catch-elik és megfelelő UI-t mutatnak.

## Acceptance criteria

- [ ] `new SapiClient($user, $pass)` nem dob kivételt konstruktorban
- [ ] `getLists()` visszaad egy tömböt vagy dob `SapiException`-t
- [ ] `401` → `SapiAuthException` dobódik
- [ ] `cURL timeout` → `SapiTimeoutException` dobódik
- [ ] `429` → 1 retry után `SapiRateLimitException` dobódik
- [ ] Párhuzamos cURL hívás nincs (minden hívás szekvenciális)
- [ ] `error_log("[SAPI] ...")` minden hibánál

## Megjegyzések

- A `BASE_URL` esetleg el kell dönteni: a régi API (restapi.emesz.com) HTTP-s, HTTPS nem biztos.
  Ha SSL hiba → `CURLOPT_SSL_VERIFYPEER = false` (csak development-ben!)
- Az API válasz formátumát (JSON vs XML) az első valódi API híváskor kell validálni.
  Ha XML → `simplexml_load_string()` helyett `json_decode()` → parse hiba → kérdezd az AI-t.
- A `filteredlist` endpoint esetleg POST kell filterhez — ha GET-tel nem megy, kipróbálni POST-tal.
