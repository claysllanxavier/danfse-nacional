<?php

namespace DanfseNacional\Dto;

/**
 * Espelha o TCInfoCompl do schema. Com um parâmetro só o mapper trata o valor como escalar e recusa
 * o array quando o XML traz apenas docRef, idDocTec ou xPed, por isso todos os campos opcionais existem.
 */
readonly class InfoCompl
{
    public function __construct(
        public string $idDocTec = '',
        public string $docRef = '',
        public string $xPed = '',
        public ?ItemPedido $gItemPed = null,
        public string $xInfComp = '',
    ) {}
}
