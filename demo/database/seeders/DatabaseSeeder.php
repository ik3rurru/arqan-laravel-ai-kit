<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Note;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Invented data only, the same on every run. Without model events, so that the notes
 * are indexed afterwards, in batches, by ai-kit:index.
 *
 * The notes never say "enfadado" (angry): they express it in other words, which is
 * what keyword search cannot find.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const FIRST = ['Norvela', 'Tilmar', 'Quensa', 'Dorvia', 'Belmora', 'Zarpel'];

    private const SECOND = ['Logística', 'Alimentación', 'Textil', 'Ingeniería', 'Sanitaria'];

    private const DEALS = ['Renovación anual', 'Ampliación de licencias', 'Proyecto de integración', 'Plan de formación'];

    private const WHO = ['El responsable de compras', 'El gerente', 'El director financiero', 'El jefe de almacén', 'El coordinador de proyecto', 'El equipo técnico'];

    private const WHAT = [
        // Complaints
        'está muy molesto con los retrasos de las dos últimas entregas.',
        'presenta una queja formal por el trato recibido en soporte.',
        'se declara insatisfecho con el servicio de este trimestre.',
        'dice que está harto de repetir la misma incidencia.',
        'expresa su decepción: el pedido llegó incompleto y nadie avisó.',
        'amenaza con irse a la competencia si no hay una solución esta semana.',
        // Renewals
        'confirma que quiere renovar un año más en las mismas condiciones.',
        'pide adelantar la firma de la renovación a este mes.',
        'duda si prorrogar el contrato y pide una semana para decidir.',
        // Prices
        'pregunta si hay descuento por volumen.',
        'considera que la tarifa nueva es demasiado elevada.',
        'solicita un presupuesto desglosado antes de seguir.',
        // Satisfaction
        'felicita al equipo por la rapidez de la puesta en marcha.',
        'está encantado con los informes nuevos y los recomienda.',
        // Support and technical
        'no consigue acceder a la plataforma desde el lunes.',
        'necesita conectar la facturación con su programa de contabilidad.',
        'comunica un error al exportar los listados a Excel.',
        // Training and meetings
        'pide una sesión de formación para cuatro personas nuevas.',
        'propone una reunión para revisar los objetivos del semestre.',
        'quiere ver una demostración del módulo de inventario.',
    ];

    private const NEXT = ['Llamar el jueves.', 'Queda pendiente de respuesta.', 'Enviar un resumen por correo.', 'Avisar al comercial de la cuenta.', 'Revisar en la próxima reunión.'];

    public function run(): void
    {
        if (Customer::exists()) {
            return;
        }

        $customers = [];

        foreach (self::FIRST as $first) {
            foreach (self::SECOND as $second) {
                $customer = Customer::create(['name' => "{$first} {$second}"]);
                $opportunities = [];

                foreach ([0, 1] as $i) {
                    $opportunities[] = $customer->opportunities()->create([
                        'name' => self::DEALS[(count($customers) + $i) % count(self::DEALS)],
                    ]);
                }

                $customers[] = [$customer, $opportunities];
            }
        }

        // 300 different notes: 20 subjects × 15 combinations of person and next step.
        for ($i = 0; $i < 300; $i++) {
            [$customer, $opportunities] = $customers[($i * 7) % count($customers)];
            $round = intdiv($i, count(self::WHAT));

            Note::create([
                'customer_id' => $customer->id,
                // One note in three belongs to the customer only.
                'opportunity_id' => $i % 3 === 0 ? null : $opportunities[$i % 2]->id,
                'body' => implode(' ', [
                    self::WHO[$round % count(self::WHO)],
                    self::WHAT[$i % count(self::WHAT)],
                    self::NEXT[$round % count(self::NEXT)],
                ]),
            ]);
        }
    }
}
