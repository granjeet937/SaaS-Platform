<?php

namespace App\Support;

class ShiftCoverage
{
    public static function coveredMinutes(iterable $shifts): int
    {
        return array_sum(array_map(
            fn(array $interval) => $interval[1] - $interval[0],
            self::mergeIntervals(self::intervalsForShifts($shifts)),
        ));
    }

    public static function formatHours(int $minutes): string
    {
        $hours = number_format(round($minutes / 60, 1), 1, '.', '');

        return rtrim(rtrim($hours, '0'), '.');
    }

    public static function rangeLabel(iterable $shifts): ?string
    {
        $intervals = self::mergeIntervals(self::intervalsForShifts($shifts));
        if ($intervals === []) {
            return null;
        }

        if (count($intervals) === 1 && $intervals[0] === [0, 1440]) {
            return '24 hours';
        }

        $largestGap = -1;
        $rangeStart = 0;
        $rangeEnd = 0;
        $intervalCount = count($intervals);

        foreach ($intervals as $index => $interval) {
            $next = $intervals[($index + 1) % $intervalCount];
            $nextStart = $next[0] + ($index === $intervalCount - 1 ? 1440 : 0);
            $gap = $nextStart - $interval[1];

            if ($gap > $largestGap) {
                $largestGap = $gap;
                $rangeStart = $next[0];
                $rangeEnd = $interval[1] % 1440;
            }
        }

        return self::formatTime($rangeStart) . ' – ' . self::formatTime($rangeEnd);
    }

    public static function timelineTracks(iterable $shifts): array
    {
        $tracks = [];

        foreach ($shifts as $shift) {
            $segments = self::intervalsForShift($shift);
            if ($segments === []) {
                continue;
            }

            $item = ['shift' => $shift, 'segments' => $segments];
            $placed = false;

            foreach ($tracks as &$track) {
                $hasOverlap = false;

                foreach ($track as $trackedItem) {
                    if (self::intervalsOverlap($segments, $trackedItem['segments'])) {
                        $hasOverlap = true;
                        break;
                    }
                }

                if (!$hasOverlap) {
                    $track[] = $item;
                    $placed = true;
                    break;
                }
            }
            unset($track);

            if (!$placed) {
                $tracks[] = [$item];
            }
        }

        return $tracks;
    }

    private static function intervalsForShifts(iterable $shifts): array
    {
        $intervals = [];

        foreach ($shifts as $shift) {
            $shiftIntervals = self::intervalsForShift($shift);
            if ($shiftIntervals !== []) {
                array_push($intervals, ...$shiftIntervals);
            }
        }

        return $intervals;
    }

    private static function intervalsForShift(object $shift): array
    {
        $start = self::timeToMinutes($shift->start_time ?? null);
        $end = self::timeToMinutes($shift->end_time ?? null);

        if ($start === null || $end === null) {
            return [];
        }

        return $end > $start
            ? [[$start, $end]]
            : [[$start, 1440], [0, $end]];
    }

    private static function timeToMinutes(?string $time): ?int
    {
        if (!$time || !preg_match('/^(\d{1,2}):(\d{2})/', $time, $matches)) {
            return null;
        }

        $hour = (int) $matches[1];
        $minute = (int) $matches[2];
        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return $hour * 60 + $minute;
    }

    private static function mergeIntervals(array $intervals): array
    {
        usort($intervals, fn(array $a, array $b) => $a[0] <=> $b[0]);
        $merged = [];

        foreach ($intervals as $interval) {
            $lastIndex = count($merged) - 1;
            if ($lastIndex >= 0 && $interval[0] <= $merged[$lastIndex][1]) {
                $merged[$lastIndex][1] = max($merged[$lastIndex][1], $interval[1]);
            } else {
                $merged[] = $interval;
            }
        }

        return $merged;
    }

    private static function intervalsOverlap(array $a, array $b): bool
    {
        foreach ($a as [$aStart, $aEnd]) {
            foreach ($b as [$bStart, $bEnd]) {
                if ($aStart < $bEnd && $aEnd > $bStart) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function formatTime(int $minutes): string
    {
        $hour = intdiv($minutes, 60) % 24;
        $displayHour = $hour % 12 ?: 12;

        return sprintf('%d:%02d %s', $displayHour, $minutes % 60, $hour < 12 ? 'AM' : 'PM');
    }
}
