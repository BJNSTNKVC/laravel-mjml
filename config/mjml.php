<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    |
    | Emails are checked for unknown attributes and misplaced components while
    | they render. This option decides what happens when any of them turn up,
    | which is "soft" to log a warning and send the email all the same.
    |
    | Supported: "strict", "soft", "skip"
    |
    */

    'validation' => env('MJML_VALIDATION', 'soft'),

];
