<?php

namespace DanfseNacional\Dto;

readonly class IbsCbsDpsValores
{
    public function __construct(
        public IbsCbsDpsTrib $trib = new IbsCbsDpsTrib(),
    ) {}
}
