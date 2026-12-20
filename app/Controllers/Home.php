<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        $aircraft = [];
        $schedules = [];
        $storageAvailable = true;

        try {
            $schedules = model(\App\Models\FlightScheduleModel::class)
                ->select('flight_schedules.*, aircraft.icao24, aircraft.callsign')
                ->join('aircraft', 'aircraft.aircraft_id = flight_schedules.aircraft_id')
                ->orderBy('departure_at', 'ASC')
                ->findAll();
            $aircraft = model(\App\Models\AircraftModel::class)->orderBy('updated_at', 'DESC')->findAll();
        } catch (\Throwable) {
            $storageAvailable = false;
        }

        $integration = $this->crossAppOverview((int) count($schedules));

        return view('flight_dashboard', [
            'pilotsAppUrl' => rtrim((string) env('APPS_PILOTS_URL', 'http://localhost:8081/'), '/') . '/',
            'wisataAppUrl' => rtrim((string) env('APPS_WISATA_URL', 'http://localhost:8082/'), '/') . '/',
            'aircraft' => $aircraft,
            'schedules' => $schedules,
            'storageAvailable' => $storageAvailable,
            'integration' => $integration,
            'notice' => session()->getFlashdata('workspaceNotice'),
            'error' => session()->getFlashdata('workspaceError'),
        ]);
    }

    private function crossAppOverview(int $scheduleCount): array
    {
        $cache = service('cache');
        $cacheKey = 'gsg_cross_app_overview';
        $forceRefresh = $this->request->getGet('refresh') === '1';
        $cached = $forceRefresh ? null : $cache->get($cacheKey);

        if (is_array($cached)) {
            $cached['schedules'] = $scheduleCount;
            return $cached;
        }

        $overview = [
            'pilots' => null,
            'places' => null,
            'schedules' => $scheduleCount,
            'pilotStatus' => 'Belum terhubung',
            'placeStatus' => 'Belum terhubung',
        ];

        $pilotsUrl = rtrim((string) env('PILOTS_API_URL', env('APPS_PILOTS_URL', 'http://localhost:8081/')), '/') . '/api/pilots';
        $pilotToken = trim((string) env('PILOTS_API_TOKEN', env('API_BEARER_TOKEN', '')));
        $wisataUrl = rtrim((string) env('WISATA_API_URL', env('APPS_WISATA_URL', 'http://localhost:8082/')), '/') . '/api/places';
        $wisataKey = trim((string) env('WISATA_API_KEY', env('API_KEY', '')));

        $requests = [];
        if (strlen($pilotToken) >= 32) {
            $requests['pilots'] = [
                'url' => $pilotsUrl,
                'headers' => [
                    'Accept: application/json',
                    'Authorization: Bearer ' . $pilotToken,
                    'User-Agent: GSGCrossAppOverview/1.0',
                ],
                'statusKey' => 'pilotStatus',
                'logFailures' => false,
            ];
        }
        if (strlen($wisataKey) >= 32) {
            $requests['places'] = [
                'url' => $wisataUrl,
                'headers' => [
                    'Accept: application/json',
                    'X-API-Key: ' . $wisataKey,
                    'User-Agent: GSGCrossAppOverview/1.0',
                ],
                'statusKey' => 'placeStatus',
                'logFailures' => true,
            ];
        }

        foreach ($this->fetchOverviewEndpoints($requests) as $key => $result) {
            $statusKey = $requests[$key]['statusKey'];
            if ($result['error'] !== '') {
                if ($requests[$key]['logFailures']) {
                    error_log('Wisata API request failed: ' . $result['error']);
                }
                $overview[$statusKey] = 'Tidak dapat dijangkau';
                continue;
            }

            if ($result['status'] !== 200) {
                if ($requests[$key]['logFailures']) {
                    error_log('Wisata API request failed: HTTP ' . $result['status']);
                }
                $overview[$statusKey] = 'Tidak tersedia';
                continue;
            }

            $payload = json_decode($result['body'], true);
            $overview[$key] = is_array($payload['data'] ?? null)
                ? count($payload['data'])
                : (is_numeric($payload['total'] ?? null) ? (int) $payload['total'] : null);
            $overview[$statusKey] = 'Terhubung';
        }

        $cache->save($cacheKey, $overview, 15);

        return $overview;
    }

    /**
     * Fetch multiple overview endpoints concurrently using curl_multi.
     *
     * @param array<string, array{url: string, headers: list<string>}> $requests
     * @return array<string, array{status: int, body: string, error: string}>
     */
    private function fetchOverviewEndpoints(array $requests): array
    {
        if ($requests === []) {
            return [];
        }

        $multi = curl_multi_init();
        $handles = [];

        foreach ($requests as $key => $req) {
            $ch = curl_init($req['url']);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_HTTPHEADER => $req['headers'],
            ]);
            curl_multi_add_handle($multi, $ch);
            $handles[$key] = $ch;
        }

        $running = null;
        do {
            $status = curl_multi_exec($multi, $running);
            if ($running > 0 && $status === CURLM_OK) {
                curl_multi_select($multi, 0.2);
            }
        } while ($running > 0 && $status === CURLM_OK);

        $results = [];
        foreach ($handles as $key => $ch) {
            $results[$key] = [
                'status' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE),
                'body' => (string) curl_multi_getcontent($ch),
                'error' => curl_error($ch),
            ];
            curl_multi_remove_handle($multi, $ch);
            curl_close($ch);
        }

        curl_multi_close($multi);

        return $results;
    }
}
