<?php

namespace App\Services;

use App\Models\AcademicEvent;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AcademicCalendar
{
    public function month(Request $request): array
    {
        $value = $request->validate(['bulan' => ['nullable', 'date_format:Y-m']])['bulan'] ?? null;
        $month = $value
            ? CarbonImmutable::createFromFormat('!Y-m', $value, 'Asia/Jakarta')
            : CarbonImmutable::now('Asia/Jakarta')->startOfMonth();
        $end = $month->endOfMonth();
        $events = AcademicEvent::whereDate('starts_on', '<=', $end->toDateString())
            ->whereDate('ends_on', '>=', $month->toDateString())->orderBy('starts_on')->orderBy('title')->get();
        $first = $month->startOfWeek(CarbonImmutable::MONDAY);
        $last = $end->endOfWeek(CarbonImmutable::SUNDAY);
        $days = [];
        for ($day = $first; $day->lte($last); $day = $day->addDay()) {
            $date = $day->toDateString();
            $days[] = [
                'date' => $date,
                'day' => $day->day,
                'current' => $day->month === $month->month,
                'today' => $date === now('Asia/Jakarta')->toDateString(),
                'events' => $events->filter(fn (AcademicEvent $event): bool =>
                    $event->starts_on->toDateString() <= $date && $event->ends_on->toDateString() >= $date),
            ];
        }

        return compact('month', 'days', 'events');
    }
}
