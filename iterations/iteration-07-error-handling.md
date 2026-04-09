# Iteration 7 — Hibakezelés (mind a 4 eset)

## Cél

Meggyőződni arról, hogy az összes előírt hibakezelési eset le van fedve,
és minden esetben érthető visszajelzés jelenik meg a felhasználónak.

## Deliverables

- `src/views/error.php` — általános hibaoldal
- `src/views/layout.php` — alert component
- Összes view-ban try/catch blokkok

---

## Eset 1 — Érvénytelen / hibás API kulcs

**Trigger:** `SapiAuthException` (HTTP 401 az API-tól)

**Elvárás:** Érthető hibaüzenet, ne csak fehér oldal vagy nyers JSON

**Implementáció:**

```php
// SapiClient.php — request() metódusban:
if ($httpCode === 401) {
    throw new SapiAuthException("Az API hitelesítés sikertelen (401).");
}

// Login controller-ben:
} catch (SapiAuthException $e) {
    $error = "Érvénytelen API kulcs. Kérjük ellenőrizze a felhasználónevet és jelszót.";
    require 'views/login.php';
    exit;
}

// Listák és feliratkozók oldalon (session lejárt / visszavont kulcs):
} catch (SapiAuthException $e) {
    session_destroy();
    $_SESSION['flash_error'] = "A munkamenet lejárt. Kérjük, lépjen be újra.";
    header('Location: /');
    exit;
}
```

**UI:** Piros alert box az input felett, login oldalon.

---

## Eset 2 — Üres lista (0 feliratkozó)

**Trigger:** `getSubscribers()` → üres tömb

**Elvárás:** Ne törjön el, ne maradjon üres oldal magyarázat nélkül

**Implementáció:**

```php
// subscribers.php view-ban:
if (empty($subscribers)) {
    // Nem crash, nem fehér oldal — üzenet a táblázat helyén
}
```

```html
<!-- subscribers.php — üres állapot: -->
<?php if (empty($subscribers)): ?>
  <div class="bg-gray-50 border border-gray-200 rounded-lg p-12 text-center">
    <svg class="mx-auto h-12 w-12 text-gray-300 mb-4"><!-- inbox icon --></svg>
    <p class="text-gray-500 text-lg font-medium">Ennek a listának még nincs feliratkozója.</p>
    <p class="text-gray-400 text-sm mt-2">
      Amint feliratkozók csatlakoznak a listához, itt fognak megjelenni.
    </p>
  </div>
<?php else: ?>
  <!-- táblázat... -->
<?php endif; ?>
```

**Szűrő is megjelenik** üres állapotnál (konzisztens layout, mutatja hogy a szűrő aktív lehet).

---

## Eset 3 — SAPI API nem válaszol / timeout

**Trigger:** `SapiTimeoutException` (cURL timeout 10 másodperc után)

**Elvárás:** Graceful degradation — az alkalmazás ne fagyjon be

**Implementáció:**

```php
// SapiClient.php — request() metódusban:
$errno = curl_errno($ch);
if ($errno === CURLE_OPERATION_TIMEDOUT || $errno === CURLE_COULDNT_CONNECT) {
    curl_close($ch);
    throw new SapiTimeoutException("Az API nem válaszolt {self::TIMEOUT_SEC} másodpercen belül.");
}

// cURL timeout beállítások:
curl_setopt($ch, CURLOPT_TIMEOUT, self::TIMEOUT_SEC);          // teljes timeout
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);                    // kapcsolódás timeout
```

**View-kban:**
```php
} catch (SapiTimeoutException $e) {
    $errorTitle   = "API nem elérhető";
    $errorMessage = "A SalesAutopilot szerver jelenleg nem válaszol. Kérjük, próbáljon néhány perc múlva.";
    require 'views/error.php';
    exit;
}
```

