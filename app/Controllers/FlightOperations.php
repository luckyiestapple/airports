<?php

namespace App\Controllers;

use CodeIgniter\Cache\CacheInterface;
use App\Models\AircraftModel;
use App\Models\FlightScheduleModel;

class FlightOperations extends BaseController
{
    public function liveAircraft()
    {
        $cache = service('cache');
        $cacheKey = 'gsg_live_aircraft_v6';
        $staleCacheKey = $cacheKey . '_stale';
        $adsbCooldownKey = 'gsg_adsb_lol_cooldown_v1';
        $cached = $cache->get($cacheKey);

        if (
            is_array($cached)
            && is_array($cached['data'] ?? null)
            && is_string($cached['source'] ?? null)
        ) {
            return $this->response->setJSON($cached);
        }

        $sourceErrors = [];
        $cooldown = $cache->get($adsbCooldownKey);
        $adsbResult = is_array($cooldown) && (int) ($cooldown['until'] ?? 0) > time()
            ? [
                'success'     => false,
                'aircraft'    => [],
                'diagnostics' => [[
                    'code'                 => 'rate_limited_cooldown',
                    'retry_after_seconds' => (int) $cooldown['until'] - time(),
                ]],
            ]
            : $this->fetchAdsbLolAircraft();

        if ($adsbResult['success']) {
            $source = $adsbResult['diagnostics'] === []
                ? 'ADSB.lol'
                : 'ADSB.lol (cakupan parsial)';
            $result = ['data' => $adsbResult['aircraft'], 'source' => $source];
            $cache->save($cacheKey, $result, 900);
            $cache->save($staleCacheKey, $result + ['cached_at' => time()], 21600);
            $this->cacheAdsbRateLimit($cache, $adsbCooldownKey, $adsbResult['diagnostics']);

            return $this->response->setJSON($result);
        }

        $sourceErrors['ADSB.lol'] = $adsbResult['diagnostics'];
        $this->cacheAdsbRateLimit($cache, $adsbCooldownKey, $adsbResult['diagnostics']);

        $openSkyResult = $this->fetchOpenSkyAircraft();
        if ($openSkyResult['success']) {
            $aircraft = $openSkyResult['aircraft'];
            $result = ['data' => $aircraft, 'source' => 'OpenSky Network'];
            $cache->save($cacheKey, $result, 900);
            $cache->save($staleCacheKey, $result + ['cached_at' => time()], 21600);

            return $this->response->setJSON($result);
        }
        $sourceErrors['OpenSky Network'] = $openSkyResult['diagnostics'];

        $stale = $cache->get($staleCacheKey);
        if (
            is_array($stale)
            && is_array($stale['data'] ?? null)
            && is_string($stale['source'] ?? null)
            && is_int($stale['cached_at'] ?? null)
        ) {
            $ageMinutes = max(1, (int) ceil((time() - $stale['cached_at']) / 60));
            $stale['source'] .= ' (cache ' . $ageMinutes . ' menit; sumber live gagal)';
            log_message('warning', 'Live aircraft providers unavailable; returning stale cached data.');

            return $this->response->setJSON($stale);
        }

        $diagnostic = [
            'code'      => 'all_sources_unavailable',
            'providers' => $sourceErrors,
        ];
        $logMessage = 'Live aircraft sources unavailable: ' . json_encode($diagnostic);
        log_message('error', $logMessage);
        error_log($logMessage);

        return $this->response
            ->setStatusCode(502)
            ->setJSON([
                'message'    => 'Semua sumber posisi pesawat sedang tidak tersedia. Coba lagi beberapa saat.',
                'diagnostic' => $diagnostic,
            ]);
    }

    public function openSkyTestPage(): string
    {
        return view('opensky_test', [
            'testUrl' => site_url('opensky-test/run'),
        ]);
    }

    public function runOpenSkyTest()
    {
        $startedAt = microtime(true);
        $result = $this->fetchOpenSkyAircraft();
        $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);

        if (! $result['success']) {
            return $this->response
                ->setStatusCode(502)
                ->setJSON([
                    'success'      => false,
                    'provider'     => 'OpenSky Network',
                    'elapsed_ms'   => $elapsedMs,
                    'diagnostics'  => $result['diagnostics'],
                ]);
        }

