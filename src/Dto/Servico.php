<?php

namespace DanfseNacional\Dto;

readonly class Servico
{
    public function __construct(
        public LocPrest $locPrest = new LocPrest(),
        public CServ $cServ = new CServ(),
        public ?InfoCompl $infoCompl = null,
    ) {}
}
