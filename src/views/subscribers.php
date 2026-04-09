<?php
$title = 'Feliratkozók' . ($listName ? ' — ' . $listName : '');

// --- Segédfüggvények ---

if (!function_exists('subFormatDate')):
function subFormatDate(string $val): string
{
    if ($val === '') return '—';
    $date = date_create($val);
    return $date !== false ? date_format($date, 'Y-m-d') : $val;
}
endif;

if (!function_exists('statusBadge')):
function statusBadge(string $status): string
{
    $s = strtolower(trim($status));
    [$bg, $text, $label] = match (true) {
        in_array($s, ['active', 'subscribed', 'aktív', '1', 'yes'], true)
            => ['bg-green-100', 'text-green-700', $status],
        in_array($s, ['unsubscribed', 'inactive', 'leiratkozott', '0', 'no', 'bounced', 'spam'], true)
            => ['bg-red-100', 'text-red-700', $status],
        default
            => ['bg-gray-100', 'text-gray-600', $status ?: '—'],
    };
    return "<span class=\"inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {$bg} {$text}\">"
         . htmlspecialchars($label)
         . "</span>";
}
endif;

if (!function_exists('renderCell')):
function renderCell(string $field, mixed $value): string
{
    $val = (string) ($value ?? '');

    if ($val === '') {
        return '<span class="text-gray-300">—</span>';
    }

    // Email mező → mailto link
    if (in_array($field, ['email', 'e_mail', 'subscriber_email'], true)) {
        $safe = htmlspecialchars($val);
        return "<a href=\"mailto:{$safe}\" class=\"text-blue-600 hover:underline\">{$safe}</a>";
    }

    // Státusz mező → color badge
    if (in_array($field, ['status', 'subscriber_status', 'state'], true)) {
        return statusBadge($val);
    }

    // Dátum mező → formázás
    if (in_array($field, ['created', 'created_at', 'subscribe_date', 'date_created', 'last_activity'], true)) {
        return htmlspecialchars(subFormatDate($val));
    }

    return htmlspecialchars($val);
}
endif;

if (!function_exists('buildSortUrl')):
function buildSortUrl(string $field, string $currentField, string $currentDir, string $listId, string $listName, string $filterValue): string
{
    $newDir = ($field === $currentField && $currentDir === 'asc') ? 'desc' : 'asc';
    return '/subscribers?'
        . http_build_query(array_filter([
            'list_id'      => $listId,
            'list_name'    => $listName,
            'sort_field'   => $field,
            'sort_dir'     => $newDir,
            'filter_value' => $filterValue,
        ]));
}
endif;

// --- Adatok előkészítése ---

$subscribers       = $subscribers       ?? [];
$totalBeforeFilter = $totalBeforeFilter ?? null;
$listId            = $listId            ?? '';
$listName          = $listName          ?? '';
$sortField         = $sortField         ?? 'email';
$sortDir           = $sortDir           ?? 'asc';
$filterValue       = $filterValue       ?? '';
$error             = $error             ?? null;
$errorType         = $errorType         ?? 'error';

$count = count($subscribers);

// Dinamikus oszlopok prioritás szerint rendezve
$allFields = array_keys($subscribers[0] ?? []);
$priorityFields = ['email', 'e_mail', 'subscriber_email', 'status', 'subscriber_status',
                   'created', 'subscribe_date', 'created_at', 'first_name', 'last_name'];
$orderedFields = array_merge(
    array_values(array_intersect($priorityFields, $allFields)),
    array_values(array_diff($allFields, $priorityFields)),
);

// Fejléc megnevezések
$fieldLabels = [
    'email'             => 'Email',
    'e_mail'            => 'Email',
    'subscriber_email'  => 'Email',
    'status'            => 'Státusz',
    'subscriber_status' => 'Státusz',
    'state'             => 'Státusz',
    'created'           => 'Regisztrált',
    'created_at'        => 'Regisztrált',
    'subscribe_date'    => 'Regisztrált',
    'date_created'      => 'Regisztrált',
    'first_name'        => 'Keresztnév',
    'last_name'         => 'Vezetéknév',
    'last_activity'     => 'Utolsó aktivitás',
];

ob_start();
?>

<?php /* === Fejléc === */ ?>
<div class="mb-6">
    <a href="/"
       class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-blue-600 transition-colors mb-3">
        ← Vissza a listákhoz
    </a>

    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                <?= htmlspecialchars($listName ?: 'Lista #' . $listId) ?>
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                <?php if ($filterValue !== '' && $totalBeforeFilter !== null): ?>
                    <span class="inline-flex items-center bg-blue-50 text-blue-700 text-xs font-medium px-2.5 py-0.5 rounded-full">
                        <?= $count ?> találat a(z) „<?= htmlspecialchars($filterValue) ?>" szűrőre
                        (<?= $totalBeforeFilter ?> rekordból)
                    </span>
                <?php elseif ($count > 0): ?>
                    <span class="inline-flex items-center bg-blue-50 text-blue-700 text-xs font-medium px-2.5 py-0.5 rounded-full">
                        <?= $count ?> feliratkozó (első 20)
                    </span>
                <?php else: ?>
                    <span class="text-gray-400">Nincs megjeleníthető feliratkozó</span>
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<?php /* === Hiba alert === */ ?>
<?php if (!empty($error)): ?>
    <?= renderAlert($errorType ?? 'error', $error) ?>
