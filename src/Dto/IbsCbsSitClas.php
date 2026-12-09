<?php

namespace DanfseNacional\Dto;

readonly class IbsCbsSitClas
{
    public function __construct(
        public string $CST = '',
        public string $cClassTrib = '',
    ) {}
}
