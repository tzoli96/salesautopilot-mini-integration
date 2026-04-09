# Iteration 5 — Feliratkozók oldal (első 20)

## Cél

Megvalósítani az adott lista feliratkozóinak megjelenítését.
Az első 20 feliratkozót mutatja, az API által visszaadott mezőkkel.

## Deliverables

- `src/views/subscribers.php`

## Route

```
GET /subscribers?list_id={nl_id}[&sort_field=email&sort_dir=asc]
 └─ requireAuth()
 └─ list_id validálása
 └─ $client->getSubscribers($listId, $sortField, $sortDir)
 └─ subscribers.php renderelése
```

## Részletek

### Bemeneti paraméterek

```php
requireAuth();

$listId    = $_GET['list_id'] ?? '';
$sortField = $_GET['sort_field'] ?? 'email';
$sortDir   = $_GET['sort_dir'] ?? 'asc';

// Validáció
if (empty($listId)) {
    header('Location: /');
    exit;
}

// Whitelist sort direction (injection védelem)
$sortDir = in_array($sortDir, ['asc', 'desc']) ? $sortDir : 'asc';
```

### API hívás

```php
$client = getSapiClient();

try {
    $subscribers = $client->getSubscribers($listId, $sortField, $sortDir, 20);
    $fields      = array_keys($subscribers[0] ?? []); // dinamikus oszlopok
} catch (SapiAuthException $e) {
    session_destroy();
    header('Location: /');
    exit;
} catch (SapiTimeoutException | SapiRateLimitException | SapiException $e) {
    $error = $e->getMessage();
    $subscribers = [];
    $fields = [];
}
```

### src/views/subscribers.php — UI

**Oldal fejléce:**
```
[← Vissza a listákhoz]   [H1: Lista neve]   [Badge: "1-20 / X feliratkozó"]
```

**Filter/sort sáv (a táblázat felett):**
```
[Rendezés: mezők dropdown ▼] [Irány: ▲ Növekvő / ▼ Csökkenő] [Frissítés gomb]
```
→ A form GET metodusú, a page újratölt a paraméterekkel.

**Táblázat — dinamikus oszlopok:**

Az első 20 feliratkozó mezői dinamikusan jelennek meg.
Prioritás: az alábbi mezők **mindig** az első oszlopokban legyenek (ha léteznek):

| Prioritás | Mező | Megjelenített fejléc |
|-----------|------|---------------------|
| 1 | `email` | Email |
| 2 | `status` | Státusz |
| 3 | `created` / `subscribe_date` | Regisztrált |
| 4+ | egyéb mezők | mező neve |

```php
// Oszlop sorrend rendezés:
$priorityFields = ['email', 'status', 'created', 'subscribe_date', 'first_name', 'last_name'];
$orderedFields  = array_merge(
    array_intersect($priorityFields, $fields),
    array_diff($fields, $priorityFields)
);
```

**Táblázat cellák:**
- Email cella: `<a href="mailto:{email}">{email}</a>` kék linkként
- Státusz: color badge (aktív=zöld, leiratkozott=piros, egyéb=szürke)
- Dátum: `Y-m-d` formátum (ha datetime)
- Üres érték: `—` jel (hosszú kötőjel)

**Üres állapot (0 feliratkozó):**
```html
<div class="text-center py-16 text-gray-400">
  <p class="text-lg">Ennek a listának még nincs feliratkozója.</p>
</div>
```

**Feliratkozó számláló:**
```php
// Ha az API visszaadja a total count-ot:
$total = $client->getListTotalCount($listId);
echo "1–" . count($subscribers) . " / {$total} feliratkozó";
// Ha nem:
echo count($subscribers) . " feliratkozó (első 20)";
```

### Rendező fejléc linkek

```php
// Táblázat fejléc kattintható rendezéshez:
function sortLink(string $field, string $currentField, string $currentDir, string $listId): string {
    $newDir = ($field === $currentField && $currentDir === 'asc') ? 'desc' : 'asc';
    $icon   = $field === $currentField ? ($currentDir === 'asc' ? '▲' : '▼') : '⇅';
    $url    = "/subscribers?list_id={$listId}&sort_field={$field}&sort_dir={$newDir}";
    return "<a href=\"{$url}\" class=\"hover:text-blue-600\">{$field} {$icon}</a>";
}
```

## Acceptance criteria

- [ ] `GET /subscribers?list_id=123` → 20 feliratkozó megjelenik
- [ ] Dinamikus oszlopok: az API mezőkből épülnek fel
- [ ] Email, státusz, dátum mindig az első oszlopokban
- [ ] Üres lista (0 feliratkozó) → üzenet, nem crash
- [ ] Vissza gomb → `/` (listák oldal)
- [ ] `list_id` hiányában → redirect `/`
- [ ] Sort direction whitelist (csak "asc"/"desc" fogadható el)
- [ ] XSS: minden adat `htmlspecialchars()`-szal kiírva

## Megjegyzések

- Az `email` mező neve az API-ban más is lehet (pl. `e_mail`, `subscriber_email`)
  → Első API hívás után adaptálni, rögzíteni AI_LOG-ban
- Ha az API 20-nál kevesebbet ad vissza → ez normális (lista mérete < 20)
- Ha az API paginációt használ → az első oldal az első 20
