<?php

namespace DanfseNacional\Dto;

readonly class IbsCbsAliquotaFed
{
    public function __construct(
        public string $pCBS = '',
        public string $pRedAliqCBS = '',
        public string $pAliqEfetCBS = '',
    ) {}
}
