<?php
$title = 'Listák';

// --- Segédfüggvények ---

if (!function_exists('formatDate')):
function formatDate(string $dateStr): string
{
    if ($dateStr === '') {
        return '—';
    }
    $date = date_create($dateStr);
    return $date !== false ? date_format($date, 'Y-m-d') : '—';
}

endif;

if (!function_exists('formatCount')):
function formatCount(mixed $count): string
{
    $n = (int) $count;
    return $n > 0 ? number_format($n, 0, ',', ' ') : '0';
}

endif;

/**
 * Az API különböző mezőneveket adhat vissza — normalizáljuk egységes struktúrára.
 */
if (!function_exists('normalizeList')):
function normalizeList(array $raw): array
{
    return [
        'id'      => $raw['nl_id']      ?? $raw['id']               ?? '',
        'name'    => $raw['nl_name']    ?? $raw['name']              ?? '(névtelen)',
        'count'   => $raw['count']      ?? $raw['size']              ?? $raw['subscriber_count'] ?? 0,
        'created' => $raw['created']    ?? $raw['created_at']        ?? $raw['date_created']     ?? '',
    ];
}

endif;

$normalizedLists = array_map('normalizeList', $lists ?? []);
$listCount       = count($normalizedLists);

ob_start();
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Listák</h1>
        <p class="text-sm text-gray-500 mt-1">
            <?php if ($listCount > 0): ?>
                <span class="inline-flex items-center bg-blue-50 text-blue-700 text-xs font-medium px-2.5 py-0.5 rounded-full">
                    <?= $listCount ?> lista található
                </span>
            <?php else: ?>
                <span class="text-gray-400">Nincs megjeleníthető lista</span>
            <?php endif; ?>
        </p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <?= renderAlert($errorType ?? 'error', $error) ?>
<?php endif; ?>

<?php if ($listCount === 0): ?>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="text-center py-16 px-4">
            <div class="text-5xl mb-4">📋</div>
            <p class="text-lg font-medium text-gray-700">
                <?= empty($error) ? 'Nem találtunk listákat ebben a fiókban.' : 'Nem sikerült betölteni a listákat.' ?>
            </p>
            <p class="text-sm text-gray-400 mt-2">
                <?= empty($error)
                    ? 'Hozz létre egy listát a SalesAutopilot felületen, majd frissítsd ezt az oldalt.'
                    : 'Ellenőrizd a kapcsolatot, majd próbálj újra.' ?>
            </p>
            <?php if (!empty($error)): ?>
                <a href="/"
                   class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium
                          px-4 py-2 rounded-lg transition-colors">
                    Újrapróbálás
                </a>
            <?php endif; ?>
        </div>
    </div>

<?php else: ?>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm" id="lists-table">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-10">
                        #
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider cursor-pointer hover:text-gray-700 select-none"
                        onclick="sortTable(1)">
                        Neve <span class="sort-icon text-gray-300">⇅</span>
                    </th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider cursor-pointer hover:text-gray-700 select-none"
                        onclick="sortTable(2)">
                        <span class="sort-icon text-gray-300">⇅</span> Feliratkozók
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider cursor-pointer hover:text-gray-700 select-none"
                        onclick="sortTable(3)">
                        Létrehozva <span class="sort-icon text-gray-300">⇅</span>
                    </th>
                    <th class="px-4 py-3 w-24"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($normalizedLists as $i => $list): ?>
                    <?php
                    $href = '/subscribers?list_id=' . urlencode($list['id'])
                          . '&list_name=' . urlencode($list['name']);
                    ?>
                    <tr class="hover:bg-blue-50 cursor-pointer transition-colors"
                        onclick="window.location='<?= htmlspecialchars($href) ?>'">
                        <td class="px-4 py-3 text-gray-400 font-mono text-xs">
                            <?= $i + 1 ?>
                        </td>
                        <td class="px-4 py-3 font-medium text-gray-900">
                            <?= htmlspecialchars($list['name']) ?>
                        </td>
                        <td class="px-4 py-3 text-right text-gray-700 tabular-nums">
                            <?= formatCount($list['count']) ?>
                        </td>
                        <td class="px-4 py-3 text-gray-500">
                            <?= htmlspecialchars(formatDate($list['created'])) ?>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?= htmlspecialchars($href) ?>"
                               class="text-blue-600 hover:text-blue-800 font-medium text-xs"
                               onclick="event.stopPropagation()">
                                Megnyit →
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<script>
// Egyszerű client-side táblázat rendezés
(function () {
    let sortCol = -1, sortAsc = true;

    window.sortTable = function (col) {
        const table = document.getElementById('lists-table');
        const tbody = table.querySelector('tbody');
        const rows  = Array.from(tbody.querySelectorAll('tr'));

        if (sortCol === col) {
            sortAsc = !sortAsc;
        } else {
            sortCol = col;
            sortAsc = true;
        }

        rows.sort(function (a, b) {
            const aText = a.cells[col].textContent.trim().replace(/\s/g, '');
            const bText = b.cells[col].textContent.trim().replace(/\s/g, '');

            // Szám alapú rendezés a Feliratkozók oszlophoz
            if (col === 2) {
                return sortAsc
                    ? (parseInt(aText) || 0) - (parseInt(bText) || 0)
                    : (parseInt(bText) || 0) - (parseInt(aText) || 0);
            }

            return sortAsc
                ? aText.localeCompare(bText, 'hu')
                : bText.localeCompare(aText, 'hu');
        });

        // Ikonok frissítése
        table.querySelectorAll('.sort-icon').forEach(function (el) {
            el.textContent = '⇅';
            el.classList.add('text-gray-300');
            el.classList.remove('text-blue-500');
        });
        const activeIcon = table.querySelectorAll('th')[col].querySelector('.sort-icon');
        if (activeIcon) {
            activeIcon.textContent = sortAsc ? '▲' : '▼';
            activeIcon.classList.remove('text-gray-300');
            activeIcon.classList.add('text-blue-500');
        }

        rows.forEach(function (row) { tbody.appendChild(row); });
    };
}());
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
