<?php

return [
    'enabled' => env('TRAVEL_CIRCLES', in_array(env('APP_ENV'), ['testing', 'local'], true)),
    'members' => 20,
    'circles' => 10,
    'invite_hours' => 24,
    'minutes' => [15, 30, 60, 120, 480, 1440],
];
