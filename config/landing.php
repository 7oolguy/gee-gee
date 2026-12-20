<?php

/*
 * Contact details shown on the public landing page.
 * The bracketed defaults are placeholders until the brand provides the real values.
 */
return [
    'whatsapp' => env('LANDING_WHATSAPP', '[SEU NÚMERO]'),
    'whatsapp_url' => env('LANDING_WHATSAPP_URL', '#'),
    'instagram' => env('LANDING_INSTAGRAM', '[perfil.geegee]'),
    'instagram_url' => env('LANDING_INSTAGRAM_URL', '#'),
    'email' => env('LANDING_EMAIL', '[e-mail]'),
    'pickup_area' => env('LANDING_PICKUP_AREA', '[bairro]'),
];
