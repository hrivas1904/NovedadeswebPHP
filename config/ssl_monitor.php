<?php

return [

    'timeout' => 8,

    'dias_advertencia' => 30,

    'dias_critico' => 7,

    'allowed_domains' => array_filter(
        array_map(
            'trim',
            explode(',', env('SSL_MONITOR_ALLOWED_DOMAINS', ''))
        )
    ),

];
