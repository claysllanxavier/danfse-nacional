<?php

namespace DanfseNacional\Dto;

readonly class Valores
{
    public function __construct(
        public VServPrest $vServPrest = new VServPrest(),
        public Tributacao $trib = new Tributacao(),
        public string|array $vDescCondIncond = '',
        public ?DedRed $vDedRed = null,
    ) {}
}