**error.php UI:**
```html
<div class="max-w-md mx-auto mt-16 text-center">
  <div class="text-6xl mb-4">⚠️</div>
  <h1 class="text-2xl font-bold text-gray-800 mb-2"><?= htmlspecialchars($errorTitle) ?></h1>
  <p class="text-gray-500 mb-6"><?= htmlspecialchars($errorMessage) ?></p>
  <div class="flex gap-3 justify-center">
    <a href="javascript:location.reload()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
      Újrapróbálás
    </a>
    <a href="/" class="text-gray-500 hover:text-gray-700 px-4 py-2">
      Vissza a főoldalra
    </a>
  </div>
</div>
```

---

## Eset 4 — Rate limit (APIv2: párhuzamos kérés tiltott)

**Trigger:** HTTP 429 válasz az API-tól

**Elvárás:** Nem megnevezett pontosan — szándékosan nyitva hagyva

**Döntés:** 1 automatikus retry + hibaüzenet ha az is 429

**Implementáció:**

```php
// SapiClient.php — request() metódusban:
for ($attempt = 0; $attempt <= self::RETRY_ON_429; $attempt++) {
    [$body, $httpCode] = $this->executeCurl($url, $method, $body);

    if ($httpCode !== 429) break;

    error_log("[SAPI] Rate limit (429) on: {$endpoint}, attempt: " . ($attempt + 1));

    if ($attempt < self::RETRY_ON_429) {
        sleep(self::RETRY_DELAY); // 1 másodperc
        continue;
    }

    throw new SapiRateLimitException(
        "Az API kérési limit el lett érve. Kérjük, várjon néhány másodpercet."
    );
}
```

**Megelőzés — szekvenciális kérések:**
```php
// TILOS párhuzamos cURL:
// curl_multi_init() → NEM használjuk

// HELYES: minden kérés egymás után
$lists = $client->getLists();           // megvárjuk a választ
$fields = $client->getListFields($id);  // csak utána
```

**UI — ha mégis rate limit:**
```html
<div class="bg-yellow-50 border border-yellow-200 rounded p-4 flex items-start gap-3">
  <span class="text-yellow-500 text-xl">⏱</span>
  <div>
    <p class="font-medium text-yellow-800">Kérési limit elérve</p>
    <p class="text-yellow-600 text-sm mt-1">
      Az API kiszolgáló jelenleg túlterhelt. Az alkalmazás 1 másodperc után automatikusan újrapróbálta.
      Kérjük, várjon néhány másodpercet és próbáljon újra.
    </p>
  </div>
</div>
```

---

## Alert komponens (layout.php-ban reusable)

```php
// views/partials/alert.php
function renderAlert(string $type, string $message): string {
    $classes = match ($type) {
        'error'   => 'bg-red-50 border-red-200 text-red-800',
        'warning' => 'bg-yellow-50 border-yellow-200 text-yellow-800',
        'info'    => 'bg-blue-50 border-blue-200 text-blue-800',
        'success' => 'bg-green-50 border-green-200 text-green-800',
        default   => 'bg-gray-50 border-gray-200 text-gray-800',
    };
    return "<div class=\"border rounded p-4 mb-4 {$classes}\">"
         . htmlspecialchars($message)
         . "</div>";
}
```

---

## Acceptance criteria

- [ ] Eset 1: Hibás API kulcs → piros alert + login oldal (nem fehér oldal, nem JSON)
- [ ] Eset 2: 0 feliratkozó → üzenet, táblázat és szűrő UI megjelenik, nem crash
- [ ] Eset 3: Timeout → error.php + retry gomb, az app nem fagy be
- [ ] Eset 4: 429 → 1 retry, utána hibaüzenet (sárga alert)
- [ ] Párhuzamos cURL nincs az egész codebase-ban
- [ ] `error_log()` minden hibánál fut (monitorozhatóság)
- [ ] Soha nincs nyers JSON a UI-on (htmlspecialchars mindenhol)
- [ ] Soha nincs fehér oldal (minden kivétel catch-elve)
