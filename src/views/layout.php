<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'SalesAutopilot') ?> — SAPI Integráció</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">

<nav class="bg-white shadow-sm border-b border-gray-200">
    <div class="max-w-6xl mx-auto px-4 py-3 flex justify-between items-center">
        <a href="/" class="text-blue-600 font-semibold text-lg tracking-tight">
            SAPI Integráció
        </a>
        <?php if (isset($_SESSION['sapi_username'])): ?>
            <div class="flex items-center gap-4">
                <span class="text-gray-400 text-sm">
                    <?= htmlspecialchars($_SESSION['sapi_username']) ?>
                </span>
                <a href="/logout"
                   class="text-sm text-red-500 hover:text-red-700 transition-colors">
                    Kijelentkezés
                </a>
            </div>
        <?php endif; ?>
    </div>
</nav>

<main class="max-w-6xl mx-auto px-4 py-8">
    <?= $content ?? '' ?>
</main>

</body>
</html>
