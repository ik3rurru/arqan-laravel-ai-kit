<?php

namespace Arqan\AiKit\Console;

use Arqan\AiKit\Concerns\HasEmbeddings;
use Arqan\AiKit\Exceptions\ProviderException;
use Arqan\AiKit\Models\Embedding;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class IndexCommand extends Command
{
    protected $signature = 'ai-kit:index {model : Class name of the model, such as "App\Models\Note"}';

    protected $description = 'Generate the missing or outdated embeddings of every record of a model';

    public function handle(): int
    {
        $class = $this->argument('model');

        if (! is_subclass_of($class, Model::class) || ! in_array(HasEmbeddings::class, class_uses_recursive($class), true)) {
            $this->components->error("{$class} is not an Eloquent model that uses the HasEmbeddings trait.");

            return self::FAILURE;
        }

        // Saving a record indexes it whatever the global scopes say, so bulk indexing does too.
        $query = $class::query()->withoutGlobalScopesExcept([SoftDeletingScope::class]);
        $bar = $this->output->createProgressBar($query->count());
        $generated = 0;

        try {
            $query->chunkById(config()->integer('ai-kit.batch.texts'), function (Collection $models) use ($bar, &$generated) {
                $generated += Embedding::sync($models);
                $bar->advance($models->count());
            });
        } catch (ProviderException $error) {
            $this->newLine(2);
            $this->components->error($error->getMessage().' Run the command again to continue where it stopped.');

            return self::FAILURE;
        }

        $bar->finish();
        $this->newLine(2);
        $this->components->info("{$generated} embeddings generated for {$class}.");

        return self::SUCCESS;
    }
}
