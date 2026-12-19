<?php

namespace App\Actions;

use App\Models\Branch;
use App\Models\ItemStatusHistory;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OrderNumberService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    public function __construct(
        private OrderNumberService $orderNumberService,
        private PricingService $pricingService,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Buat order baru dalam satu DB transaction.
     * Harga dihitung sepenuhnya di server; input harga dari browser diabaikan.
     */
    public function execute(Branch $branch, User $creator, array $data): Order
    {
        return DB::transaction(function () use ($branch, $creator, $data) {
            $timezone = $branch->timezone ?? 'Asia/Makassar';
            $now = Carbon::now($timezone);

            // 1. Nomor nota dengan lockForUpdate (tidak boleh COUNT(*)+1)
            $orderNumber = $this->orderNumberService->generate($branch, $now->toDateString());

            $maxEstimatedHours = 0;
            $orderSubtotal = 0;
            $itemsToCreate = [];

            // 2. Hitung harga di server — tidak percaya input harga dari browser
            foreach ($data['items'] as $itemData) {
                $service = Service::where('id', $itemData['service_id'])
                    ->where('is_active', true)
                    ->first();

                if (! $service) {
                    throw new \InvalidArgumentException('Layanan tidak ditemukan atau sedang nonaktif.');
                }

                // Konversi kuantitas ke skala miligram/seperseribu integer agar terhindar dari galat float
                $qtyMillis = $this->toMillis($itemData['quantity']);
                $minQtyMillis = $this->toMillis($service->minimum_quantity);

                if ($qtyMillis <= 0) {
                    throw new \InvalidArgumentException(
                        "Kuantitas untuk layanan '{$service->name}' harus lebih dari 0."
                    );
                }

                if ($qtyMillis < $minQtyMillis) {
                    $minFormatted = rtrim(rtrim((string) $service->minimum_quantity, '0'), '.');
                    throw new \InvalidArgumentException(
                        "Kuantitas untuk layanan '{$service->name}' minimal {$minFormatted} {$service->unit}."
                    );
                }

                // Ambil harga efektif cabang atau base_price
                $unitPrice = $this->pricingService->priceFor(
                    $branch->id,
                    $service->id,
                    $now->toDateString()
                );

                // Hitung subtotal item (rupiah bulat) dengan aritmetika integer
                $itemSubtotal = intdiv(($unitPrice * $qtyMillis) + 500, 1000);
                $orderSubtotal += $itemSubtotal;

                if ($service->estimated_hours > $maxEstimatedHours) {
                    $maxEstimatedHours = (int) $service->estimated_hours;
                }

                // 3. Snapshot — perubahan master tidak mengubah order lama
                $itemsToCreate[] = [
                    'service_id'            => $service->id,
                    'service_name_snapshot' => $service->name,
                    'unit_snapshot'         => $service->unit,
                    'quantity'              => $this->formatMillis($qtyMillis),
                    'unit_price'            => $unitPrice,
                    'discount_amount'       => 0,
                    'additional_fee'        => 0,
                    'subtotal'              => $itemSubtotal,
                    'status'                => 'received',
                    'item_notes'            => $itemData['item_notes'] ?? null,
                ];
            }

            $discountAmount = max(0, (int) ($data['discount_amount'] ?? 0));
            $additionalFee = max(0, (int) ($data['additional_fee'] ?? 0));

            if ($discountAmount > $orderSubtotal) {
                throw new \InvalidArgumentException('Diskon tidak boleh melebihi subtotal order.');
            }

            $totalAmount = max(0, $orderSubtotal - $discountAmount + $additionalFee);

            // 4. Buat order
            $order = Order::create([
                'branch_id'               => $branch->id,
                'customer_id'             => $data['customer_id'],
                'order_number'            => $orderNumber,
                'received_at'             => $now,
                'estimated_completion_at' => $now->copy()->addHours($maxEstimatedHours ?: 24),
                'status'                  => 'received',
                'payment_status'          => 'unpaid',
                'subtotal'                => $orderSubtotal,
                'discount_amount'         => $discountAmount,
                'additional_fee'          => $additionalFee,
                'total_amount'            => $totalAmount,
                'paid_amount'             => 0,
                'notes'                   => $data['notes'] ?? null,
                'created_by'              => $creator->id,
            ]);

            // 5. Buat order items beserta histori status awal dalam transaksi yang sama
            $createdItems = $order->items()->createMany($itemsToCreate);

            foreach ($createdItems as $createdItem) {
                ItemStatusHistory::create([
                    'order_item_id' => $createdItem->id,
                    'from_status'   => null,
                    'to_status'     => 'received',
                    'note'          => 'Order diterima di kasir',
                    'changed_by'    => $creator->id,
                    'created_at'    => $now,
                ]);
            }

            if ($discountAmount > 0) {
                $this->auditLogger->log(
                    'order.discount_applied',
                    $order,
                    ['discount_amount' => 0],
                    [
                        'order_number'    => $order->order_number,
                        'subtotal'        => $orderSubtotal,
                        'discount_amount' => $discountAmount,
                        'total_amount'    => $totalAmount,
                    ],
                    $branch->id,
                    $creator
                );
            }

            return $order->load(['customer', 'items', 'creator', 'branch']);
        });
    }

    /**
     * Konversi nilai desimal (maks 3 desimal) menjadi integer seperseribu tanpa float.
     */
    private function toMillis(int|float|string $value): int
    {
        $str = trim((string) $value);

        if ($str === '' || ! is_numeric($str)) {
            return 0;
        }

        if (str_starts_with($str, '-')) {
            return -1;
        }

        [$intPart, $fracPart] = array_pad(explode('.', $str, 2), 2, '');
        $intPart = ltrim($intPart, '+');
        $intVal = (int) ($intPart === '' ? 0 : $intPart);
        $fracPadded = str_pad(substr($fracPart, 0, 3), 3, '0');

        return ($intVal * 1000) + (int) $fracPadded;
    }

    private function formatMillis(int $millis): string
    {
        $whole = intdiv($millis, 1000);
        $frac = str_pad((string) ($millis % 1000), 3, '0', STR_PAD_LEFT);

        return "{$whole}.{$frac}";
    }
}
