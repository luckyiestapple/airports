<?php

namespace App\Controllers;

use App\Models\AircraftModel;
use App\Models\FlightScheduleModel;

class FlightOperations extends BaseController
{
    public function liveAircraft()
    {
        $cache = service('cache');
        $cacheKey = 'gsg_opensky_indonesia_states';
        $cached = $cache->get($cacheKey);

        if (is_array($cached)) {
            return $this->response->setJSON(['data' => $cached, 'source' => 'OpenSky Network']);
        }

        try {
            $client = service('curlrequest', [
                'connect_timeout' => 8,
                'timeout'         => 45,
                'force_ip_resolve' => 'v4',
                'headers'         => [
                    'Accept'     => 'application/json',
                    'User-Agent' => 'GSGFlightDesk/1.0',
                ],
            ]);
            $response = $client->get('https://opensky-network.org/api/states/all', [
                'query' => [
                    'lamin' => -11,
                    'lomin' => 95,
                    'lamax' => 6.5,
                    'lomax' => 141,
                    'extended' => 1,
                ],
            ]);
            $payload = json_decode($response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            $curlCode = preg_match('/^\s*(\d+)\s*:/', $message, $curlMatch) === 1
                ? (int) $curlMatch[1]
                : null;
            $upstreamStatus = preg_match('/\b([45]\d{2})\b/', $message, $statusMatch) === 1
                ? (int) $statusMatch[1]
                : null;
            $diagnosticCode = match (true) {
                preg_match('/connection timed out|failed to connect|could not connect/i', $message) === 1 => 'connection_timeout',
                preg_match('/timed out|timeout/i', $message) === 1 => 'request_timeout',
                $upstreamStatus !== null => 'upstream_http_error',
                $curlCode !== null => 'upstream_connection_error',
                $e instanceof \JsonException => 'invalid_upstream_response',
                default => 'upstream_unavailable',
            };
            $safeMessage = substr(
                preg_replace('/https?:\/\/\S+/i', '[upstream URL]', str_replace(["\r", "\n"], ' ', $message)) ?? '',
                0,
                300
            );
            $diagnostic = array_filter([
                'code'            => $diagnosticCode,
                'curl_code'       => $curlCode,
                'upstream_status' => $upstreamStatus,
            ], static fn ($value): bool => $value !== null);
            $logMessage = 'OpenSky live aircraft request failed: '
                . json_encode($diagnostic)
                . ' '
                . $safeMessage;
            log_message('error', $logMessage);
            error_log($logMessage);

            return $this->response
                ->setStatusCode(502)
                ->setJSON([
                    'message'    => 'Data OpenSky sedang tidak tersedia. Coba lagi beberapa saat.',
                    'diagnostic' => $diagnostic,
                ]);
        }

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

        $cache->save($cacheKey, $aircraft, 900);

        return $this->response->setJSON(['data' => $aircraft, 'source' => 'OpenSky Network']);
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