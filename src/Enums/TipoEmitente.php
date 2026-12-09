<?php

namespace DanfseNacional\Enums;

/** Rótulos do campo emitente da DPS (tpEmit). */
enum TipoEmitente: int
{
    case PRESTADOR = 1;
    case TOMADOR = 2;
    case INTERMEDIARIO = 3;

    public function label(): string
    {
        return match ($this) {
            self::PRESTADOR => 'Prestador',
            self::TOMADOR => 'Tomador',
            self::INTERMEDIARIO => 'Intermediário',
        };
    }

    public static function labelFor(string $value): string
    {
        $case = $value === '' ? null : self::tryFrom((int) $value);
        return $case ? $case->label() : '-';
    }
}
