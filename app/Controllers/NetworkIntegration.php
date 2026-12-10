<?php

namespace App\Controllers;

use App\Models\AircraftModel;
use App\Models\FlightScheduleModel;

class NetworkIntegration extends BaseController
{
    public function overview()
    {
        try {
            $aircraftCount = (new AircraftModel())->countAllResults();
            $scheduleCount = (new FlightScheduleModel())->countAllResults();
        } catch (\Throwable) {
            return $this->response->setStatusCode(503)->setJSON([
                'status' => 'storage-unavailable',
                'aircraft' => null,
                'schedules' => null,
            ]);
        }

        return $this->response->setJSON([
            'status' => 'ok',
            'aircraft' => $aircraftCount,
            'schedules' => $scheduleCount,
        ]);
    }
}
