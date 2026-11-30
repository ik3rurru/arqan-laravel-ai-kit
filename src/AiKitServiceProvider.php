<?php

namespace Arqan\AiKit;

use Arqan\AiKit\Console\IndexCommand;
use Arqan\AiKit\Contracts\EmbeddingProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AiKitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai-kit.php', 'ai-kit');

        $this->app->singleton(AiKitManager::class);
        $this->app->bind(EmbeddingProvider::class, fn (Application $app) => $app->make(AiKitManager::class)->driver());
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/ai-kit.php' => config_path('ai-kit.php')], 'ai-kit-config');
        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'ai-kit-migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([IndexCommand::class]);
        }
    }
}
