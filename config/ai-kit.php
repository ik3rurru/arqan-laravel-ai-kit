<?php

return [

    /*
    | The driver that turns text into vectors: "mistral", "fake", or any driver
    | registered with AiKitManager::extend(). "fake" needs no network or key,
    | but it only measures shared wording, not meaning.
    */
    'driver' => env('AI_KIT_DRIVER', 'mistral'),

    /*
    | Vector size. It must match what the model returns (1024 for mistral-embed),
    | and the ai_kit_embeddings migration fixes it in the database.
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

    /*
    | The default URL is Mistral's global endpoint, which does not commit to a
    | location. To have requests processed in the EU, use
    | https://api.eu.mistral.ai/v1 (Mistral charges extra for it).
    */
    'mistral' => [
        'key' => env('AI_KIT_MISTRAL_KEY'),
        'url' => env('AI_KIT_MISTRAL_URL', 'https://api.mistral.ai/v1'),
        'model' => env('AI_KIT_MISTRAL_MODEL', 'mistral-embed'),
        'timeout' => 30,
    ],

];
