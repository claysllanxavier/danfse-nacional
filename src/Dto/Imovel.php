<?php

namespace DanfseNacional\Dto;

readonly class Imovel
{
    public function __construct(
        public string $inscImobFisc = '',
        public string $cCIB = '',
    ) {}
}
