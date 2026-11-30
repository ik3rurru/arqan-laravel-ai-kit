<?php

return [

    /*
    | The driver that turns text into vectors: "mistral", "fake", or any driver
    | registered with AiKitManager::extend(). "fake" needs no network or key,
    | but it only measures shared wording, not meaning.
    */
    'driver' => env('AI_KIT_DRIVER', 'mistral'),

    /*
    | Vector size. It must match what the driver returns, and it is fixed in the
    | database once the migrations have run.
    */
    'dimensions' => 1024,

    /*
    | Longer texts are cut at this many characters, so that a single record
    | cannot exceed the provider's input limit.
    */
    'max_text_length' => 20_000,

    /*
    | How much goes into each request to the provider. A batch closes as soon
    | as it reaches either limit.
    */
    'batch' => [
        'texts' => 64,
        'characters' => 40_000,
    ],

    'mistral' => [
        'key' => env('AI_KIT_MISTRAL_KEY'),
        'model' => 'mistral-embed',
        'timeout' => 30,
    ],

];
