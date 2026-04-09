# Iteration 4 — Listák oldal

## Cél

Megvalósítani a listák áttekintő oldalát: API hívás, táblázat megjelenítés,
üres állapot kezelés, és navigáció a feliratkozók oldalra.

## Deliverables

- `src/views/lists.php`

## Részletek

### Route

```
GET /
 └─ requireAuth()
 └─ $client->getLists()
 └─ lists.php renderelése
```

### API hívás

```php
requireAuth();
$client = getSapiClient();

try {
    $lists = $client->getLists();
} catch (SapiAuthException $e) {
    // Lejárt vagy visszavont session credentials
    session_destroy();
    header('Location: /');
    exit;
} catch (SapiTimeoutException $e) {
    $error = "Az API jelenleg nem elérhető.";
    $lists = [];
} catch (SapiRateLimitException $e) {
    $error = "Rate limit elérve. Próbáljon 1 perc múlva.";
    $lists = [];
}
```

### src/views/lists.php — UI

**Oldal teteje:**
```
[Navigáció: SAPI Integráció | username | Kijelentkezés]

[H1: Listák]
[Badge: "X lista található"]

[Ha $error]: piros alert box
```

**Táblázat (ha van lista):**

| # | Neve | Feliratkozók | Létrehozva | |
|---|------|-------------|------------|---|
| 1 | Hírlevél 2024 | 1 234 | 2024-01-15 | [Megnyit →] |

- Sorok: hover highlight (`hover:bg-blue-50 cursor-pointer`)
- Teljes sor kattintható → `/subscribers?list_id={nl_id}`
- "Megnyit" gomb: `<a>` tag, jobb szélen, kék
- Dátum formátum: `Y-m-d` (ha az API datetime-ot ad: csak a dátum rész)
- Szám formátum: `number_format($count, 0, ',', ' ')` → "1 234"

**Üres állapot (0 lista):**
```html
<div class="text-center py-16 text-gray-400">
  <p class="text-lg">Nem találtunk listákat ebben a fiókban.</p>
  <p class="text-sm mt-2">Hozz létre egy listát a SalesAutopilot felületen.</p>
</div>
```

**Lista adatok struktúra (amit az API-tól várunk):**
```php
[
  ['nl_id' => '123', 'nl_name' => 'Hírlevél 2024', 'count' => 1500, 'created' => '2024-01-15 10:30:00'],
  // ...
]
```

**Ha az API más mezőneveket ad** (pl. `id` vs `nl_id`, `name` vs `nl_name`):
→ Adaptálni kell az első valódi API hívás válasza alapján.
→ Ezt rögzíteni kell az `AI_LOG.md`-ben mint döntési pont.

### Dátum kezelés

```php
// Az API különböző dátum formátumot adhat vissza
function formatDate(string $dateStr): string {
    $date = date_create($dateStr);
    return $date ? date_format($date, 'Y-m-d') : $dateStr;
}
```

## Acceptance criteria

- [ ] `GET /` → listák táblázata jelenik meg
- [ ] Minden lista látható: **Név**, **Méret**, **Dátum**
- [ ] Kattintásra a sor → `/subscribers?list_id=...`
- [ ] Üres állapot (0 lista) → üzenet, nem üres táblázat
- [ ] API hiba → piros alert box, nem fehér oldal/crash
- [ ] Számok formázva (ezres szeparátor)
- [ ] Dátumok `Y-m-d` formátumban
- [ ] Session nélkül → redirect `/login` irányba (a `/`)

## Megjegyzések

- Ha a `getlists` endpoint paginál → az összes lista lekéréséhez loop kell (ritka)
- Ha az API nem ad `created` dátumot → az oszlop elrejtése vagy "N/A"
- Listák rendezése client-side JS-sel (apró JS, nem framework) opcionális de szép
