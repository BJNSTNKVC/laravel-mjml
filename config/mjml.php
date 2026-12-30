<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Tags
    |--------------------------------------------------------------------------
    |
    | Views can use the tags of MJML as they are, next to the same ones with an
    | "x-" in front. Turn this off when another package in the app takes care
    | of those, and clear the compiled views each time that you change it.
    |
    */

    'tags' => (bool) env('MJML_TAGS', true),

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

    /*
    |--------------------------------------------------------------------------
    | Fonts
    |--------------------------------------------------------------------------
    |
    | These are the web fonts every email can use, by the name they have in a
    | font family and the address of their stylesheet. An email only loads
    | the ones that its body uses, and it may add others in its head.
    |
    */

    'fonts' => [
        'Open Sans' => 'https://fonts.googleapis.com/css?family=Open+Sans:300,400,500,700',
        'Droid Sans' => 'https://fonts.googleapis.com/css?family=Droid+Sans:300,400,500,700',
        'Lato' => 'https://fonts.googleapis.com/css?family=Lato:300,400,500,700',
        'Roboto' => 'https://fonts.googleapis.com/css?family=Roboto:300,400,500,700',
        'Ubuntu' => 'https://fonts.googleapis.com/css?family=Ubuntu:300,400,500,700',
    ],

    /*
    |--------------------------------------------------------------------------
    | Breakpoint
    |--------------------------------------------------------------------------
    |
    | Columns stack on screens that are narrower than this width in pixels, and
    | sit side by side on all others. It applies to every email that has not
    | been given a breakpoint of its own by the component in its head.
    |
    */

    'breakpoint' => '480px',

    /*
    |--------------------------------------------------------------------------
    | Theme
    |--------------------------------------------------------------------------
    |
    | This is the name of the theme that decides how emails look, which must be
    | one of those listed below. It applies to every email that does not have
    | another theme of its own in the "theme" attribute of its root tag.
    |
    */

    'theme' => env('MJML_THEME', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Themes
    |--------------------------------------------------------------------------
    |
    | Each theme has values that emails can use by name, "primary" for instance
    | as var(--theme-primary), and default attributes by tag for all of their
    | components. Whatever a theme leaves out is taken from the default one.
    |
    */

    'themes' => [
        'default' => [
            'primary' => '#1e3a5f',
            'accent' => '#c2410c',
            'text' => '#525252',
            'font' => 'Helvetica, Arial, sans-serif',

            'attributes' => [
                //
            ],
        ],
    ],

];
