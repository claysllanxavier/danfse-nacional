<?php

namespace DanfseNacional\Dto;

readonly class TotalIbs
{
    public function __construct(
        public string $vIBSTot = '',
        public TotalIbsUf $gIBSUFTot = new TotalIbsUf(),
        public TotalIbsMun $gIBSMunTot = new TotalIbsMun(),
    ) {}
}
