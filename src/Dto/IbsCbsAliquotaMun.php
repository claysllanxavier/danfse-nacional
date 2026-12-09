<?php

namespace DanfseNacional\Dto;

readonly class IbsCbsAliquotaMun
{
    public function __construct(
        public string $pIBSMun = '',
        public string $pRedAliqMun = '',
        public string $pAliqEfetMun = '',
    ) {}
}
