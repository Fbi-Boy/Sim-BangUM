<?php

namespace App\Support;

use App\Models\Room;
use App\Models\RoomBooking;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Garis waktu pemakaian ruangan dalam satu hari, dikelompokkan menurut tipe ruangan. */
class RoomTimeline
{
    public const OPEN_HOUR = 7;

    public const CLOSE_HOUR = 21;

    private const SHOWN_STATUSES = ['submitted', 'completed', ...RoomBooking::HOLDING_STATUSES];

    /** Lebar terkecil satu booking (menit), supaya yang sangat singkat tetap bisa diklik. */
    private const MIN_MINUTES = 30;

    /** @var Collection<int, array{room: Room, lanes: int, bars: list<array<string, mixed>>}> */
    public readonly Collection $rows;

    public function __construct(public readonly CarbonInterface $day)
    {
        $bookings = RoomBooking::with('requester')->whereIn('status', self::SHOWN_STATUSES)
            ->overlapping($day, $day->copy()->addDay())->orderBy('starts_at')->orderBy('id')->get()->groupBy('room_id');

        $this->rows = Room::where('status', '!=', 'retired')->get()->sortBy('name', SORT_NATURAL)->values()
            ->map(fn (Room $room) => ['room' => $room] + $this->lanes($bookings->get($room->id, collect())));
    }

    /**
     * Ruangan per tipe, urut seperti Room::TYPE_LABELS.
     *
     * @param  string  $show  semua, terpakai, atau kosong
     * @return Collection<string, Collection<int, array<string, mixed>>>
     */
    public function groups(string $show): Collection
    {
        $byType = $this->rows
            ->when($show === 'terpakai', fn ($rows) => $rows->filter(fn (array $row) => $row['bars'] !== []))
            ->when($show === 'kosong', fn ($rows) => $rows->filter(fn (array $row) => $row['bars'] === []))
            ->groupBy(fn (array $row) => isset(Room::TYPE_LABELS[$row['room']->room_type]) ? $row['room']->room_type : 'other');

        return collect(Room::TYPE_LABELS)->keys()->filter(fn (string $type) => $byType->has($type))->mapWithKeys(fn (string $type) => [$type => $byType[$type]]);
    }

    /** @return Collection<int, RoomBooking> */
    public function bookings(): Collection
    {
        return $this->rows->flatMap(fn (array $row) => array_column($row['bars'], 'booking'));
    }

    /** Menit sejak jam buka, dibatasi di dalam garis waktu. */
    public function minute(CarbonInterface $time): int
    {
        $open = $this->day->copy()->setTime(self::OPEN_HOUR, 0);

        return (int) max(0, min(self::minutes(), $open->diffInMinutes($time, false)));
    }

    public static function minutes(): int
    {
        return (self::CLOSE_HOUR - self::OPEN_HOUR) * 60;
    }

    /**
     * Booking yang jamnya bertumpuk (misalnya dua pengajuan yang belum diputuskan) diberi baris sendiri supaya tidak saling menutupi.
     *
     * @param  Collection<int, RoomBooking>  $bookings
     * @return array{lanes: int, bars: list<array{booking: RoomBooking, start: int, end: int, lane: int}>}
     */
    private function lanes(Collection $bookings): array
    {
        $ends = [];
        $bars = [];
        foreach ($bookings as $booking) {
            $start = min($this->minute($booking->starts_at), self::minutes() - self::MIN_MINUTES);
            $end = max($this->minute($booking->ends_at), $start + self::MIN_MINUTES);
            $lane = 0;
            while (($ends[$lane] ?? 0) > $start) {
                $lane++;
            }
            $ends[$lane] = $end;
            $bars[] = compact('booking', 'start', 'end', 'lane');
        }

        return ['lanes' => max(1, count($ends)), 'bars' => $bars];
    }
}
