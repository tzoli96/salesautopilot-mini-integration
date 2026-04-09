# Iteration 1 — Docker + Projekt skeleton

## Cél

Felállítani a futtatható Docker környezetet és a projekt alapstruktúráját úgy,
hogy `docker compose up` után `http://localhost:8080` elérhető legyen.

## Deliverables

- `docker-compose.yml`
- `.env.example`
- `.gitignore`
- `src/public/index.php` (placeholder "Hello" oldal)
- `src/views/layout.php` (Tailwind CDN shell)

## Részletek

### docker-compose.yml

```yaml
services:
  app:
    image: php:8.3-apache
    ports:
      - "8080:80"
    volumes:
      - ./src/public:/var/www/html
      - ./src:/var/www/src
    env_file:
      - .env
    environment:
      - APACHE_DOCUMENT_ROOT=/var/www/html
```

**Miért php:8.3-apache?**
- Nincs szükség külön Nginx/PHP-FPM setup-ra
- cURL extension: php:8.3-apache image-ben benne van
- Egyszerű volume mount: `src/public` → document root

### .env.example

```env
# SalesAutopilot API hitelesítési adatok
SAPI_USERNAME=
SAPI_PASSWORD=
```

### .gitignore

```
.env
vendor/
*.log
.idea/
.DS_Store
```

### src/public/index.php — Front controller

```php
<?php
// Front controller — minden kérés ide érkezik
session_start();
require_once __DIR__ . '/../SapiClient.php';

// .env betöltése (nincs dotenv library — kézzel)
$envFile = __DIR__ . '/../../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}

// Router
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

match (true) {
    $path === '/' && $method === 'GET'            => require __DIR__ . '/../views/lists.php',   // vagy login
    $path === '/login' && $method === 'POST'      => require __DIR__ . '/../controllers/auth.php',
    $path === '/logout'                           => require __DIR__ . '/../controllers/logout.php',
    $path === '/subscribers' && $method === 'GET' => require __DIR__ . '/../views/subscribers.php',
    default => http_response_code(404) && require __DIR__ . '/../views/error.php',
};
```

### src/views/layout.php — HTML shell

```php
<?php
// Használat: ob_start() → include layout → ob_get_clean() átadva $content-ként
// Vagy: include layout.php, ahol $title és $content definiált
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'SalesAutopilot') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
  <nav class="bg-white shadow-sm border-b border-gray-200">
    <div class="max-w-6xl mx-auto px-4 py-3 flex justify-between items-center">
      <a href="/" class="text-blue-600 font-semibold text-lg">SAPI Integráció</a>
      <?php if (isset($_SESSION['sapi_username'])): ?>
        <div class="flex items-center gap-4">
          <span class="text-gray-500 text-sm"><?= htmlspecialchars($_SESSION['sapi_username']) ?></span>
          <a href="/logout" class="text-sm text-red-500 hover:text-red-700">Kijelentkezés</a>
        </div>
      <?php endif; ?>
    </div>
  </nav>
  <main class="max-w-6xl mx-auto px-4 py-8">
    <?= $content ?? '' ?>
  </main>
</body>
</html>
```

## Acceptance criteria

- [ ] `docker compose up` fut hibák nélkül
- [ ] `http://localhost:8080` elérhető (nem 404, nem connection refused)
- [ ] `.env` nem szerepel a repóban (`.gitignore` védi)
- [ ] `.env.example` a repóban van, üres értékekkel
- [ ] Tailwind CDN betölt (böngészőben látható hogy stílusok aktívak)

## Megjegyzések

- Ha az `apache mod_rewrite` kell az URL routing-hoz → `.htaccess` fájl szükséges:
  ```apache
  RewriteEngine On
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteRule ^(.*)$ index.php [QSA,L]
  ```
- Ezt engedélyezni kell a Docker image-ben:
  ```yaml
  command: bash -c "a2enmod rewrite && apache2-foreground"
  ```
