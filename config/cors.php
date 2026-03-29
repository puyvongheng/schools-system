<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => [
        'api/*', 
        'sanctum/csrf-cookie',

        
        // 'login',       // បន្ថែមនេះ
        // 'logout',      // បន្ថែមនេះ
        // 'register',    // បន្ថែមនេះ
        // '*',



],
// សម្រាប់តេស្តបងដាក់ '*' ប៉ុន្តែពេល Production គួរដាក់ Domain App បង
   // 'allowed_origins' => ['*'],
    // ត្រូវតែដូរទៅជា true ដើម្បីឱ្យ Login ជាប់លើ Mobile
  //  'supports_credentials' => true,





    'allowed_methods' => ['*'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
