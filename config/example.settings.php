<?php

// Init settings var
$settings = [];

$settings['site'] = [
    'docRoot' => '/wamp64/www/coppel-process/', //root directory of the project
    'webRoot' => '/', //web root directory of the project
    'httpServer' => 'https://nihal.test', //http server
];

$settings['storage'] = [
    'path' => $settings['site']['docRoot'] . 'storage/',
    'url' => $settings['site']['httpServer'] . $settings['site']['webRoot'] . 'storage/',
];

$settings['db'] = [
    'driver' => 'mysql',
    'host' => 'localhost', // your db host
    'database' => 'coppel_processes_mario', // your db name
    'port' => '3306', // your db port
    'username' => 'root', // your db username
    'password' => 'nihal', // your db password
    'log_file' => $settings['site']['docRoot'] . 'logs/db.log',
];

$settings['openai'] = [
    'log_file' => $settings['site']['docRoot'] . 'logs/openai.log',
    'apiKey' => getenv('CHATGPT_API_KEY'),
];

$settings['gemini'] = [
    'log_file' => $settings['site']['docRoot'] . 'logs/gemini.log',
    'apiKey' => getenv('GEMINI_API_KEY'),
];

$settings['aws'] = [
    'key' => getenv('AWS_ACCESS_KEY'),
    'secret' => getenv('AWS_SECRET_KEY'),
    'region' => 'us-east-1',
    'log_file' => $settings['site']['docRoot'] . 'logs/aws.log',
];

$settings['deepgram'] = [
    'apiKey' => getenv('DEEPGRAM_API_KEY')
];

$settings['speechace'] = [
    'apiKey' => getenv('SPEECHACE_API_KEY')
];

$settings['heygen'] = [
    'apiKey' => getenv('HEYGEN_API_KEY')
];

$settings['lang'] = [
    'code' => 'en-US',
    'awsVoiceId' => [
        'en-US' => ['m' => 'Matthew', 'f' => 'Joanna'],
        'es-MX' => ['m' => 'Andres', 'f' => 'Mia'],
    ],
    'sitepalEnabled' => true,
    'sitepalVoice' => [
        'en-US' => ['m' => ['3', '1', '2'], 'f' => ['3', '1', '3']],
        'es-MX' => ['m' => ['13', '2', '6'], 'f' => ['13', '2', '5']],
    ],
    'sitepalEmbedCode' => [
        'm' => 'AC_VHost_Embed(8738872,250,300,"",1,1,2771304,0,1,0,"U9tCtrleSCLKk7p03EgLVGdbWmZz1Nzq",0,0)',
        'f' => 'AC_VHost_Embed(8738872,250,300,"",1,1,2771305,0,1,0,"YXpSQPFndvYWqbbNaIZRceyi7OHmGddF",0,0)',
    ],
];

$settings['locale'] = [
    'translations_path' => $settings['site']['docRoot'] . 'resources/translations',
    'available' => ['en_US', 'es_MX'],
    'default' => 'en_US',
];

$settings['engine'] = 'openai'; // Default to 'openai', but can be changed to 'vectordb' and 'gemini'

$settings['timezone'] = [
    'offset' => '-06:00', // UTC offset, mexico city
    'name' => 'America/Mexico_City',
];

return $settings;
