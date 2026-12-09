<?php

namespace DanfseNacional\Enums;

/** Rótulos do campo ambiente gerador da NFS-e (ambGer). */
enum AmbienteGerador: int
{
    case PREFEITURA = 1;
    case SISTEMA_NACIONAL = 2;

    public function label(): string
    {
        return match ($this) {
            self::PREFEITURA => 'Prefeitura',
            self::SISTEMA_NACIONAL => 'Sistema Nacional NFS-e',
        };
    }

    public static function labelFor(string $value): string
    {
        $case = $value === '' ? null : self::tryFrom((int) $value);
        return $case ? $case->label() : '-';
    }
}
