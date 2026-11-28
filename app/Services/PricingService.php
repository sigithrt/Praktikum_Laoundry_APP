<?php

namespace App\Services;

use App\Models\BranchServicePrice;
use App\Models\Service;
use Carbon\Carbon;

class PricingService
{
    /**
     * Dapatkan harga efektif layanan untuk cabang tertentu pada tanggal tertentu.
     * Aturan: Harga cabang yang aktif dan berlaku (effective_from <= date <= effective_until)
     * menimpa base_price. Jika tidak ada / sudah kedaluwarsa / belum berlaku, gunakan base_price.
     *
     * @param int $branchId
     * @param int $serviceId
     * @param string|Carbon|null $date
     * @return int
     */
    public function priceFor(int $branchId, int $serviceId, string|Carbon|null $date = null): int
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : now()->toDateString();

        $branchPrice = BranchServicePrice::where('branch_id', $branchId)
            ->where('service_id', $serviceId)
            ->where('is_active', true)
            ->where('effective_from', '<=', $targetDate)
            ->where(function ($query) use ($targetDate) {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $targetDate);
            })
            ->orderBy('effective_from', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        if ($branchPrice !== null) {
            return (int) $branchPrice->price;
        }

        $service = Service::findOrFail($serviceId);

        return (int) $service->base_price;
    }

    /**
     * Dapatkan snapshot data layanan beserta harga efektif cabang.
     */
    public function getServiceSnapshot(int $branchId, int $serviceId, string|Carbon|null $date = null): array
    {
        $service = Service::with('category')->findOrFail($serviceId);
        $effectivePrice = $this->priceFor($branchId, $serviceId, $date);

        return [
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'category_name_snapshot' => $service->category?->name,
            'unit_snapshot' => $service->unit,
            'unit_price' => $effectivePrice,
            'minimum_quantity' => (float) $service->minimum_quantity,
            'quantity_step' => (float) $service->quantity_step,
            'estimated_hours' => $service->estimated_hours,
        ];
    }
}
