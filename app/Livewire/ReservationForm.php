<?php

namespace App\Livewire;

use App\Enums\ReservationStatus;
use App\Enums\TableLocation;
use App\Models\DiningTable;
use App\Models\Reservation;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.customer')]
#[Title('Reservasi Meja')]
class ReservationForm extends Component
{
    public const MAX_DAYS_AHEAD = 30;

    public const OPEN_MINUTES = 8 * 60;

    public const CLOSE_MINUTES = 22 * 60;

    public string $name = '';

    public string $phone = '';

    public int $partySize = 2;

    public string $area = 'indoor';

    public string $date = '';

    public string $time = '';

    public string $notes = '';

    /** @var array<string, string>|null */
    public ?array $done = null;

    public function mount(): void
    {
        $this->date = now()->toDateString();
    }

    public function updatedPartySize(): void
    {
        $this->partySize = max(1, min($this->maxParty(), (int) $this->partySize));
    }

    public function incParty(): void
    {
        $this->partySize = min($this->maxParty(), $this->partySize + 1);
    }

    public function decParty(): void
    {
        $this->partySize = max(1, $this->partySize - 1);
    }

    protected function maxParty(): int
    {
        return (int) (DiningTable::where('is_active', true)->max('capacity') ?: 1);
    }

    protected function earliest(): CarbonInterface
    {
        $at = now()->addHour()->startOfMinute();
        $at->addMinutes((5 - $at->minute % 5) % 5);

        return $at;
    }

    protected function timeError(): ?string
    {
        if ($this->date === '' || ! preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $this->time)) {
            return 'Isi jam dengan format JJ:MM, misalnya 18:30.';
        }

        [$h, $m] = array_map('intval', explode(':', $this->time));
        $minutes = $h * 60 + $m;

        if ($minutes < self::OPEN_MINUTES || $minutes > self::CLOSE_MINUTES) {
            return 'Jam reservasi antara 08:00 dan 22:00.';
        }

        if ($m % 5 !== 0) {
            return 'Jam hanya bisa kelipatan 5 menit.';
        }

        if (Carbon::parse($this->date . ' ' . $this->time)->lt($this->earliest())) {
            return 'Minimal 1 jam sebelum kedatangan.';
        }

