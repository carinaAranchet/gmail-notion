<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GmailTaskLink;
use App\Services\MailSectorResolver;
use App\Services\NotionService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GmailToNotionTaskController extends Controller
{
    public function store(Request $request, MailSectorResolver $resolver, NotionService $notion)
    {
        // 1) Seguridad simple por API KEY (recomendado)
        $apiKey = env('GMAIL_NOTION_API_KEY');
        if ($apiKey && $request->header('X-API-KEY') !== $apiKey) {
            return response()->json([
                'ok' => false,
                'message' => 'No autorizado.',
            ], 401);
        }

        // 2) Validación de entrada (lo que va a mandar la extensión)
        $data = $request->validate([
            'gmail_url'   => ['required', 'string', 'max:2000'],
            'subject'     => ['required', 'string', 'max:500'],
            'from_email'  => ['nullable', 'string', 'max:320'],
            'from_name'   => ['nullable', 'string', 'max:200'],
            'snippet'     => ['nullable', 'string', 'max:2000'],
            'entity'      => ['nullable', 'string', 'max:60'], // ej: "COMEI", "CAJA", etc.
        ]);

        // 3) Anti-duplicado (si ya creaste tarea para ese mail)
        $existing = GmailTaskLink::where('gmail_url', $data['gmail_url'])->first();
        if ($existing && $existing->notion_page_id) {
            return response()->json([
                'ok' => true,
                'message' => 'Ya existía una tarea vinculada a este mail.',
                'notion_page_id' => $existing->notion_page_id,
            ], 200);
        }

        // 4) Resolver "Solicitante" por tabla de referencia (email→sector)
        // Si no hay match, mandamos a "Revisar" (asegurate que exista como opción en Notion)
        $solicitante = $resolver->resolve($data['from_email']) ?? 'Revisar';

        // 5) Armar descripción (en Notion va a la columna "Descripción")
        $remitente = $data['from_name'] ?: ($data['from_email'] ?: 'N/D');

        $descripcion = "Remitente: {$remitente}\n"
                     . "Email: " . ($data['from_email'] ?? 'N/D') . "\n"
                     . "Gmail: {$data['gmail_url']}\n\n"
                     . ($data['snippet'] ?? '');

        // 6) Crear en Notion
        $result = $notion->createTask([
            'title' => $data['subject'],
            'entity' => $data['entity'] ?? null,
            'date' => now()->toDateString(),
            'requester' => $solicitante,
            'status' => 'Por hacer',
            'description' => Str::limit($descripcion, 1800),
        ]);

        if (!$result['ok']) {
            return response()->json([
                'ok' => false,
                'message' => 'Error creando la tarea en Notion.',
                'notion' => $result,
            ], 422);
        }

        // 7) Guardar vínculo para evitar duplicados
        GmailTaskLink::updateOrCreate(
            ['gmail_url' => $data['gmail_url']],
            ['notion_page_id' => $result['page_id']]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Tarea creada en Notion.',
            'notion_page_id' => $result['page_id'],
            'notion_url' => $result['url'],
            'solicitante' => $solicitante,
        ], 201);
    }
}
