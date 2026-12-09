<?php

namespace DanfseNacional\Dto;

readonly class IbsCbsDpsTrib
{
    public function __construct(
        public IbsCbsSitClas $gIBSCBS = new IbsCbsSitClas(),
    ) {}
}
