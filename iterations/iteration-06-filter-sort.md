# Iteration 6 — Szűrés és rendezés (server-side)

## Cél

Megvalósítani a 4. funkcionális követelményt: a feliratkozók szűrhetők és rendezhetők.
Ez az **intentionally open** requirement — itt van a legnagyobb döntési szabadság.

## Döntés és indoklás

**Választott megközelítés: Server-side GET paraméter, API szintű rendezés + PHP szintű szűrés**

| Funkció | Megvalósítás | Indok |
|---------|-------------|-------|
| Rendezés | Server-side: API `filteredlist/order` endpoint | Mutatja az API-val való interakciót |
| Szűrés | PHP-ban a visszakapott 20 találaton | API nem feltétlenül támogat text search-t |

**Miért nem client-side JS?**
- Csak 20 rekord van → client-side is elegendő lenne, de server-side mutatja a mélyebb API integrációt
- Feladat értékelési szempontja: döntés és indoklás fontosabb, mint maga a döntés

**Miért nem full server-side szűrés az API-n?**
- A régi SAPI API `filteredlist` endpointja komplex POST body szintaxist igényelhet
- Dokumentáció hiányos → a 20 rekordon belüli PHP szűrés biztonságos fallback

---

## Deliverables

- `src/views/subscribers.php` kiegészítése (filter UI + PHP logika)
- `src/SapiClient.php` kiegészítése ha szükséges

---

## Részletek

### GET paraméterek

```
/subscribers?list_id=123&sort_field=email&sort_dir=asc&filter_value=gmail
```

| Paraméter | Alapértelmezett | Értékek |
|-----------|----------------|---------|
| `list_id` | — (kötelező) | nl_id string |
| `sort_field` | `email` | bármely mező neve |
| `sort_dir` | `asc` | `asc` \| `desc` |
| `filter_value` | `` (üres) | szabad szöveg |

### Rendezés — API szintű

```php
// SapiClient::getSubscribers() már tartalmazza:
// GET /filteredlist/{listId}/order/{sortField}/{sortDir}/20
$subscribers = $client->getSubscribers($listId, $sortField, $sortDir, 20);
```

**Rendező UI elemek:**

```html
<!-- Fejléc oszlopok — kattintható linkek -->
<th>
  <a href="/subscribers?list_id=<?=$listId?>&sort_field=email&sort_dir=<?=$nextDir?>">
    Email <?= $sortField === 'email' ? ($sortDir === 'asc' ? '▲' : '▼') : '⇅' ?>
  </a>
</th>
```

**Aktív rendezés vizuális jelzése:**
- Aktív oszlop fejléc: bold + kék szín
- Ikon: ▲ (asc) / ▼ (desc) / ⇅ (inaktív)

### Szűrés — PHP szintű (email contains)

```php
// A 20 rekord visszajön az API-ból, majd PHP szűr:
$filterValue = trim($_GET['filter_value'] ?? '');

if (!empty($filterValue)) {
    $subscribers = array_filter($subscribers, function (array $sub) use ($filterValue): bool {
        $email = strtolower($sub['email'] ?? $sub['e_mail'] ?? '');
        return str_contains($email, strtolower($filterValue));
    });
}
```

**Szűrő UI:**

```html
<form method="GET" action="/subscribers" class="flex gap-3 items-center mb-4">
  <input type="hidden" name="list_id"    value="<?= htmlspecialchars($listId) ?>">
  <input type="hidden" name="sort_field" value="<?= htmlspecialchars($sortField) ?>">
  <input type="hidden" name="sort_dir"   value="<?= htmlspecialchars($sortDir) ?>">

  <input
    type="text"
    name="filter_value"
    value="<?= htmlspecialchars($filterValue) ?>"
    placeholder="Szűrés email alapján..."
    class="border rounded px-3 py-2 text-sm w-64 focus:outline-none focus:ring-2 focus:ring-blue-500"
  >
  <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700">
    Szűrés
  </button>
  <?php if (!empty($filterValue)): ?>
    <a href="/subscribers?list_id=<?= htmlspecialchars($listId) ?>&sort_field=<?= htmlspecialchars($sortField) ?>&sort_dir=<?= htmlspecialchars($sortDir) ?>"
       class="text-sm text-gray-500 hover:text-gray-700">
      × Szűrő törlése
    </a>
  <?php endif; ?>
</form>
```

### Szűrő eredmény jelzése

```php
// Ha szűrő aktív:
if (!empty($filterValue)) {
    $resultCount = count($subscribers);
    // Info badge: "3 találat a(z) 'gmail' szűrőre (20 rekordból)"
}
```

### Rendező dropdown (opcionális, szebb UX)

Ha az API visszaadja a mezőlistát (`getListFields()`), egy select-tel is megoldható:

```html
<select name="sort_field" onchange="this.form.submit()">
  <?php foreach ($availableFields as $field): ?>
    <option value="<?= htmlspecialchars($field) ?>"
            <?= $field === $sortField ? 'selected' : '' ?>>
      <?= htmlspecialchars($field) ?>
    </option>
  <?php endforeach; ?>
</select>
```

---

## State preservation

Az URL paramétereket meg kell őrizni az oldalak között:

```php
// Rendező linkekben megőrzött filter:
$baseUrl = "/subscribers?list_id={$listId}&filter_value=" . urlencode($filterValue);
$sortUrl = "{$baseUrl}&sort_field={$field}&sort_dir={$newDir}";
```

---

## Acceptance criteria

- [ ] Rendezés emailre ▲/▼ működik (API szintű)
- [ ] Rendezés más mezőkre is (pl. created, first_name) működik
- [ ] Szűrő input: beírás + submit → szűrt lista jelenik meg
- [ ] Szűrő törlése gomb megjelenik aktív szűrő esetén → törlés visszaállít
- [ ] Aktív rendező oszlop vizuálisan kiemelve
- [ ] Szűrő + rendezés egyszerre megőrzi mindkét állapotot
- [ ] `filter_value` XSS-védett (htmlspecialchars)
- [ ] `sort_dir` whitelist: csak 'asc' és 'desc' fogadható

## REFLECTION.md-be kerülő indoklás

> A 4. pontot (szűrés/rendezés) úgy értelmeztem, hogy a legfontosabb a
> döntés átgondoltsága és az indoklás. Server-side rendezést választottam
> az API `filteredlist/order` endpointjával, mert ez mutatja az API-val való
> valódi interakciót. Szűrést PHP-ban valósítottam meg az első 20 rekordon,
> mert az API text search szintaxisa nem volt egyértelműen dokumentált,
> és 20 rekordnál a PHP szűrés teljesen elfogadható — ezt a trade-off-ot
> tudatosan vállaltam és dokumentáltam.
