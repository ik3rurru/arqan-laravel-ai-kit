<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Opportunity;
use Inertia\Inertia;
use Inertia\Response;

class RecordController
{
    public function customer(Customer $customer): Response
    {
        return $this->render('Cliente', $customer);
    }

    public function opportunity(Opportunity $opportunity): Response
    {
        return $this->render('Oportunidad', $opportunity);
    }

    private function render(string $type, Customer|Opportunity $record): Response
    {
        return Inertia::render('Record', [
            'type' => $type,
            'name' => $record->name,
            'notes' => $record->notes()->latest('id')->get(['id', 'body']),
        ]);
    }
}