<?php endif; ?>

<?php /* === Filter/Sort sáv === */ ?>
<form method="GET" action="/subscribers"
      class="bg-white border border-gray-200 rounded-xl px-4 py-3 mb-4 flex flex-wrap gap-3 items-center shadow-sm">

    <input type="hidden" name="list_id"   value="<?= htmlspecialchars($listId) ?>">
    <input type="hidden" name="list_name" value="<?= htmlspecialchars($listName) ?>">

    <?php /* Rendezési mező */ ?>
    <div class="flex items-center gap-2">
        <label class="text-xs font-medium text-gray-500 whitespace-nowrap">Rendezés:</label>
        <select name="sort_field"
                class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm
                       focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            <?php if (empty($allFields)): ?>
                <option value="email" <?= $sortField === 'email' ? 'selected' : '' ?>>email</option>
            <?php else: ?>
                <?php foreach ($allFields as $f): ?>
                    <option value="<?= htmlspecialchars($f) ?>"
                        <?= $f === $sortField ? 'selected' : '' ?>>
                        <?= htmlspecialchars($fieldLabels[$f] ?? $f) ?>
                    </option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
    </div>

    <?php /* Rendezési irány */ ?>
    <div class="flex items-center gap-2">
        <label class="text-xs font-medium text-gray-500">Irány:</label>
        <select name="sort_dir"
                class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm
                       focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            <option value="asc"  <?= $sortDir === 'asc'  ? 'selected' : '' ?>>▲ Növekvő</option>
            <option value="desc" <?= $sortDir === 'desc' ? 'selected' : '' ?>>▼ Csökkenő</option>
        </select>
    </div>

    <?php /* Email szűrő */ ?>
    <div class="flex items-center gap-2">
        <label class="text-xs font-medium text-gray-500 whitespace-nowrap">Szűrő:</label>
        <input type="text"
               name="filter_value"
               value="<?= htmlspecialchars($filterValue) ?>"
               placeholder="Email tartalmaz..."
               class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm w-48
                      focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>

    <button type="submit"
            class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-1.5
                   rounded-lg transition-colors">
        Alkalmaz
    </button>

    <?php if ($filterValue !== ''): ?>
        <a href="/subscribers?<?= http_build_query(array_filter([
                'list_id'    => $listId,
                'list_name'  => $listName,
                'sort_field' => $sortField,
                'sort_dir'   => $sortDir,
            ])) ?>"
           class="text-sm text-gray-400 hover:text-gray-600 transition-colors">
            × Szűrő törlése
        </a>
    <?php endif; ?>
</form>

<?php /* === Feliratkozók táblázata === */ ?>
<?php if ($count === 0 && empty($error)): ?>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="text-center py-16 px-4">
            <div class="text-5xl mb-4">👥</div>
            <p class="text-lg font-medium text-gray-700">
                <?= $filterValue !== ''
                    ? 'Nincs találat a megadott szűrőre.'
                    : 'Ennek a listának még nincs feliratkozója.' ?>
            </p>
            <p class="text-sm text-gray-400 mt-2">
                <?= $filterValue !== ''
                    ? 'Próbáljon másik szűrési feltételt.'
                    : 'Amint feliratkozók csatlakoznak, itt fognak megjelenni.' ?>
            </p>
        </div>
    </div>

<?php elseif ($count > 0): ?>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-8">
                        #
                    </th>
                    <?php foreach ($orderedFields as $field): ?>
                        <?php
                        $label   = $fieldLabels[$field] ?? $field;
                        $sortUrl = buildSortUrl($field, $sortField, $sortDir, $listId, $listName, $filterValue);
                        $isActive = $field === $sortField;
                        $icon    = $isActive ? ($sortDir === 'asc' ? '▲' : '▼') : '⇅';
                        $iconCls = $isActive ? 'text-blue-500' : 'text-gray-300';
                        ?>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <a href="<?= htmlspecialchars($sortUrl) ?>"
                               class="flex items-center gap-1 hover:text-blue-600 transition-colors <?= $isActive ? 'text-blue-600' : '' ?>">
                                <?= htmlspecialchars($label) ?>
                                <span class="<?= $iconCls ?>"><?= $icon ?></span>
                            </a>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($subscribers as $i => $sub): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3 text-gray-400 font-mono text-xs">
                            <?= $i + 1 ?>
                        </td>
                        <?php foreach ($orderedFields as $field): ?>
                            <td class="px-4 py-3 text-gray-700 max-w-xs truncate">
                                <?= renderCell($field, $sub[$field] ?? '') ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
