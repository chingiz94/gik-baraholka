<?php

namespace App\Enums;

enum ServiceType: string
{
    case Top = 'top';
    case Urgent = 'urgent';
    case Badge = 'badge';

    public function label(): string
    {
        return match ($this) {
            self::Top => 'В топ',
            self::Urgent => 'Срочно',
            self::Badge => 'Редкость',
        };
    }

    /** @return array{days: int, price: string} */
    public function tariff(): array
    {
        return config('adverts.tariffs.'.$this->value);
    }
}
