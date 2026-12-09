<?php

namespace DanfseNacional\Dto;

readonly class IbsCbsValores
{
    public function __construct(
        public string $vBC = '',
        public string $vCalcReeRepRes = '',
        public IbsCbsAliquotaUf $uf = new IbsCbsAliquotaUf(),
        public IbsCbsAliquotaMun $mun = new IbsCbsAliquotaMun(),
        public IbsCbsAliquotaFed $fed = new IbsCbsAliquotaFed(),
    ) {}
}
