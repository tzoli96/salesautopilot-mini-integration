# Iteration 3 — Auth flow + Session

## Cél

Megvalósítani a belépési folyamatot: .env prefill, form submit,
session kezelés, logout, és az összes oldal védelmét.

## Deliverables

- `src/views/login.php`
- Session guard logika az `index.php`-ban

## Flow

```
GET /
 ├─ session nincs → login.php megjelenítése (.env prefill)
 └─ session van   → redirect /lists (vagy listák megjelenítése)

POST /login
 ├─ SapiClient::getLists() teszthívás (validálja a credentials-t)
 │   ├─ sikeres → session set → redirect /
 │   └─ SapiAuthException → login.php + hibaüzenet
 │   └─ SapiTimeoutException → login.php + timeout üzenet
 └─

GET /logout
 └─ session_destroy() → redirect /
```

## Részletek

### Session guard — index.php-ban

```php
// Minden védett oldalhoz (lists, subscribers):
function requireAuth(): void {
    if (empty($_SESSION['sapi_username']) || empty($_SESSION['sapi_password'])) {
        header('Location: /');
        exit;
    }
}

function getSapiClient(): SapiClient {
    return new SapiClient($_SESSION['sapi_username'], $_SESSION['sapi_password']);
}
```

### .env prefill logika

```php
// login.php-ban:
$prefillUsername = $_ENV['SAPI_USERNAME'] ?? '';
$prefillPassword = $_ENV['SAPI_PASSWORD'] ?? '';
$hasPrefill = !empty($prefillUsername) || !empty($prefillPassword);
```

### src/views/login.php — UI

**Elemek:**
- Tailwind card, középre igazítva (flex + min-h-screen)
- "SalesAutopilot API" fejléc
- Ha `$hasPrefill`: sárga info badge: "Hitelesítési adatok betöltve a .env fájlból"
- Ha `$error`: piros alert a form felett
- Inputs: username (type=text), password (type=password)
- Submit gomb: "Bejelentkezés"

**Hiba üzenetek:**
| Forrás | Megjelenített szöveg |
|--------|---------------------|
| `SapiAuthException` | "Érvénytelen API kulcs. Kérjük, ellenőrizze a megadott felhasználónevet és jelszót." |
| `SapiTimeoutException` | "A SalesAutopilot API jelenleg nem elérhető. Kérjük, próbáljon néhány perccel később." |
| `SapiRateLimitException` | "Túl sok kérés. Kérjük, várjon egy percet és próbálja újra." |

### POST /login handler

```php
// Validáció (csak hogy nem üres)
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($username) || empty($password)) {
    $error = "Felhasználónév és jelszó megadása kötelező.";
    require 'views/login.php';
    exit;
}

// Credentials tesztelése egy API hívással
try {
    $client = new SapiClient($username, $password);
    $client->getLists(); // Dob SapiAuthException-t ha hibás

    $_SESSION['sapi_username'] = $username;
    $_SESSION['sapi_password']  = $password;
    header('Location: /');
    exit;
} catch (SapiAuthException $e) {
    $error = "Érvénytelen API kulcs.";
} catch (SapiTimeoutException $e) {
    $error = "API nem elérhető (timeout).";
} catch (SapiRateLimitException $e) {
    $error = "Rate limit: próbáljon 1 perc múlva.";
}

require 'views/login.php';
```

## Acceptance criteria

- [ ] `.env` prefill megjelenik a form inputokban
- [ ] Ha `.env` prefill van → sárga info üzenet látható
- [ ] Hibás credentials → piros alert, nem fehér oldal, nem redirect
- [ ] Helyes credentials → session set, redirect `/`
- [ ] `GET /logout` → session_destroy + redirect `/`
- [ ] Védett oldalak (`/`, `/subscribers`) → redirect login-ra session nélkül
- [ ] XSS protection: minden user input `htmlspecialchars()`-szal kiírva

## Megjegyzések

- A password input értékét NE tárold POST redirect esetén (PRG pattern)
- Session cookie: PHP default (httponly, session lifetime)
- Ha a teszthívás (`getLists()`) lassú → progress indicator nem szükséges a form-on