        return null;
    }

    /**
     *
     * @return array<string, string> free | full | small
     */
    protected function areaStatus(Carbon $start): array
    {
        $status = [];

        foreach (TableLocation::cases() as $location) {
            $hasSeats = DiningTable::query()
                ->where('is_active', true)
                ->where('location', $location->value)
                ->where('capacity', '>=', $this->partySize)
                ->exists();

            $status[$location->value] = ! $hasSeats
                ? 'small'
                : (Reservation::findTableFor($start, $this->partySize, $location->value) ? 'free' : 'full');
        }

        return $status;
    }

    /** @param array<string, string> $status */
    protected function areaProblem(array $status): string
    {
        $label = TableLocation::from($this->area)->getLabel();

        $free = collect($status)
            ->filter(fn ($s) => $s === 'free')
            ->keys()
            ->map(fn ($v) => TableLocation::from($v)->getLabel())
            ->all();

        $reason = $status[$this->area] === 'small'
            ? "Area {$label} tidak punya meja untuk {$this->partySize} orang."
            : "Area {$label} penuh di jam {$this->time}.";

        return $free === []
            ? $reason . ' Area lain juga penuh, coba jam lain.'
            : $reason . ' Masih tersedia: ' . implode(', ', $free) . '.';
    }

    protected function areaError(): ?string
    {
        if (! TableLocation::tryFrom($this->area)) {
            return 'Pilih area dulu.';
        }

        if ($this->timeError() !== null) {
            return null; // jam dilaporkan di kolom jam
        }

        $start = Carbon::parse($this->date . ' ' . $this->time);

        if (Reservation::findTableFor($start, $this->partySize, $this->area)) {
            return null;
        }

        return $this->areaProblem($this->areaStatus($start));
    }

    /**
     *
     * @return array<int, string>
     */
    protected function quickSlots(): array
    {
        if ($this->date === '' || ! TableLocation::tryFrom($this->area)) {
            return [];
        }

        $day = Carbon::parse($this->date)->startOfDay();
        $span = Reservation::DURATION_MINUTES;
        $earliest = $this->earliest();

        $tableIds = DiningTable::query()
            ->where('is_active', true)
            ->where('location', $this->area)
            ->where('capacity', '>=', max(1, $this->partySize))
            ->pluck('id');

        $reservations = Reservation::query()
            ->where('status', ReservationStatus::Confirmed->value)
            ->whereBetween('reserved_at', [
                $day->copy()->subMinutes($span),
                $day->copy()->endOfDay()->addMinutes($span),
            ])
            ->get(['dining_table_id', 'reserved_at']);

        $slots = [];

        for ($m = self::OPEN_MINUTES; $m <= self::CLOSE_MINUTES; $m += 30) {
            $start = $day->copy()->addMinutes($m);

            if ($start->lt($earliest)) {
                continue;
            }

            $hasFree = $tableIds->contains(function ($id) use ($reservations, $start, $span) {
                return ! $reservations->contains(
                    fn ($r) => $r->dining_table_id === $id
                        && $r->reserved_at->gt($start->copy()->subMinutes($span))
                        && $r->reserved_at->lt($start->copy()->addMinutes($span))
                );
            });

            if ($hasFree) {
                $slots[] = $start->format('H:i');
            }
        }

        return $slots;
    }

    public function submit(): void
    {
        $key = 'reservation:' . request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('name', 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.');

            return;
        }

        $this->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^[0-9+\s\-]{8,20}$/'],
            'partySize' => 'required|integer|min:1|max:' . $this->maxParty(),
            'area' => [
                'required',
                'in:' . implode(',', array_column(TableLocation::cases(), 'value')),
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($message = $this->areaError()) {
                        $fail($message);
                    }
                },
            ],
            'date' => [
                'required', 'date',
                'after_or_equal:today',
                'before_or_equal:' . now()->addDays(self::MAX_DAYS_AHEAD)->toDateString(),
            ],
            'time' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($message = $this->timeError()) {
                        $fail($message);
                    }
                },
            ],
            'notes' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Nama wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor telepon tidak valid.',
            'partySize.max' => 'Jumlah tamu melebihi kapasitas meja kami.',
            'area.required' => 'Pilih area dulu.',
            'area.in' => 'Pilih area dulu.',
            'date.after_or_equal' => 'Tanggal tidak boleh sudah lewat.',
            'date.before_or_equal' => 'Reservasi maksimal ' . self::MAX_DAYS_AHEAD . ' hari ke depan.',
            'time.required' => 'Isi jam kedatangan.',
        ]);

        RateLimiter::hit($key, 3600);

        $start = Carbon::parse($this->date . ' ' . $this->time);

        $reservation = DB::transaction(function () use ($start) {
            DiningTable::query()->where('is_active', true)->lockForUpdate()->get();

            $table = Reservation::findTableFor($start, $this->partySize, $this->area);

            if (! $table) {
                return null;
            }

            return Reservation::create([
                'dining_table_id' => $table->id,
                'customer_name' => $this->name,
                'customer_phone' => $this->phone,
                'party_size' => $this->partySize,
                'reserved_at' => $start,
                'status' => ReservationStatus::Confirmed,
                'notes' => $this->notes !== '' ? $this->notes : null,
            ])->load('diningTable');
        });

        if (! $reservation) {
            $this->addError('area', 'Maaf, area itu baru saja penuh di jam tersebut. Pilih area atau jam lain.');

            return;
        }

        $this->done = [
            'code' => $reservation->code,
            'name' => $reservation->customer_name,
            'area' => $reservation->diningTable->location->getLabel(),
            'table' => $reservation->diningTable->number,
            'date' => $reservation->reserved_at->locale('id')->translatedFormat('l, d F Y'),
            'time' => $reservation->reserved_at->format('H:i'),
            'size' => $reservation->party_size . ' orang',
        ];
    }

    public function startOver(): void
    {
        $this->reset(['name', 'phone', 'time', 'notes', 'done']);
        $this->partySize = 2;
        $this->area = 'indoor';
        $this->date = now()->toDateString();
    }

    public function render()
    {
        $days = [];

        for ($i = 0; $i <= self::MAX_DAYS_AHEAD; $i++) {
            $d = now()->addDays($i)->locale('id');

            $days[] = [
                'date' => $d->toDateString(),
                'weekday' => $i === 0 ? 'Hari ini' : ($i === 1 ? 'Besok' : $d->translatedFormat('D')),
                'day' => $d->format('d'),
                'month' => $d->translatedFormat('M'),
            ];
        }

        $typed = $this->time !== '';
        $timeError = $typed ? $this->timeError() : null;

        $areaStatus = null;

        if ($typed && $timeError === null) {
            $areaStatus = $this->areaStatus(Carbon::parse($this->date . ' ' . $this->time));
        }

        $allFull = $areaStatus !== null && ! in_array('free', $areaStatus, true);
        $selectedStatus = $areaStatus[$this->area] ?? null;

        $areas = collect(TableLocation::cases())->map(fn (TableLocation $l) => [
            'value' => $l->value,
            'label' => $l->getLabel(),
            'status' => $areaStatus[$l->value] ?? null,
        ])->all();

        return view('livewire.reservation-form', [
            'days' => $days,
            'areas' => $areas,
            'quickSlots' => $this->quickSlots(),
            'maxParty' => $this->maxParty(),
            'earliestTime' => $this->earliest(),
            'timeChecked' => $typed,
            'timeMessage' => $timeError ?? ($allFull ? 'Maaf, tidak ada meja kosong di jam itu. Coba jam lain.' : null),
            'selectedFree' => $selectedStatus === 'free',
            'areaMessage' => ($areaStatus !== null && ! $allFull && $selectedStatus !== 'free')
                ? $this->areaProblem($areaStatus)
                : null,
        ]);
    }
}
