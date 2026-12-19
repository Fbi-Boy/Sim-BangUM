<?php

namespace App\Support;

use App\Models\OfficialTravelParticipant;
use App\Models\OfficialTravelRequest;
use Carbon\CarbonInterface;

/** Biaya perjalanan dinas per orang menurut standar harga satuan kabupaten (config/travel.php). */
class TravelCost
{
    const COMPONENTS = ['daily' => 'Uang harian', 'transport' => 'Transport', 'lodging' => 'Penginapan', 'representation' => 'Representasi'];

    const LODGING_LABELS = ['hotel' => 'Hotel', 'shared' => 'Sekamar dengan peserta lain', 'allowance' => 'Tanpa hotel (30% tarif)', 'none' => 'Tidak menginap'];

    /**
     * Tarif satuan untuk satu tingkat jabatan pada perjalanan ini.
     *
     * @return array{daily: float, lodging: float, representation: float, local_transport: float}
     */
    public static function rates(OfficialTravelRequest $travel, string $tier): array
    {
        [, $homeDaily, $hotelColumn, $outside, $inside, $getsLocalTransport] = config("travel.tiers.{$tier}");
        [$daily, $training, $hotels] = config('travel.provinces')[$travel->province];
        $isLocal = $travel->scope === 'local';
        $isShort = $travel->isShort();

        return [
            'daily' => (float) match (true) {
                $isShort => 0,
                $travel->purpose_type === 'training' => $training,
                $isLocal => 0,
                $travel->province === config('travel.home_province') => $homeDaily,
                default => $daily,
            },
            'lodging' => (float) ($isLocal ? 0 : $hotels[$hotelColumn]),
            'representation' => (float) ($isShort || $travel->purpose_type === 'training' ? 0 : ($isLocal ? $inside : $outside)),
            'local_transport' => (float) ($isLocal && $getsLocalTransport && $travel->transport_mode !== 'dinas' ? config('travel.local_transport') : 0),
        ];
    }

    /**
     * Rencana biaya satu peserta.
     *
     * @return array{daily_amount: float, transport_amount: float, lodging_amount: float, representation_amount: float}
     */
    public static function plan(OfficialTravelRequest $travel, string $tier, string $lodgingMode, float $transport): array
    {
        $rates = self::rates($travel, $tier);
        $days = $travel->days();

        return [
            'daily_amount' => $rates['daily'] * $days,
            'transport_amount' => $travel->scope === 'local' ? $rates['local_transport'] * $days : $transport,
            'lodging_amount' => self::lodging($rates['lodging'], $lodgingMode, $travel->nights()),
            'representation_amount' => $rates['representation'] * $days,
        ];
    }

    /**
     * Biaya yang benar-benar dipakai. Uang harian dan representasi lumpsum mengikuti jumlah hari, transport dan hotel sesuai bukti.
     *
     * @return array{daily_used: float, transport_used: float, lodging_used: float, representation_used: float}
     */
    public static function actual(OfficialTravelRequest $travel, OfficialTravelParticipant $person, CarbonInterface $returnedAt, float $transport, float $lodging): array
    {
        if (! $person->tier) {
            return ['daily_used' => 0, 'transport_used' => $transport, 'lodging_used' => 0, 'representation_used' => 0];
        }
        $actual = $travel->replicate()->forceFill(['return_at' => $returnedAt]);
        $plan = self::plan($actual, $person->tier, $person->lodging_mode, $transport);

        return [
            'daily_used' => $plan['daily_amount'],
            'transport_used' => $plan['transport_amount'],
            'lodging_used' => $person->lodging_mode === 'hotel' ? $lodging : $plan['lodging_amount'],
            'representation_used' => $plan['representation_amount'],
        ];
    }

    private static function lodging(float $rate, string $mode, int $nights): float
    {
        return match ($mode) {
            'hotel' => $rate * $nights,
            'allowance' => round($rate * config('travel.no_hotel_share')) * $nights,
            default => 0.0,
        };
    }
}
