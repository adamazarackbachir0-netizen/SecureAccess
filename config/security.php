<?php

return [
    'login_attempt_threshold' => (int) env('SECUREACCESS_LOGIN_ATTEMPT_THRESHOLD', 3),
    'login_window_minutes' => (int) env('SECUREACCESS_LOGIN_WINDOW_MINUTES', 5),
    'login_lockout_minutes' => (int) env('SECUREACCESS_LOGIN_LOCKOUT_MINUTES', 15),
    'alert_recipients' => env('SECUREACCESS_ALERT_RECIPIENTS', ''),
];
