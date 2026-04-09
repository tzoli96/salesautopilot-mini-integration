<?php
declare(strict_types=1);

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

define('SRC_DIR', realpath(__DIR__ . '/..'));

// .env betöltése lokális futtatáshoz (Dockerben az env_file kezeli)
$envFile = SRC_DIR . '/../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);
        // Ne írjuk felül a már beállított env var-t (pl. Docker env_file által)
        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

require_once SRC_DIR . '/SapiClient.php';

// --- Helpers ---

function isLoggedIn(): bool
{
    return !empty($_SESSION['sapi_username']) && !empty($_SESSION['sapi_password']);
}

function requireAuth(): void
{
    if (!isLoggedIn()) {
        header('Location: /');
        exit;
    }
}

function getSapiClient(): SapiClient
{
    return new SapiClient($_SESSION['sapi_username'], $_SESSION['sapi_password']);
}

/**
 * Session lejártakor: flash üzenet mentése, majd destroy + redirect login-ra.
 * session_destroy() után új session-t indítunk, hogy a flash megmaradjon.
 */
/**
 * Reusable alert HTML — type: 'error' | 'warning' | 'info' | 'success'
 */
function renderAlert(string $type, string $message): string
{
    if ($message === '') return '';
    [$bg, $border, $text, $icon] = match ($type) {
        'warning' => ['bg-yellow-50', 'border-yellow-200', 'text-yellow-800', '⏱'],
        'info'    => ['bg-blue-50',   'border-blue-200',   'text-blue-800',   'ℹ'],
        'success' => ['bg-green-50',  'border-green-200',  'text-green-800',  '✓'],
        default   => ['bg-red-50',    'border-red-200',    'text-red-800',    '✕'],
    };
    $safe = htmlspecialchars($message);
    return "<div class=\"{$bg} border {$border} {$text} rounded-lg px-4 py-3 text-sm mb-4 flex items-start gap-2\">"
         . "<span class=\"mt-0.5\">{$icon}</span><span>{$safe}</span></div>";
}

function expireSession(string $flashMessage = ''): never
{
    session_unset();
    session_destroy();
    session_start();
    if ($flashMessage !== '') {
        $_SESSION['flash_error'] = $flashMessage;
    }
    header('Location: /');
    exit;
}

function renderView(string $view, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require SRC_DIR . '/views/' . $view . '.php';
}

// --- Router ---

$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

