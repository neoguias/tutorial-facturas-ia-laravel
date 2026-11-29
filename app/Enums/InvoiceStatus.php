<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Review = 'review';
    case Saved = 'saved';

    public function label(): string
    {
        return match ($this) {
            self::Review => 'Por revisar',
            self::Saved => 'Guardada',
        };
    }
}