        error_log('OpenSky connectivity test succeeded: ' . json_encode([
            'upstream_status' => $result['upstream_status'],
            'elapsed_ms'      => $elapsedMs,
            'aircraft_count'  => count($result['aircraft']),
        ]));

        $countries = array_values(array_unique(array_filter(array_column(
            $result['aircraft'],
            'origin_country'
        ))));

        return $this->response->setJSON([
            'success'          => true,
            'provider'         => 'OpenSky Network',
            'authentication'   => $result['authentication'],
            'upstream_status'  => $result['upstream_status'],
            'elapsed_ms'       => $elapsedMs,
            'aircraft_count'   => count($result['aircraft']),
            'country_count'    => count($countries),
            'sample'           => array_slice(array_map(
                static fn (array $aircraft): array => [
                    'icao24'         => $aircraft['icao24'],
                    'callsign'       => $aircraft['callsign'],
                    'origin_country' => $aircraft['origin_country'],
                ],
                $result['aircraft']
            ), 0, 5),
        ]);
    }

    private function cacheAdsbRateLimit(CacheInterface $cache, string $cacheKey, array $diagnostics): void
    {
        foreach ($diagnostics as $diagnostic) {
            if (($diagnostic['code'] ?? null) !== 'rate_limited') {
                continue;
            }

            $retryAfter = is_numeric($diagnostic['retry_after_seconds'] ?? null)
                ? (int) $diagnostic['retry_after_seconds']
                : 86400;
            $retryAfter = max(60, min($retryAfter, 86400));
            $cache->save($cacheKey, ['until' => time() + $retryAfter], $retryAfter);

            return;
        }
    }

    /**
     * @return array{success: bool, aircraft: list<array<string, mixed>>, diagnostics: list<array<string, int|string>>}
     */
    private function fetchAdsbLolAircraft(): array
    {
        $regions = [
            ['latitude' => 3.6, 'longitude' => 98.7],
            ['latitude' => -6.2, 'longitude' => 106.8],
            ['latitude' => -5.1, 'longitude' => 119.4],
            ['latitude' => -2.5, 'longitude' => 140.7],
        ];

        $multiHandle = curl_multi_init();
        $aircraft = [];
        $successfulRegions = 0;
        $diagnostics = [];
        $handles = [];
        $responseHeaders = [];

        try {
            foreach ($regions as $index => $region) {
                $url = sprintf(
                    'https://api.adsb.lol/v2/point/%s/%s/250',
                    $region['latitude'],
                    $region['longitude']
                );
                $handle = curl_init($url);
                if ($handle === false) {
                    throw new \RuntimeException('Unable to initialize ADSB.lol request.');
                }
                $responseHeaders[$index] = [];
                curl_setopt_array($handle, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 2,
                    CURLOPT_TIMEOUT        => 4,
                    CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                    CURLOPT_HTTPHEADER     => [
                        'Accept: application/json',
                        'User-Agent: GSGFlightDesk/1.0',
                    ],
                    CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$responseHeaders, $index): int {
                        $parts = explode(':', $headerLine, 2);
                        if (count($parts) === 2) {
                            $responseHeaders[$index][strtolower(trim($parts[0]))] = trim($parts[1]);
                        }

                        return strlen($headerLine);
                    },
                ]);
                curl_multi_add_handle($multiHandle, $handle);
                $handles[] = $handle;
            }

            do {
                $multiStatus = curl_multi_exec($multiHandle, $running);
                if ($multiStatus !== CURLM_OK) {
                    throw new \RuntimeException('ADSB.lol multi-request failed: ' . curl_multi_strerror($multiStatus));
                }
                if ($running > 0 && curl_multi_select($multiHandle, 1.0) === -1) {
                    usleep(100000);
                }
            } while ($running > 0);

            foreach ($handles as $index => $handle) {
                try {
                    $body = curl_multi_getcontent($handle);
                    $curlCode = curl_errno($handle);
                    $curlError = curl_error($handle);
                    if ($curlCode !== 0) {
                        throw new \RuntimeException($curlCode . ': ' . $curlError);
                    }

                    $upstreamStatus = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
                    if ($upstreamStatus >= 400) {
                        $exception = new \RuntimeException('Upstream HTTP ' . $upstreamStatus);
                        $diagnostic = $this->diagnoseLiveSourceFailure($exception);
                        if ($upstreamStatus === 429) {
                            $retryAfter = $responseHeaders[$index]['retry-after'] ?? null;
                            if (is_string($retryAfter) && $retryAfter !== '') {
                                $retryAt = ctype_digit($retryAfter)
                                    ? time() + (int) $retryAfter
                                    : strtotime($retryAfter);
                                if ($retryAt !== false) {
                                    $diagnostic['retry_after_seconds'] = max(0, $retryAt - time());
                                }
                            }
                            $diagnostics[] = $diagnostic;
                            continue;
                        }

                        throw $exception;
                    }

                    $payload = json_decode((string) $body, true, 512, JSON_THROW_ON_ERROR);
                    if (! is_array($payload) || ! is_array($payload['ac'] ?? null)) {
                        throw new \UnexpectedValueException('ADSB.lol returned an invalid aircraft response.');
                    }

                    $successfulRegions++;
                    foreach ($payload['ac'] as $record) {
                        if (! is_array($record)) {
                            continue;
                        }

                        $normalized = $this->normalizeAdsbLolAircraft($record);
                        if (
                            $normalized !== null
                            && $normalized['latitude'] >= -11
                            && $normalized['latitude'] <= 6.5
                            && $normalized['longitude'] >= 95
                            && $normalized['longitude'] <= 141
                        ) {
                            $aircraft[$normalized['icao24']] ??= $normalized;
                        }
                    }
                } catch (\Throwable $e) {
                    $diagnostics[] = $this->diagnoseLiveSourceFailure($e);
                }
            }
        } catch (\Throwable $e) {
            $diagnostics[] = $this->diagnoseLiveSourceFailure($e);
        } finally {
            foreach ($handles as $handle) {
                curl_multi_remove_handle($multiHandle, $handle);
                curl_close($handle);
            }
            curl_multi_close($multiHandle);
        }

        return [
            'success'     => $successfulRegions > 0,
            'aircraft'    => array_values($aircraft),
            'diagnostics' => $diagnostics,
        ];
    }

    /**
     * @return array{success: bool, aircraft: list<array<string, mixed>>, diagnostics: list<array<string, int|string>>, upstream_status?: int, authentication?: string}
     */
    private function fetchOpenSkyAircraft(): array
    {
        $clientId = trim((string) env('OPENSKY_CLIENT_ID', ''));
        $clientSecret = trim((string) env('OPENSKY_CLIENT_SECRET', ''));

        if (($clientId === '') !== ($clientSecret === '')) {
            return [
                'success'     => false,
                'aircraft'    => [],
                'diagnostics' => [[
                    'stage' => 'oauth_configuration',
                    'code'  => 'oauth_credentials_incomplete',
                ]],
            ];
        }

        $stage = $clientId !== '' && $clientSecret !== '' ? 'oauth_token' : 'state_vectors';
        $sensitiveValues = [$clientId, $clientSecret];

        try {
            $headers = [
                'Accept'     => 'application/json',
                'User-Agent' => 'GSGFlightDesk/1.0',
            ];
            $authentication = 'anonymous';

            if ($clientId !== '' && $clientSecret !== '') {
                $token = $this->getOpenSkyAccessToken($clientId, $clientSecret);
                $sensitiveValues[] = $token;
                $headers['Authorization'] = 'Bearer ' . $token;
                $authentication = 'OAuth2 client credentials';
            }
            $stage = 'state_vectors';

            $client = service('curlrequest', [
                'connect_timeout' => 5,
                'timeout'         => 10,
                'force_ip_resolve' => 'v4',
                'headers'         => $headers,
            ]);
            $response = $client->get('https://opensky-network.org/api/states/all', [
                'query' => [
                    'lamin'   => -11,
                    'lomin'   => 95,
                    'lamax'   => 6.5,
                    'lomax'   => 141,
                    'extended' => 1,
                ],
                'http_errors' => false,
            ]);
            $upstreamStatus = $response->getStatusCode();
            if ($upstreamStatus !== 200) {
                throw new \RuntimeException('Upstream HTTP ' . $upstreamStatus);
            }

            $payload = json_decode($response->getBody(), true, 512, JSON_THROW_ON_ERROR);
            if (
                ! is_array($payload)
                || ! array_key_exists('states', $payload)
                || (! is_array($payload['states']) && $payload['states'] !== null)
            ) {
                throw new \UnexpectedValueException('OpenSky returned an invalid aircraft response.');
            }

            return [
                'success'        => true,
                'aircraft'       => $this->normalizeOpenSkyAircraft($payload),
                'diagnostics'    => [],
                'authentication' => $authentication,
                'upstream_status' => $upstreamStatus,
            ];
        } catch (\Throwable $e) {
            $diagnostic = $this->diagnoseLiveSourceFailure(
                $e,
                $sensitiveValues
            );
            $diagnostic['stage'] = $stage;

            return [
                'success'     => false,
                'aircraft'    => [],
                'diagnostics' => [$diagnostic],
            ];
        }
    }

    private function getOpenSkyAccessToken(string $clientId, string $clientSecret): string
    {
        $cache = service('cache');
        $cacheKey = 'gsg_opensky_oauth_' . hash('sha256', $clientId);
        $cachedToken = $cache->get($cacheKey);

        if (is_string($cachedToken) && $cachedToken !== '') {
            return $cachedToken;
        }

        try {
            $client = service('curlrequest', [
                'connect_timeout' => 5,
                'timeout'         => 10,
                'force_ip_resolve' => 'v4',
                'headers'         => [
                    'Accept'     => 'application/json',
                    'User-Agent' => 'GSGFlightDesk/1.0',
                ],
                'http_errors' => false,
            ]);
            $response = $client->post(
                'https://auth.opensky-network.org/auth/realms/opensky-network/protocol/openid-connect/token',
                [
                    'form_params' => [
                        'grant_type'    => 'client_credentials',
                        'client_id'     => $clientId,
                        'client_secret' => $clientSecret,
                    ],
                ]
            );
            $status = $response->getStatusCode();
            if ($status !== 200) {
                throw new \RuntimeException('OpenSky OAuth HTTP ' . $status);
            }

            $payload = json_decode($response->getBody(), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($payload) || ! is_string($payload['access_token'] ?? null) || $payload['access_token'] === '') {
                throw new \UnexpectedValueException('OpenSky OAuth returned an invalid token response.');
            }

            $expiresIn = is_numeric($payload['expires_in'] ?? null)
                ? (int) $payload['expires_in']
                : 1800;
            $cacheTtl = min($expiresIn - 60, 1740);
            if ($cacheTtl > 0) {
                $cache->save($cacheKey, $payload['access_token'], $cacheTtl);
            }

            return $payload['access_token'];
        } catch (\Throwable $e) {
            throw new \RuntimeException('OpenSky OAuth token request failed.', 0, $e);
        }
    }

    private function normalizeAdsbLolAircraft(array $record): ?array
    {
        $icao24 = strtolower(trim((string) ($record['hex'] ?? '')));
        $latitude = $record['lat'] ?? null;
        $longitude = $record['lon'] ?? null;

        if (
            preg_match('/^[a-f0-9]{6}$/', $icao24) !== 1
            || ! is_numeric($latitude)
            || ! is_numeric($longitude)
        ) {
            return null;
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return null;
        }

        $barometricAltitude = $record['alt_baro'] ?? null;
        $onGround = is_string($barometricAltitude) && strtolower($barometricAltitude) === 'ground';
        $altitudeFeet = is_numeric($barometricAltitude)
            ? (float) $barometricAltitude
            : (is_numeric($record['alt_geom'] ?? null) ? (float) $record['alt_geom'] : null);
        $callsign = is_string($record['flight'] ?? null) ? trim($record['flight']) : '';

        if (preg_match('/^@+$/', $callsign) === 1) {
            $callsign = '';
        }
        $registration = is_string($record['r'] ?? null) ? strtoupper(trim($record['r'])) : '';

        return [
            'icao24'         => $icao24,
            'callsign'       => $callsign,
            'origin_country' => $this->countryFromRegistration($registration),
            'longitude'      => $longitude,
            'latitude'       => $latitude,
            'altitude_m'     => $altitudeFeet === null || $onGround ? null : $altitudeFeet * 0.3048,
            'on_ground'      => $onGround,
            'velocity_ms'    => is_numeric($record['gs'] ?? null) ? (float) $record['gs'] * 0.514444 : null,
            'category'       => null,
            'source_url'     => 'https://api.adsb.lol/v2/hex/' . $icao24,
        ];
    }

    private function countryFromRegistration(string $registration): string
    {
        $registrationPrefixes = [
            'A7-' => 'Qatar',
            'A6-' => 'United Arab Emirates',
            'HZ-' => 'Saudi Arabia',
            '9M-' => 'Malaysia',
            '9V-' => 'Singapore',
            'PK-' => 'Indonesia',
            'HS-' => 'Thailand',
            'RP-' => 'Philippines',
            'VN-' => 'Vietnam',
            'B-'  => 'China',
            'JA'  => 'Japan',
            'HL'  => 'South Korea',
            'VH-' => 'Australia',
            'VT-' => 'India',
            '4R-' => 'Sri Lanka',
            '9N-' => 'Nepal',
            'AP-' => 'Pakistan',
            'G-'  => 'United Kingdom',
            'F-'  => 'France',
            'D-'  => 'Germany',
            'I-'  => 'Italy',
            'EC-' => 'Spain',
            'PH-' => 'Netherlands',
            'SE-' => 'Sweden',
            'LN-' => 'Norway',
            'OH-' => 'Finland',
            'EI-' => 'Ireland',
            'C-'  => 'Canada',
            'XA-' => 'Mexico',
            'XB-' => 'Mexico',
            'XC-' => 'Mexico',
            'PR-' => 'Brazil',
            'LV-' => 'Argentina',
            'N'   => 'United States',
        ];

        foreach ($registrationPrefixes as $prefix => $country) {
            if (str_starts_with($registration, $prefix)) {
                return $country;
            }
        }

        return '';
    }

    private function normalizeOpenSkyAircraft(array $payload): array
    {
        $aircraft = [];
        foreach (($payload['states'] ?? []) as $state) {
            if (! is_array($state) || ! is_string($state[0] ?? null)) {
                continue;
            }

            $icao24 = strtolower(trim($state[0]));
            if (preg_match('/^[a-f0-9]{6}$/', $icao24) !== 1) {
                continue;
            }

            $aircraft[] = [
                'icao24'         => $icao24,
                'callsign'       => is_string($state[1] ?? null) ? trim($state[1]) : '',
                'origin_country' => is_string($state[2] ?? null) ? $state[2] : '',
                'longitude'      => is_numeric($state[5] ?? null) ? (float) $state[5] : null,
                'latitude'       => is_numeric($state[6] ?? null) ? (float) $state[6] : null,
                'altitude_m'     => is_numeric($state[7] ?? null) ? (float) $state[7] : null,
                'on_ground'      => (bool) ($state[8] ?? false),
                'velocity_ms'    => is_numeric($state[9] ?? null) ? (float) $state[9] : null,
                'category'       => is_numeric($state[17] ?? null) ? (int) $state[17] : null,
                'source_url'     => 'https://opensky-network.org/aircraft-profile?icao24=' . $icao24,
            ];
        }

        return $aircraft;
    }

    /**
     * @return array{code: string, curl_code?: int, upstream_status?: int}
     */
    private function diagnoseLiveSourceFailure(\Throwable $exception, array $sensitiveValues = []): array
    {
        $messages = [];
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            $messages[] = $current->getMessage();
        }
        $message = implode(' ', $messages);
        foreach ($sensitiveValues as $sensitiveValue) {
            if (is_string($sensitiveValue) && $sensitiveValue !== '') {
                $message = str_replace($sensitiveValue, '[redacted]', $message);
            }
        }
        $curlCode = null;
        foreach ($messages as $exceptionMessage) {
            if (preg_match('/^\s*(\d+)\s*:/', $exceptionMessage, $curlMatch) === 1) {
                $curlCode = (int) $curlMatch[1];
                break;
            }
        }
        $upstreamStatus = preg_match('/(?:returned error:\s*|status code\s+|HTTP\s+)([45]\d{2})\b/i', $message, $statusMatch) === 1
            ? (int) $statusMatch[1]
            : null;
        $code = match (true) {
            preg_match('/connection timed out|failed to connect|could not connect/i', $message) === 1 => 'connection_timeout',
            preg_match('/timed out|timeout/i', $message) === 1 => 'request_timeout',
            $upstreamStatus === 429 => 'rate_limited',
            $upstreamStatus !== null => 'upstream_http_error',
            $curlCode === 6 => 'dns_resolution_failed',
            $curlCode !== null => 'upstream_connection_error',
            $exception instanceof \JsonException => 'invalid_upstream_response',
            default => 'upstream_unavailable',
        };
        $diagnostic = array_filter([
            'code'            => $code,
            'curl_code'       => $curlCode,
            'upstream_status' => $upstreamStatus,
        ], static fn ($value): bool => $value !== null);
        $safeMessage = substr(
            preg_replace('/https?:\/\/\S+/i', '[upstream URL]', str_replace(["\r", "\n"], ' ', $message)) ?? '',
            0,
            300
        );
        $logMessage = 'Live aircraft provider request failed: '
            . json_encode($diagnostic)
            . ' '
            . $safeMessage;
        log_message('error', $logMessage);
        error_log($logMessage);

        return $diagnostic;
    }

    public function createAircraft()
    {
        $model = new AircraftModel();
        try {
            if (! $model->insert($this->aircraftInput())) {
                return $this->backWithError(implode(' ', $model->errors()) ?: 'Pesawat tidak dapat disimpan.');
            }
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; pesawat belum disimpan.');
        }

        return $this->backWithNotice('Pesawat berhasil ditambahkan ke armada.');
    }

    public function updateAircraft(int $id)
    {
        $model = new AircraftModel();
        try {
            if (! $model->find($id)) {
                return $this->backWithError('Data pesawat tidak ditemukan.');
            }

            if (! $model->update($id, $this->aircraftInput())) {
                return $this->backWithError(implode(' ', $model->errors()) ?: 'Perubahan pesawat tidak tersimpan.');
            }
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; perubahan pesawat belum disimpan.');
        }

        return $this->backWithNotice('Data pesawat diperbarui.');
    }

    public function deleteAircraft(int $id)
    {
        try {
            $scheduleModel = new FlightScheduleModel();
            if ($scheduleModel->where('aircraft_id', $id)->countAllResults() > 0) {
                return $this->backWithError('Pesawat masih terhubung ke jadwal. Hapus atau pindahkan jadwal terlebih dahulu.');
            }

            if (! (new AircraftModel())->delete($id)) {
                return $this->backWithError('Pesawat tidak dapat dihapus.');
            }
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; pesawat belum dihapus.');
        }

        return $this->backWithNotice('Pesawat dihapus dari armada.');
    }

    public function createSchedule()
    {
        $model = new FlightScheduleModel();
        $data = $this->scheduleInput();
        if (! $this->validScheduleTimes($data)) {
            return $this->backWithError('Waktu tiba harus setelah waktu berangkat.');
        }

        try {
            if (! $model->insert($data)) {
                return $this->backWithError(implode(' ', $model->errors()) ?: 'Jadwal tidak dapat disimpan.');
            }
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; jadwal belum disimpan.');
        }

        return $this->backWithNotice('Jadwal penerbangan berhasil dibuat.');
    }

    public function importAirLabsSchedule()
    {
        $apiKey = trim((string) env('AIRLABS_API_KEY', ''));
        if ($apiKey === '') {
            return $this->backWithError('API key AirLabs belum diatur. Tambahkan AIRLABS_API_KEY di environment Railway.');
        }

        $aircraftId = (int) $this->request->getPost('aircraft_id');
        try {
            $aircraft = (new AircraftModel())->find($aircraftId);
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; sinkronisasi jadwal gagal.');
        }

        if (! is_array($aircraft)) {
            return $this->backWithError('Pilih pesawat yang sudah tersimpan di armada.');
        }

        $callsign = strtoupper((string) preg_replace('/\s+/', '', (string) ($aircraft['callsign'] ?? '')));
        if (! preg_match('/^[A-Z0-9]{2,12}$/', $callsign)) {
            return $this->backWithError('Pesawat ini belum memiliki callsign yang valid untuk pencarian jadwal.');
        }

        try {
            $response = service('curlrequest', [
                'connect_timeout' => 5,
                'timeout'         => 12,
                'http_errors'     => false,
                'headers'         => [
                    'Accept'     => 'application/json',
                    'User-Agent' => 'GSGFlightDesk/1.0',
                ],
            ])->get('https://airlabs.co/api/v9/schedules', [
                'query' => [
                    'api_key'    => $apiKey,
                    'flight_icao' => $callsign,
                    'limit'      => 50,
                ],
            ]);
        } catch (\Throwable) {
            log_message('warning', 'AirLabs schedule request failed before receiving a response.');

            return $this->backWithError('AirLabs tidak dapat dihubungi. Coba lagi beberapa saat.');
        }

        $httpStatus = $response->getStatusCode();
        $payload = json_decode($response->getBody(), true);
        if ($httpStatus !== 200 || ! is_array($payload)) {
            $upstreamMessage = is_array($payload['error'] ?? null)
                ? (string) ($payload['error']['message'] ?? '')
                : '';
            $message = $upstreamMessage !== ''
                ? 'AirLabs menolak permintaan: ' . substr($upstreamMessage, 0, 180)
                : 'AirLabs mengembalikan respons yang tidak valid (HTTP ' . $httpStatus . ').';

            return $this->backWithError($message);
        }

        $rows = $payload['response'] ?? [];
        if (is_array($rows) && (isset($rows['flight_icao']) || isset($rows['flight_iata']))) {
            $rows = [$rows];
        }
        if (! is_array($rows)) {
            return $this->backWithError('Format data jadwal dari AirLabs tidak dikenali.');
        }
        if ($rows === []) {
            return $this->backWithNotice('AirLabs tidak menemukan jadwal untuk callsign ' . $callsign . '. Data jadwal tersedia terbatas hingga sekitar 10 jam ke depan.');
        }

        $model = new FlightScheduleModel();
        $sourceUrl = 'https://airlabs.co/docs/schedules';
        $imported = 0;
        $updated = 0;
        $alreadyExists = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                $skipped++;
                continue;
            }

            $flightNumber = strtoupper(trim((string) ($row['flight_icao'] ?? $row['flight_iata'] ?? $row['flight_number'] ?? $callsign)));
            $origin = strtoupper(trim((string) ($row['dep_iata'] ?? $row['dep_icao'] ?? '')));
            $destination = strtoupper(trim((string) ($row['arr_iata'] ?? $row['arr_icao'] ?? '')));
            $departureAt = $this->airLabsUtcDateTime($row, 'dep');
            $arrivalAt = $this->airLabsUtcDateTime($row, 'arr');

            if (
                $flightNumber === '' || strlen($flightNumber) > 16
                || ! preg_match('/^[A-Z0-9]{3,8}$/', $origin)
                || ! preg_match('/^[A-Z0-9]{3,8}$/', $destination)
                || $departureAt === null || $arrivalAt === null
                || strtotime($arrivalAt) <= strtotime($departureAt)
            ) {
                $skipped++;
                continue;
            }

            $upstreamStatus = strtolower((string) ($row['status'] ?? 'scheduled'));
            $status = match ($upstreamStatus) {
                'cancelled' => 'cancelled',
                'landed'    => 'completed',
                default     => ((int) ($row['dep_delayed'] ?? 0) > 0 || (int) ($row['arr_delayed'] ?? 0) > 0)
                    ? 'delayed'
                    : 'scheduled',
            };

            $scheduleData = [
                'flight_number'       => $flightNumber,
                'aircraft_id'         => $aircraftId,
                'origin_airport'      => $origin,
                'destination_airport' => $destination,
                'departure_at'        => $departureAt,
                'arrival_at'          => $arrivalAt,
                'status'              => $status,
                'source_url'          => $sourceUrl,
            ];

            try {
                $existing = $model->where('aircraft_id', $aircraftId)
                    ->where('flight_number', $flightNumber)
                    ->where('departure_at', $departureAt)
                    ->first();

                if (is_array($existing)) {
                    if ($existing['source_url'] === $sourceUrl) {
                        if ($model->update((int) $existing['schedule_id'], $scheduleData)) {
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        $alreadyExists++;
                    }
                    continue;
                }

                if ($model->insert($scheduleData)) {
                    $imported++;
                } else {
                    $skipped++;
                }
            } catch (\Throwable) {
                $skipped++;
            }
        }

        return $this->backWithNotice(sprintf(
            'Sinkronisasi AirLabs selesai: %d jadwal baru, %d diperbarui, %d manual sudah ada, %d dilewati.',
            $imported,
            $updated,
            $alreadyExists,
            $skipped
        ));
    }

    private function airLabsUtcDateTime(array $row, string $prefix): ?string
    {
        $utcField = $prefix . '_time_utc';
        if (isset($row[$utcField]) && is_string($row[$utcField]) && trim($row[$utcField]) !== '') {
            try {
                return (new \DateTimeImmutable(trim($row[$utcField]), new \DateTimeZone('UTC')))
                    ->setTimezone(new \DateTimeZone('UTC'))
                    ->format('Y-m-d H:i:s');
            } catch (\Throwable) {
                return null;
            }
        }

        $timestampField = $prefix . '_time_ts';
        if (isset($row[$timestampField]) && is_numeric($row[$timestampField])) {
            try {
                return (new \DateTimeImmutable('@' . (int) $row[$timestampField]))
                    ->setTimezone(new \DateTimeZone('UTC'))
                    ->format('Y-m-d H:i:s');
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    public function updateSchedule(int $id)
    {
        $model = new FlightScheduleModel();
        try {
            if (! $model->find($id)) {
                return $this->backWithError('Jadwal tidak ditemukan.');
            }
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; jadwal tidak dapat dimuat.');
        }

        $data = $this->scheduleInput();
        if (! $this->validScheduleTimes($data)) {
            return $this->backWithError('Waktu tiba harus setelah waktu berangkat.');
        }

        try {
            if (! $model->update($id, $data)) {
                return $this->backWithError(implode(' ', $model->errors()) ?: 'Perubahan jadwal tidak tersimpan.');
            }
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; perubahan jadwal belum disimpan.');
        }

        return $this->backWithNotice('Jadwal penerbangan diperbarui.');
    }

    public function deleteSchedule(int $id)
    {
        try {
            if (! (new FlightScheduleModel())->delete($id)) {
                return $this->backWithError('Jadwal tidak dapat dihapus.');
            }
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; jadwal belum dihapus.');
        }

        return $this->backWithNotice('Jadwal penerbangan dihapus.');
    }

    private function aircraftInput(): array
    {
        $category = $this->request->getPost('category');

        return [
            'icao24'         => strtolower(trim((string) $this->request->getPost('icao24'))),
            'callsign'       => strtoupper(trim((string) $this->request->getPost('callsign'))),
            'origin_country' => trim((string) $this->request->getPost('origin_country')),
            'category'       => $category === '' ? null : $category,
            'source_url'     => trim((string) $this->request->getPost('source_url')),
        ];
    }

    private function scheduleInput(): array
    {
        return [
            'flight_number'       => strtoupper(trim((string) $this->request->getPost('flight_number'))),
            'aircraft_id'         => $this->request->getPost('aircraft_id'),
            'origin_airport'      => strtoupper(trim((string) $this->request->getPost('origin_airport'))),
            'destination_airport' => strtoupper(trim((string) $this->request->getPost('destination_airport'))),
            'departure_at'        => $this->normalizeDateTime((string) $this->request->getPost('departure_at')),
            'arrival_at'          => $this->normalizeDateTime((string) $this->request->getPost('arrival_at')),
            'status'              => $this->request->getPost('status'),
            'source_url'          => trim((string) $this->request->getPost('source_url')),
        ];
    }

    private function normalizeDateTime(string $value): string
    {
        $value = str_replace('T', ' ', trim($value));

        return strlen($value) === 16 ? $value . ':00' : $value;
    }

    private function validScheduleTimes(array $data): bool
    {
        $departure = strtotime((string) $data['departure_at']);
        $arrival = strtotime((string) $data['arrival_at']);

        return $departure !== false && $arrival !== false && $arrival > $departure;
    }

    private function backWithNotice(string $message)
    {
        session()->setFlashdata('workspaceNotice', $message);

        return redirect()->to('/');
    }

    private function backWithError(string $message)
    {
        session()->setFlashdata('workspaceError', $message);

        return redirect()->to('/');
    }
}