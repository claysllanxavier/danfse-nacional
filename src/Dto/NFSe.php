<?php

namespace DanfseNacional\Dto;

readonly class NFSe
{
    public function __construct(
        public InfNFSe $infNFSe = new InfNFSe(),
        public string $versao = '',
    ) {}
}
