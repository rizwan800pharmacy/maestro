<?php

namespace App\Services;

use App\Models\CarRental;
use App\Models\RentalVehicle;
use Illuminate\Support\Facades\DB;

class RentalHoldService {
    public function durationMinutes(): int {
        $value = \App\Models\PlatformSetting::where('group', 'rental')->where('key', 'holds')->first()?->value;
        return max(1, min(10080, (int) ($value['minutes'] ?? config('rental.hold_minutes'))));
    }
    // Call only while holding the corresponding vehicle lock.
    public function expireForLockedVehicle(int $vehicleId): int {
        return CarRental::where('rental_vehicle_id', $vehicleId)
            ->where('status', 'requested')->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now())->update(['status' => 'expired']);
    }

    public function expireDue(): int {
        $ids = CarRental::where('status', 'requested')->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now())->distinct()->pluck('rental_vehicle_id');
        $count = 0;
        foreach ($ids as $id) {
            $count += DB::transaction(function () use ($id) {
                $vehicle = RentalVehicle::whereKey($id)->lockForUpdate()->first();
                return $vehicle ? $this->expireForLockedVehicle($vehicle->id) : 0;
            });
        }
        return $count;
    }
}
