<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderTrackingController extends Controller
{
    /**
     * @var array<string, array{label: string, tone: string}>
     */
    private const STATUS_PRESENTATION = [
        Order::STATUS_PENDING => ['label' => 'En attente', 'tone' => 'warning'],
        Order::STATUS_IN_PROGRESS => ['label' => 'En cours', 'tone' => 'info'],
        Order::STATUS_PREPARING => ['label' => 'En préparation', 'tone' => 'info'],
        Order::STATUS_DELIVERED => ['label' => 'Livrée', 'tone' => 'success'],
        Order::STATUS_COMPLETED => ['label' => 'Terminée', 'tone' => 'success'],
        Order::STATUS_CANCELLED => ['label' => 'Annulée', 'tone' => 'danger'],
    ];

    public function __invoke(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'reference' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $reference = Str::upper(trim($credentials['reference']));
        $providedPhone = $this->normalizePhone($credentials['phone']);

        $order = Order::query()
            ->with(['user', 'items'])
            ->where('reference', $reference)
            ->first();

        $storedPhone = $this->normalizePhone($order?->user?->phone);

        if ($order === null || $storedPhone === '' || ! hash_equals($storedPhone, $providedPhone)) {
            return response()->json([
                'message' => 'Aucune commande trouvée avec ces informations.',
            ], 404);
        }

        $status = self::STATUS_PRESENTATION[$order->statut] ?? [
            'label' => 'Statut indisponible',
            'tone' => 'info',
        ];

        return response()->json([
            'order' => [
                'reference' => $order->reference,
                'status' => [
                    'code' => $order->statut,
                    ...$status,
                ],
                'created_at' => $order->created_at?->toIso8601String(),
                'subtotal' => $order->sub_total,
                'discount_amount' => $order->discount_amount,
                'total' => $order->total,
                'items' => $order->items->map(fn (OrderItem $item): array => [
                    'name' => $item->name,
                    'unit' => $item->unit,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'line_total' => $item->line_total,
                ])->values(),
            ],
        ]);
    }

    private function normalizePhone(?string $phone): string
    {
        return preg_replace('/\D+/', '', $phone ?? '') ?? '';
    }
}
