<?php
// Vzor konfigurace. Instalátor (install/) vytvoří skutečný soubor sám.
// Bezpečnější umístění: o složku výš než web, jako ../studenti-config.php
return [
    'db' => ['dsn' => 'mysql:host=localhost;dbname=studenti;charset=utf8mb4', 'user' => 'studenti', 'pass' => '***'],
    'secret' => 'nahodny-retezec-min-64-znaku',
    'openai_key' => '',        // sk-…
    'elevenlabs_key' => '',
    'debug' => false,
];
