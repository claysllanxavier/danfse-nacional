<?php

namespace DanfseNacional\Dto;

/**
 * Grupo IBSCBS informado na DPS (TCRTCInfoIBSCBS). Só os campos usados pelo DANFSe.
 */
readonly class IbsCbsDps
{
    public function __construct(
        public string $finNFSe = '',
        public string $cIndOp = '',
        public string $indDest = '',
        public ?Destinatario $dest = null,
        public ?Imovel $imovel = null,
        public IbsCbsDpsValores $valores = new IbsCbsDpsValores(),
    ) {}
}
