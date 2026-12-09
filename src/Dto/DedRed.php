<?php

namespace DanfseNacional\Dto;

readonly class DedRed
{
    public function __construct(
        public string $pDR = '',
        public string $vDR = '',
    ) {}
}
