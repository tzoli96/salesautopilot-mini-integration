<?php
$title = $errorTitle ?? 'Hiba';
ob_start();
?>

<div class="min-h-[60vh] flex items-center justify-center">
    <div class="text-center max-w-md">
        <div class="text-6xl mb-6">⚠️</div>
        <h1 class="text-2xl font-bold text-gray-800 mb-3">
            <?= htmlspecialchars($errorTitle ?? 'Váratlan hiba') ?>
        </h1>
        <p class="text-gray-500 mb-8">
            <?= htmlspecialchars($errorMessage ?? 'Kérjük, próbáljon újra.') ?>
        </p>
        <div class="flex gap-3 justify-center">
            <a href="javascript:location.reload()"
               class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg text-sm
                      font-medium transition-colors">
                Újrapróbálás
            </a>
            <a href="/"
               class="text-gray-500 hover:text-gray-700 px-5 py-2.5 rounded-lg text-sm
                      font-medium transition-colors border border-gray-300 hover:border-gray-400">
                Főoldal
            </a>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
