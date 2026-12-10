<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

final class LocalTime
{
    public static function display(?\DateTimeInterface $date, string $format = 'd.m.Y H:i'): string
    {
        return $date === null ? '' : CarbonImmutable::instance($date)->setTimezone(config('adverts.timezone'))->format($format);
    }

    public static function dayStart(string $date): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', $date, config('adverts.timezone'))->utc();
    }
}
