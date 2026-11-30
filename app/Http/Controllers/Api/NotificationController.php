<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendNotificationRequest;
use App\Messaging\NotificationDispatcher;
use App\Messaging\OutboundMessage;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    /**
     * Estado de un mensaje de la instancia autenticada (otra instancia: 404).
     */
    public function show(\Illuminate\Http\Request $request, int $notification): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user();
        $n = $tenant->notifications()->findOrFail($notification);

        return response()->json([
            'id' => $n->id,
            'status' => $n->status,
            'error' => $n->error,
            'referencia' => $n->reference,
        ]);
    }

    /**
     * Envía una notificación de WhatsApp para el tenant autenticado.
     */
    public function store(SendNotificationRequest $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user();

        $reference = $request->input('referencia');

        $message = match ($request->input('type')) {
            'template' => OutboundMessage::template(
                to: $request->input('to'),
                name: $request->input('template'),
                language: $request->input('language', 'es'),
                params: $request->input('params', []),
                reference: $reference,
            ),
            'audio' => OutboundMessage::audio(
                to: $request->input('to'),
                mediaUrl: $request->input('media_url'),
                reference: $reference,
            ),
            default => OutboundMessage::text(
                to: $request->input('to'),
                body: $request->input('text'),
                reference: $reference,
            ),
        };

        $notification = $this->dispatcher->queue($tenant, $message);

        // El envío ocurre en segundo plano; devolvemos 202 (aceptado).
        // El estado final se puede consultar luego o vía webhook.
        return response()->json([
            'id' => $notification->id,
            'status' => $notification->status, // queued
            'referencia' => $notification->reference,
        ], 202);
    }
}
