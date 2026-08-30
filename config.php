<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Theme Config
    |--------------------------------------------------------------------------
    |
    | orbita 1.3.2 — glass panel over a living constellation.
    | No motion sensors: nothing ever asks for permission.
    |
    */

    // The glass panel and thin-line buttons are not compatible with the Button Editor.
    'allow_custom_buttons' => 'false',

    'open_links_in_same_tab' => 'false',

    // The theme provides its own button styling and animated background.
    'use_default_buttons' => 'false',
    'allow_custom_background' => 'false',

    'enable_dynamic_contrast' => 'false',

    /*
    |--------------------------------------------------------------------------
    | Custom Code
    |--------------------------------------------------------------------------
    |
    | 'custom-head' loads the webfonts.
    | 'custom-body-end' injects the animated constellation canvas and the
    | tap-to-shockwave interaction. It reads its settings from the CSS
    | variables declared at the top of skeleton-auto.css.
    |
    */

    'enable_custom_code' => 'true',

    'enable_custom_head'     => 'true',
    'enable_custom_body'     => 'false',
    'enable_custom_body_end' => 'true',


    /*
    |--------------------------------------------------------------------------
    | Custom Icons
    |--------------------------------------------------------------------------
    |
    | Stock LinkStack icons are used, desaturated to near-white through a
    | CSS filter on '.icon' (see brands.css).
    |
    */

    'use_custom_icons' => 'false',

    'custom_icon_extension' => '.svg',

];
