<?php

namespace DanfseNacional\Dto;

/**
 * Grupo IBSCBS gerado pelo sistema na NFS-e (TCRTCIBSCBS).
 */
readonly class IbsCbsNfse
{
    public function __construct(
        public string $cLocalidadeIncid = '',
        public string $xLocalidadeIncid = '',
        public string $pRedutor = '',
        public IbsCbsValores $valores = new IbsCbsValores(),
        public IbsCbsTotais $totCIBS = new IbsCbsTotais(),
    ) {}
}
