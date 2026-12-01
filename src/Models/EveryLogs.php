<?php

namespace NewGeode\EveryLogs\Models;

use Illuminate\Database\Eloquent\Model;

use Exception;

class EveryLogs extends Model {

    const UPDATED_AT = null;

    protected $fillable = [
        'request_id',
        'causer_type',
        'causer_id',

        'ip_address',
        'os',
        'device',
        'client_type',
        'client_name',
        'client_version',
        'useragent',

        'location',
        'geolocation',

        'method',
        'event',
        'url',
        'path',
        'route',
        'locale',
        'time_zone',
        
        'status',
        'request_payload',
        'response_payload',
        'duration_ms',
        'memory_mb',
        'created_at',
    ];

    protected $casts = [
        'geolocation' => 'array',
        'request_payload' => 'array',
        'response_payload' => 'array',
    ];

    public function __construct(array $attributes = []){
        parent::__construct($attributes);
        $this->table = config('everylogs.table_name');
    }

    

}