match (true) {
    // GET / — login vagy lista oldal
    $path === '/' && $method === 'GET' => (function () {
        if (!isLoggedIn()) {
            renderView('login', [
                'prefillUsername' => getenv('SAPI_USERNAME') ?: '',
                'prefillPassword' => getenv('SAPI_PASSWORD') ?: '',
                'error'           => $_SESSION['flash_error'] ?? null,
            ]);
            unset($_SESSION['flash_error']);
        } else {
            $lists      = [];
            $listsError = null;

            $errorType = 'error';

            try {
                $lists = getSapiClient()->getLists();
            } catch (SapiAuthException) {
                expireSession('A munkamenet lejárt. Kérjük, lépjen be újra.');
            } catch (SapiTimeoutException) {
                $listsError = 'A SalesAutopilot API jelenleg nem elérhető. Kérjük, próbáljon néhány perc múlva.';
            } catch (SapiRateLimitException) {
                $listsError = 'Az API kérési limit elérve. Az alkalmazás automatikusan újrapróbálta. Kérjük, várjon egy percet.';
                $errorType  = 'warning';
            } catch (SapiException $e) {
                $listsError = 'Váratlan API hiba: ' . $e->getMessage();
            }

            renderView('lists', ['lists' => $lists, 'error' => $listsError, 'errorType' => $errorType]);
        }
    })(),

    // POST /login — bejelentkezés
    $path === '/login' && $method === 'POST' => (function () {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            renderView('login', [
                'prefillUsername' => $username,
                'prefillPassword' => '',
                'error'           => 'Felhasználónév és jelszó megadása kötelező.',
            ]);
            return;
        }

        try {
            $client = new SapiClient($username, $password);
            $client->getLists(); // Credentials validálása

            $_SESSION['sapi_username'] = $username;
            $_SESSION['sapi_password'] = $password;
            header('Location: /');
            exit;
        } catch (SapiAuthException) {
            renderView('login', [
                'prefillUsername' => $username,
                'prefillPassword' => '',
                'error'           => 'Érvénytelen API kulcs. Kérjük, ellenőrizze a megadott felhasználónevet és jelszót.',
            ]);
        } catch (SapiTimeoutException) {
            renderView('login', [
                'prefillUsername' => $username,
                'prefillPassword' => '',
                'error'           => 'A SalesAutopilot API jelenleg nem elérhető. Kérjük, próbáljon néhány perc múlva.',
            ]);
        } catch (SapiRateLimitException) {
            renderView('login', [
                'prefillUsername' => $username,
                'prefillPassword' => '',
                'error'           => 'Túl sok kérés. Kérjük, várjon egy percet és próbálja újra.',
            ]);
        }
    })(),

    // GET /logout — kijelentkezés
    $path === '/logout' => (function () {
        session_destroy();
        header('Location: /');
        exit;
    })(),

    // GET /subscribers — feliratkozók
    $path === '/subscribers' && $method === 'GET' => (function () {
        requireAuth();

        $listId    = trim($_GET['list_id']    ?? '');
        $listName  = trim($_GET['list_name']  ?? '');
        $sortField = trim($_GET['sort_field'] ?? 'email');
        $sortDir   = in_array($_GET['sort_dir'] ?? 'asc', ['asc', 'desc'])
            ? $_GET['sort_dir']
            : 'asc';
        $filterValue = trim($_GET['filter_value'] ?? '');

        if ($listId === '') {
            header('Location: /');
            exit;
        }

        try {
            $client      = getSapiClient();
            $subscribers = $client->getSubscribers($listId, $sortField, $sortDir);
            $totalBeforeFilter = count($subscribers);

            // PHP szintű szűrés — email mező (több lehetséges mezőnevet kezelünk)
            if ($filterValue !== '') {
                $subscribers = array_values(array_filter(
                    $subscribers,
                    fn(array $sub) => str_contains(
                        strtolower($sub['email'] ?? $sub['e_mail'] ?? $sub['subscriber_email'] ?? ''),
                        strtolower($filterValue)
                    )
                ));
            }

            renderView('subscribers', [
                'subscribers'      => $subscribers,
                'totalBeforeFilter'=> $totalBeforeFilter,
                'listId'           => $listId,
                'listName'         => $listName,
                'sortField'        => $sortField,
                'sortDir'          => $sortDir,
                'filterValue'      => $filterValue,
            ]);
        } catch (SapiAuthException) {
            expireSession('A munkamenet lejárt. Kérjük, lépjen be újra.');
        } catch (SapiTimeoutException $e) {
            renderView('error', [
                'errorTitle'   => 'API nem elérhető',
                'errorMessage' => 'A SalesAutopilot szerver jelenleg nem válaszol. Kérjük, próbáljon néhány perc múlva.',
            ]);
        } catch (SapiRateLimitException $e) {
            renderView('subscribers', [
                'subscribers'       => [],
                'totalBeforeFilter' => 0,
                'listId'            => $listId,
                'listName'          => $listName,
                'sortField'         => $sortField,
                'sortDir'           => $sortDir,
                'filterValue'       => $filterValue,
                'error'             => 'Az API kérési limit elérve. Az alkalmazás automatikusan újrapróbálta. Kérjük, várjon egy percet.',
                'errorType'         => 'warning',
            ]);
        } catch (SapiException $e) {
            renderView('error', [
                'errorTitle'   => 'API hiba',
                'errorMessage' => $e->getMessage(),
            ]);
        }
    })(),

    // 404
    default => (function () {
        http_response_code(404);
        renderView('error', [
            'errorTitle'   => 'Az oldal nem található',
            'errorMessage' => 'A keresett oldal nem létezik.',
        ]);
    })(),
};
