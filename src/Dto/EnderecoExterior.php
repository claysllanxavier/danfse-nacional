<?php

namespace DanfseNacional\Dto;

readonly class EnderecoExterior
{
    public function __construct(
        public string $cPais = '',
        public string $cEndPost = '',
        public string $xCidade = '',
        public string $xEstProvReg = '',
    ) {}
}
