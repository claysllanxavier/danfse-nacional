<?php

namespace DanfseNacional\Enums;

/** Rótulos do campo imunidade do ISSQN (tpImunidade). */
enum TipoImunidade: int
{
    case NAO_INFORMADO = 0;
    case ENTES_FEDERADOS = 1;
    case TEMPLOS = 2;
    case PARTIDOS_E_ENTIDADES = 3;
    case LIVROS_E_PERIODICOS = 4;
    case FONOGRAMAS = 5;

    public function label(): string
    {
        return match ($this) {
            self::NAO_INFORMADO => 'Imunidade (tipo não informado na nota de origem)',
            self::ENTES_FEDERADOS => 'Patrimônio, renda ou serviços, uns dos outros',
            self::TEMPLOS => 'Templos de qualquer culto',
            self::PARTIDOS_E_ENTIDADES => 'Patrimônio, renda ou serviços dos partidos políticos, entidades sindicais, instituições de educação e de assistência social',
            self::LIVROS_E_PERIODICOS => 'Livros, jornais, periódicos e o papel destinado a sua impressão',
            self::FONOGRAMAS => 'Fonogramas e videofonogramas musicais produzidos no Brasil',
        };
    }

    public static function labelFor(string $value): string
    {
        $case = $value === '' ? null : self::tryFrom((int) $value);
        return $case ? $case->label() : '-';
    }
}
