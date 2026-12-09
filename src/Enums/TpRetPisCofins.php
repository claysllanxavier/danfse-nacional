<?php

namespace DanfseNacional\Enums;

/** Rótulos do campo retenção de PIS/COFINS/CSLL (tpRetPisCofins). */
enum TpRetPisCofins: int
{
    case NAO_RETIDOS = 0;
    case PIS_COFINS_RETIDO = 1;
    case PIS_COFINS_NAO_RETIDO = 2;
    case TODOS_RETIDOS = 3;
    case PIS_COFINS_RETIDOS = 4;
    case PIS_RETIDO = 5;
    case COFINS_RETIDO = 6;
    case CSLL_RETIDA_SEM_PIS = 7;
    case CSLL_RETIDO = 8;
    case PIS_CSLL_RETIDOS = 9;

    public function label(): string
    {
        return match ($this) {
            self::NAO_RETIDOS => 'PIS/COFINS/CSLL Não Retidos',
            self::PIS_COFINS_RETIDO => 'PIS/COFINS Retido',
            self::PIS_COFINS_NAO_RETIDO => 'PIS/COFINS Não Retido',
            self::TODOS_RETIDOS => 'PIS/COFINS/CSLL Retidos',
            self::PIS_COFINS_RETIDOS => 'PIS/COFINS Retidos, CSLL Não Retido',
            self::PIS_RETIDO => 'PIS Retido, COFINS/CSLL Não Retido',
            self::COFINS_RETIDO => 'COFINS Retido, PIS/CSLL Não Retido',
            self::CSLL_RETIDA_SEM_PIS => 'PIS Não Retido, COFINS/CSLL Retidos',
            self::CSLL_RETIDO => 'PIS/COFINS Não Retidos, CSLL Retido',
            self::PIS_CSLL_RETIDOS => 'COFINS Não Retido, PIS/CSLL Retidos',
        };
    }

    public static function labelFor(string $value): string
    {
        $case = $value === '' ? null : self::tryFrom((int) $value);
        return $case ? $case->label() : '-';
    }
}
