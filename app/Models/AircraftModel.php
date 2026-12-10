<?php

namespace App\Models;

use CodeIgniter\Model;

class AircraftModel extends Model
{
    protected $table            = 'aircraft';
    protected $primaryKey       = 'aircraft_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'icao24',
        'callsign',
        'origin_country',
        'category',
        'source_url',
    ];

    protected $validationRules = [
        'icao24'         => 'required|exact_length[6]|alpha_numeric',
        'callsign'       => 'permit_empty|max_length[12]',
        'origin_country' => 'permit_empty|max_length[80]',
        'category'       => 'permit_empty|integer|greater_than_equal_to[0]|less_than_equal_to[20]',
        'source_url'     => 'required|valid_url|max_length[255]',
    ];
}