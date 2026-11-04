<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application. Just store away!
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been set up for each driver as an example of the required values.
    |
    | Supported Drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            // Fotos, imagens do estoque, banners e logo. No computador ficam em
            // storage/app/public e aparecem pelo link public/storage
            // (`php artisan storage:link`). Hospedagens sem terminal nem link
            // simbólico (InfinityFree) usam UPLOADS_NA_PASTA_PUBLICA=true: os
            // arquivos são gravados direto em <pasta pública>/storage, o mesmo
            // endereço que asset('storage/...') já usa.
            'root' => env('UPLOADS_NA_PASTA_PUBLICA', false)
                ? public_path('storage')
                : storage_path('app/public'),
            // Valor padrão do Laravel (env('APP_URL').'/storage') — de propósito
            // sem usar asset() aqui: arquivos de config são carregados também
            // em comandos artisan/tinker, onde ainda não existe uma requisição
            // HTTP real, e asset() derruba o comando nesse caso ("Argument #2
            // ($request) must be of type Request, null given"). A URL correta
            // (com a subpasta /tcc-projeto/public do XAMPP) é montada com
            // asset() só onde é realmente usada, em Cliente::getFotoUrlAttribute()
            // — lá sim sempre existe uma requisição real por trás.
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
