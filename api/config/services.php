<?php

return [

    // Consulta pública de CNPJ (ESPECIFICACAO M2, D11). Fontes em ordem, separadas por vírgula
    // (`brasilapi`, `receitaws`); `falso` devolve dados fixos, sem rede.
    'consulta_cnpj' => [
        'provedor' => env('CONSULTA_CNPJ_PROVEDOR', 'brasilapi,receitaws'),
        'url' => env('CONSULTA_CNPJ_URL', 'https://brasilapi.com.br'),
        'url_receitaws' => env('CONSULTA_CNPJ_URL_RECEITAWS', 'https://receitaws.com.br'),
    ],

    // Localidades do IBGE: código do município quando a fonte do CNPJ não traz.
    'ibge' => [
        'url' => env('IBGE_URL', 'https://servicodados.ibge.gov.br'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
