<?php
$title     = 'Bejelentkezés';
$hasPrefill = ($prefillUsername ?? '') !== '' || ($prefillPassword ?? '') !== '';

ob_start();
?>

<div class="min-h-[70vh] flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 w-full max-w-md">

        <h1 class="text-2xl font-bold text-gray-900 mb-1">Bejelentkezés</h1>
        <p class="text-gray-500 text-sm mb-6">
            Add meg a SalesAutopilot API hitelesítési adataidat.
        </p>

        <?php if ($hasPrefill): ?>
            <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg px-4 py-3 text-sm mb-4 flex items-start gap-2">
                <span class="mt-0.5">⚡</span>
                <span>Hitelesítési adatok betöltve a <code class="bg-yellow-100 px-1 rounded">.env</code> fájlból.</span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm mb-4">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/login" class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-1">
                    API felhasználónév
                </label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= htmlspecialchars($prefillUsername ?? '') ?>"
                    autocomplete="username"
                    required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    placeholder="pl. info@cegem.hu"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                    API jelszó
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    value="<?= htmlspecialchars($prefillPassword ?? '') ?>"
                    autocomplete="current-password"
                    required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    placeholder="••••••••"
                >
            </div>

            <button
                type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 rounded-lg
                       text-sm transition-colors mt-2"
            >
                Bejelentkezés
            </button>
        </form>

    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
