<?php

namespace DanfseNacional\Enums;

/**
 * Situação do documento que pede marca d'água no DANFSe (NT 008, itens 2.5.1 e 2.5.2).
 * O XML da NFS-e não registra cancelamento nem substituição, então quem gera o PDF informa.
 */
enum StatusDocumento: string
{
    case CANCELADA = 'CANCELADA';
    case SUBSTITUIDA = 'SUBSTITUÍDA';

    public function label(): string
    {
        return $this->value;
    }
}
