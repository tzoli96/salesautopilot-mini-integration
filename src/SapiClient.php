<?php
declare(strict_types=1);

// --- Kivétel hierarchia ---

class SapiException extends RuntimeException {}
class SapiAuthException extends SapiException {}
class SapiTimeoutException extends SapiException {}
class SapiRateLimitException extends SapiException {}

// --- SalesAutopilot API kliens ---

class SapiClient
{
    private const BASE_URL        = 'http://restapi.emesz.com/';
    private const TIMEOUT_SEC     = 10;
    private const CONNECT_TIMEOUT = 5;
    private const RETRY_ON_429    = 1;
    private const RETRY_DELAY_SEC = 1;

    public function __construct(
        private readonly string $username,
        private readonly string $password,
    ) {}

    // -------------------------------------------------------------------------
    // Publikus API metódusok
    // -------------------------------------------------------------------------

    /**
     * Az összes lista lekérése a fiókból.
     *
     * @return array<int, array{nl_id: string, nl_name: string, count: int, created: string}>
     * @throws SapiException
     */
    public function getLists(): array
    {
        $data = $this->request('getlists');

        // Az API néha {'data': [...]} wrapperben adja vissza
        if (isset($data['data']) && is_array($data['data'])) {
            $data = $data['data'];
        }

        return array_values(array_filter($data, 'is_array'));
    }

    /**
     * Egy lista feliratkozóinak lekérése — rendezve, limitálva.
     *
     * @return array<int, array<string, mixed>>
     * @throws SapiException
     */
    public function getSubscribers(
        string $listId,
        string $sortField = 'email',
        string $sortDir   = 'asc',
        int    $limit     = 20,
    ): array {
        $sortField = $this->sanitizePathSegment($sortField);
        $sortDir   = in_array($sortDir, ['asc', 'desc'], true) ? $sortDir : 'asc';
        $limit     = max(1, min($limit, 100));

        $endpoint = "filteredlist/{$listId}/order/{$sortField}/{$sortDir}/{$limit}";
        $data     = $this->request($endpoint);

        if (isset($data['data']) && is_array($data['data'])) {
            $data = $data['data'];
        }

        return array_values(array_filter($data, 'is_array'));
    }

    /**
     * Egy lista elérhető mezőinek lekérése (szűrő/rendező UI-hoz).
     *
     * @return string[]
     * @throws SapiException
     */
    public function getListFields(string $listId): array
    {
        $data = $this->request("listfields/{$listId}");

        if (isset($data['data']) && is_array($data['data'])) {
            $data = $data['data'];
        }

        // A válasz lehet ['email', 'first_name', ...] vagy [['name'=>'email'], ...]
        return array_values(array_filter(
            array_map(
                fn($field) => is_string($field) ? $field : ($field['name'] ?? null),
                $data,
            ),
            fn($f) => $f !== null,
        ));
    }

    // -------------------------------------------------------------------------
    // Privát cURL wrapper
    // -------------------------------------------------------------------------

    /**
     * HTTP kérés küldése — szekvenciális (párhuzamos cURL tiltott!).
     *
     * @return array<mixed>
     * @throws SapiAuthException
     * @throws SapiTimeoutException
     * @throws SapiRateLimitException
     * @throws SapiException
     */
    private function request(string $endpoint, string $method = 'GET', array $body = []): array
    {
        $url = self::BASE_URL . ltrim($endpoint, '/');

        for ($attempt = 0; $attempt <= self::RETRY_ON_429; $attempt++) {
            [$rawBody, $httpCode, $curlErrno] = $this->executeCurl($url, $method, $body);

            // cURL szintű hiba (timeout, connection refused stb.)
            if ($curlErrno !== 0) {
                $isTimeout = in_array($curlErrno, [
                    CURLE_OPERATION_TIMEDOUT,
                    CURLE_COULDNT_CONNECT,
                    CURLE_COULDNT_RESOLVE_HOST,
                ], true);

                $msg = "cURL hiba ({$curlErrno}) a(z) {$endpoint} végponton.";
                error_log("[SAPI] {$msg}");

                throw $isTimeout
                    ? new SapiTimeoutException("A SalesAutopilot API nem válaszolt {self::TIMEOUT_SEC} másodpercen belül.")
                    : new SapiException($msg);
            }

            // HTTP státusz kezelés
            match (true) {
                $httpCode === 200 => null, // OK → tovább a parse-oláshoz

                $httpCode === 401 => (function () use ($endpoint): never {
                    error_log("[SAPI] 401 Unauthorized on: {$endpoint}");
                    throw new SapiAuthException("Érvénytelen API kulcs (401).");
                })(),

                $httpCode === 429 => (function () use ($attempt, $endpoint): void {
                    error_log("[SAPI] Rate limit (429) on: {$endpoint}, attempt: " . ($attempt + 1));
                    if ($attempt < self::RETRY_ON_429) {
                        sleep(self::RETRY_DELAY_SEC);
                        return; // → következő iteráció
                    }
                    throw new SapiRateLimitException(
                        "Az API kérési limit elérve. Kérjük, várjon néhány másodpercet."
                    );
                })(),

                default => (function () use ($httpCode, $endpoint): never {
                    error_log("[SAPI] Unexpected HTTP {$httpCode} on: {$endpoint}");
                    throw new SapiException("Váratlan API hiba: HTTP {$httpCode}.");
                })(),
            };

            // Ha 429 volt és retry lesz → újra a loop tetejére
            if ($httpCode === 429) {
                continue;
            }

            // 200 OK → parse JSON
            return $this->parseResponse($rawBody, $endpoint);
        }

        // Ide csak akkor jutunk, ha mind a retry-k 429-ot adtak vissza
        throw new SapiRateLimitException("Az API kérési limit elérve (minden próbálkozás után).");
    }

    /**
     * @return array{0: string, 1: int, 2: int} [responseBody, httpCode, curlErrno]
     */
    private function executeCurl(string $url, string $method, array $body): array
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_USERPWD        => "{$this->username}:{$this->password}",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => self::TIMEOUT_SEC,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            // Dev-only: ha az API HTTP-s és SSL probléma lenne HTTPS redirect-nél
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'Content-Type: application/json',
            ]);
        }

        $rawBody   = (string) curl_exec($ch);
        $httpCode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErrno = curl_errno($ch);
        curl_close($ch);

        return [$rawBody, $httpCode, $curlErrno];
    }

    /**
     * @return array<mixed>
     * @throws SapiException
     */
    private function parseResponse(string $rawBody, string $endpoint): array
    {
        if ($rawBody === '') {
            return [];
        }

        $decoded = json_decode($rawBody, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("[SAPI] JSON parse error on {$endpoint}: " . json_last_error_msg());
            error_log("[SAPI] Raw response: " . substr($rawBody, 0, 500));
            throw new SapiException(
                "Az API érvénytelen JSON választ adott. (Endpoint: {$endpoint})"
            );
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * URL path szegmens tisztítása — injection védelem.
     */
    private function sanitizePathSegment(string $value): string
    {
        return preg_replace('/[^a-zA-Z0-9_\-]/', '', $value);
    }
}
