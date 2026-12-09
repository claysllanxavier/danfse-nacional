<?php

namespace DanfseNacional\Dto;

readonly class IbsCbsTotais
{
    public function __construct(
        public string $vTotNF = '',
        public TotalIbs $gIBS = new TotalIbs(),
        public TotalCbs $gCBS = new TotalCbs(),
    ) {}
}
