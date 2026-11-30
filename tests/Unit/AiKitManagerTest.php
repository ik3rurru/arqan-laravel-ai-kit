<?php

namespace Arqan\AiKit\Tests\Unit;

use Arqan\AiKit\AiKitManager;
use Arqan\AiKit\AiKitServiceProvider;
use Arqan\AiKit\Contracts\EmbeddingProvider;
use Arqan\AiKit\Providers\FakeEmbeddingProvider;
use Arqan\AiKit\Providers\MistralEmbeddingProvider;
use Arqan\AiKit\Tests\TestCase;
use Illuminate\Support\ServiceProvider;

class AiKitManagerTest extends TestCase
{
    public function test_the_config_chooses_the_driver(): void
    {
        $this->assertInstanceOf(FakeEmbeddingProvider::class, $this->app->make(EmbeddingProvider::class));

        config(['ai-kit.driver' => 'mistral']);

        $this->assertInstanceOf(MistralEmbeddingProvider::class, $this->app->make(EmbeddingProvider::class));
    }

    public function test_the_package_defaults_to_mistral_and_not_to_fake_vectors(): void
    {
        $this->assertStringContainsString(
            "env('AI_KIT_DRIVER', 'mistral')",
            (string) file_get_contents(__DIR__.'/../../config/ai-kit.php'),
        );
    }

    public function test_an_app_can_register_its_own_driver(): void
    {
        $custom = new FakeEmbeddingProvider(8);
        $this->app->make(AiKitManager::class)->extend('custom', fn () => $custom);
        config(['ai-kit.driver' => 'custom']);

        $this->assertSame($custom, $this->app->make(EmbeddingProvider::class));
    }

    public function test_the_config_can_be_published(): void
    {
        $this->assertSame(
            [config_path('ai-kit.php')],
            array_values(ServiceProvider::pathsToPublish(AiKitServiceProvider::class, 'ai-kit-config')),
        );
    }
}
