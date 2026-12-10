<?php

namespace App\Models;

use CodeIgniter\Model;

class FlightScheduleModel extends Model
{
    protected $table            = 'flight_schedules';
    protected $primaryKey       = 'schedule_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'flight_number',
        'aircraft_id',
        'origin_airport',
        'destination_airport',
        'departure_at',
        'arrival_at',
        'status',
        'source_url',
    ];

    protected $validationRules = [
        'flight_number'       => 'required|max_length[16]',
        'aircraft_id'         => 'required|is_natural_no_zero',
        'origin_airport'      => 'required|alpha_numeric|max_length[8]',
        'destination_airport' => 'required|alpha_numeric|max_length[8]',
        'departure_at'        => 'required|valid_date[Y-m-d H:i:s]',
        'arrival_at'          => 'required|valid_date[Y-m-d H:i:s]',
        'status'              => 'required|in_list[scheduled,delayed,cancelled,completed]',
        'source_url'          => 'required|valid_url|max_length[255]',
    ];
}