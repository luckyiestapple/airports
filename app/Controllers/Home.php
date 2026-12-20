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
        $cached = $cache->get($cacheKey);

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
        $pilotToken = (string) env('PILOTS_API_TOKEN', env('API_BEARER_TOKEN', ''));
        $wisataUrl = rtrim((string) env('WISATA_API_URL', env('APPS_WISATA_URL', 'http://localhost:8082/')), '/') . '/api/places';
        $wisataKey = (string) env('WISATA_API_KEY', env('API_KEY', ''));

        if (strlen(trim($pilotToken)) >= 32) {
            try {
                $response = single_service('curlrequest', [
                    'connect_timeout' => 4,
                    'timeout' => 8,
                    'headers' => ['Accept' => 'application/json', 'Authorization' => 'Bearer ' . trim($pilotToken), 'User-Agent' => 'GSGCrossAppOverview/1.0'],
                ])->get($pilotsUrl);

                $payload = json_decode($response->getBody(), true);
                $overview['pilots'] = is_array($payload['data'] ?? null) ? count($payload['data']) : (is_numeric($payload['total'] ?? null) ? (int) $payload['total'] : null);
                $overview['pilotStatus'] = $response->getStatusCode() === 200 ? 'Terhubung' : 'Tidak tersedia';
            } catch (\Throwable) {
                $overview['pilotStatus'] = 'Tidak dapat dijangkau';
            }
        }

        if (strlen(trim($wisataKey)) >= 32) {
            try {
                $response = single_service('curlrequest', [
                    'connect_timeout' => 4,
                    'timeout' => 8,
                    'headers' => ['Accept' => 'application/json', 'X-API-Key' => trim($wisataKey), 'User-Agent' => 'GSGCrossAppOverview/1.0'],
                ])->get($wisataUrl);

                $payload = json_decode($response->getBody(), true);
                $overview['places'] = is_array($payload['data'] ?? null) ? count($payload['data']) : (is_numeric($payload['total'] ?? null) ? (int) $payload['total'] : null);
                $overview['placeStatus'] = $response->getStatusCode() === 200 ? 'Terhubung' : 'Tidak tersedia';
            } catch (\Throwable $e) {
                error_log('Wisata API request failed: ' . $e->getMessage());
                $overview['placeStatus'] = 'Tidak dapat dijangkau';
            }
        }

        $cache->save($cacheKey, $overview, 300);

        return $overview;
    }
}
