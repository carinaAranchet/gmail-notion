<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class NotionService
{
    /**
     * Crea una tarea (page) en la database de Notion
     */
    public function createTask(array $data): array
    {
        $token = config('services.notion.token');
        $databaseId = config('services.notion.database_id');
        $version = config('services.notion.version', '2022-06-28');

        /*
         |--------------------------------------------------------------------------
         | PROPIEDADES BASE (OBLIGATORIAS)
         |--------------------------------------------------------------------------
         */

        $properties = [
            // Columna: Tarea (Title)
            'Tarea' => [
                'title' => [
                    [
                        'text' => [
                            'content' => $data['title'],
                        ],
                    ],
                ],
            ],

            // Columna: Fecha (Date)
            'Fecha' => [
                'date' => [
                    'start' => $data['date'] ?? now()->toDateString(),
                ],
            ],

            // Columna: Estado (Status)
            'Estado' => [
                'status' => [
                    'name' => $data['status'] ?? 'Por hacer',
                ],
            ],
        ];

        /*
         |--------------------------------------------------------------------------
         | PROPIEDADES OPCIONALES (SOLO SI VIENEN)
         |--------------------------------------------------------------------------
         */

        // Columna: Entidad (Select)
        if (!empty($data['entity'])) {
            $properties['Entidad'] = [
                'select' => [
                    'name' => $data['entity'],
                ],
            ];
        }

        // Columna: Solicitante (Select)
        if (!empty($data['requester'])) {
            $properties['Solicitante'] = [
                'select' => [
                    'name' => $data['requester'],
                ],
            ];
        }

        // Columna: Duración (Select)
        if (!empty($data['duration'])) {
            $properties['Duración'] = [
                'select' => [
                    'name' => $data['duration'],
                ],
            ];
        }

        // Columna: Qué se puede hacer? (Select)
        if (!empty($data['what_can_be_done'])) {
            $properties['Que se puede hacer?'] = [
                'select' => [
                    'name' => $data['what_can_be_done'],
                ],
            ];
        }

        // Columna: Descripción (Rich text)
        if (!empty($data['description'])) {
            $properties['Descripción'] = [
                'rich_text' => [
                    [
                        'text' => [
                            'content' => Str::limit($data['description'], 1800),
                        ],
                    ],
                ],
            ];
        }

        /*
         |--------------------------------------------------------------------------
         | REQUEST A NOTION
         |--------------------------------------------------------------------------
         */

        $payload = [
            'parent' => [
                'database_id' => $databaseId,
            ],
            'properties' => $properties,
        ];

        $response = Http::withToken($token)
            ->withHeaders([
                'Notion-Version' => $version,
                'Content-Type'   => 'application/json',
            ])
            ->post('https://api.notion.com/v1/pages', $payload);

        if (!$response->successful()) {
            return [
                'ok' => false,
                'status' => $response->status(),
                'error' => $response->json(),
            ];
        }

        return [
            'ok' => true,
            'page_id' => $response->json('id'),
            'url' => $response->json('url'),
        ];
    }
}
