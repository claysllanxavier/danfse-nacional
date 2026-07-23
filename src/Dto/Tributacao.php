<?php

namespace DanfseNacional\Dto;

readonly class Tributacao
{
    public function __construct(
        public TribMunicipal $tribMun = new TribMunicipal(),
        public ?TribFederal $tribFed = null,
        public TotTrib $totTrib = new TotTrib(),
    ) {}
}
