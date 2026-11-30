<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Arqan\AiKit\Exceptions\ProviderException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController
{
    public function __invoke(Request $request): Response
    {
        $text = trim($request->validate(['q' => ['nullable', 'string', 'max:200']])['q'] ?? '');
        $keyword = $semantic = [];
        $error = null;

        if ($text !== '') {
            $keyword = Note::keywordSearch($text)->latest('id')->take(8)->with('customer', 'opportunity')->get();

            try {
                $semantic = Note::semanticSearch($text)->take(8)->with('customer', 'opportunity')->get();
            } catch (ProviderException $exception) {
                report($exception);
                $error = 'La búsqueda semántica no está disponible ahora mismo.';
            }
        }

        return Inertia::render('Search', [
            'q' => $text,
            'keyword' => collect($keyword)->map($this->present(...)),
            'semantic' => collect($semantic)->map($this->present(...)),
            'error' => $error,
        ]);
    }

    private function present(Note $note): array
    {
        return [
            'id' => $note->id,
            'body' => $note->body,
            'similarity' => $note->similarity,
            'customer' => ['name' => $note->customer->name, 'url' => route('customers.show', $note->customer, false)],
            'opportunity' => $note->opportunity
                ? ['name' => $note->opportunity->name, 'url' => route('opportunities.show', $note->opportunity, false)]
                : null,
        ];
    }
}
