<?php

namespace DanfseNacional\Enums;

/** Rótulos do campo benefício municipal (tpBM). */
enum TipoBeneficioMunicipal: int
{
    case ISENCAO = 1;
    case REDUCAO_BC_PERCENTUAL = 2;
    case REDUCAO_BC_VALOR = 3;
    case ALIQUOTA_DIFERENCIADA = 4;

    public function label(): string
    {
        return match ($this) {
            self::ISENCAO => 'Isenção',
            self::REDUCAO_BC_PERCENTUAL => 'Redução da BC em %',
            self::REDUCAO_BC_VALOR => 'Redução da BC em R$',
            self::ALIQUOTA_DIFERENCIADA => 'Alíquota Diferenciada',
        };
    }

    public static function labelFor(string $value): string
    {
        $case = $value === '' ? null : self::tryFrom((int) $value);
        return $case ? $case->label() : '-';
    }
}
