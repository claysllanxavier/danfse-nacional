<?php
/** @var array $data */
/** @var string|null $logo */
/** @var string $qrCode */
/** @var \DanfseNacional\Config\MunicipalityBranding|null $municipality */

/*
 * DANFSe v2.0 - Nota Técnica SE/CGNFS-e nº 008/2026.
 * Os valores de $data já chegam formatados e escapados (ver DanfseTemplate).
 */

/** Célula com título (label) e conteúdo. */
$cell = static function (string $label, string $value, int $span = 1, string $class = ''): string {
    return '<td colspan="' . $span . '" class="' . $class . '"><div class="l">' . $label . '</div><div class="v">' . $value . '</div></td>';
};

/** Célula do título do bloco (sombreada, 7 pt, negrito, maiúsculas). */
$title = static function (string $text): string {
    return '<td class="g"><div class="bt">' . $text . '</div></td>';
};

/** Linha de aviso (blocos não identificados). */
$band = static function (string $text): string {
    return '<table class="blk"><tr><td class="band">' . $text . '</td></tr></table>';
};

/** Bloco de pessoa (prestador, tomador, destinatário, intermediário). */
$person = static function (string $heading, array $p, ?string $extraRow = null) use ($cell, $title): string {
    $html = '<table class="blk"><colgroup><col><col><col><col></colgroup>';
    $html .= '<tr>' . $title($heading)
        . $cell('CNPJ / CPF / NIF', $p['cnpj_cpf'])
        . $cell('Indicador Municipal (Inscrição)', $p['im'])
        . $cell('Telefone', $p['telefone']) . '</tr>';
    $html .= '<tr>' . $cell('Nome / Nome Empresarial', $p['nome'], 2)
        . $cell('Município / Sigla UF', $p['municipio'])
        . $cell('Código IBGE / CEP', $p['ibge_cep']) . '</tr>';
    $html .= '<tr>' . $cell('Endereço', $p['endereco'], 2)
        . $cell('E-mail', $p['email'], 2) . '</tr>';
    if ($extraRow !== null) {
        $html .= $extraRow;
    }

    return $html . '</table>';
};

$emitente = $data['emitente'];
$serv = $data['servico'];
$mun = $data['tributacao_municipal'];
$fed = $data['tributacao_federal'];
$ibs = $data['ibscbs'];
$tot = $data['totais'];
$cab = $data['cabecalho'];
$homologacao = $data['ambiente'] == 2;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>DANFSe - <?= $data['numero_nfse'] ?></title>
    <style>
        /* Margem entre o corpo impresso e a borda do formulário: 0,15 a 0,20 cm (item 2.2.2). */
        @page {
            margin: 0.17cm;
        }

        * {
            margin: 0;
            padding: 0;
        }

        /* Conteúdo em Microsoft Sans Serif; sem a fonte instalada o dompdf usa Arial (item 2.4). */
        body {
            font-family: 'Microsoft Sans Serif', Arial, Helvetica, sans-serif;
            font-size: 7pt;
            color: #000;
        }

        /* Borda da página: 1 ponto (item 2.2.3). */
        .page {
            position: relative;
            height: 29.05cm;
            border: 1pt solid #000;
        }

        /* O canhoto fica no rodapé; o espaço que sobra entre ele e as informações complementares
           funciona como a área ampliada desse bloco (item 2.3.3). */
        .canhoto-box {
            position: absolute;
            left: 0;
            width: 100%;
            /* Altura do formulário (29,05 cm) menos a do canhoto (cerca de 0,7 cm). */
            top: 28.3cm;
        }

        /* Linhas divisórias dos blocos: 0,5 ponto. Sombreamento: cinza claro, 5% de densidade. */
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.blk {
            border-top: 0.5pt solid #000;
        }

        td {
            padding: 0.5pt 2pt 0.5pt 3pt;
            vertical-align: top;
            overflow: hidden;
        }

        table.blk td {
            height: 0.63cm;
        }

        .g {
            background-color: #f2f2f2;
        }

        /* Título dos campos: Arial 6 pt, negrito. Título dos blocos: 7 pt, negrito, maiúsculas. */
        .l {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 6pt;
            font-weight: bold;
            line-height: 1.1;
        }

        .v {
            font-size: 7pt;
            line-height: 1.15;
        }

        .bt {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7pt;
            font-weight: bold;
            line-height: 1.2;
        }

        .id .l {
            font-size: 7pt;
        }

        .band {
            height: 0.32cm;
            text-align: center;
            font-size: 7pt;
            padding: 1pt 0;
        }

        .head td {
            vertical-align: middle;
            height: 1.16cm;
        }

        .head-title {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            font-weight: bold;
            text-align: center;
            line-height: 1.25;
        }

        .invalid {
            color: #ff0000;
        }

        .head-right {
            text-align: left;
            line-height: 1.2;
        }

        .qr-note {
            font-size: 6pt;
            line-height: 1.15;
            padding-top: 1pt;
        }

        .text-area td {
            height: auto;
        }

        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 60pt;
            white-space: nowrap;
            z-index: -1;
        }

        .watermark-test {
            font-size: 48pt;
            font-weight: bold;
            color: rgba(200, 200, 200, 0.3);
        }

        /* Cinza K35 (item 2.5.1). */
        .watermark-status {
            color: #a6a6a6;
        }
    </style>
</head>
<body>
    <?php if ($homologacao): ?>
    <div class="watermark watermark-test">HOMOLOGAÇÃO</div>
    <?php endif; ?>
    <?php if (!empty($data['status_documento'])): ?>
    <div class="watermark watermark-status"><?= $data['status_documento'] ?></div>
    <?php endif; ?>

    <div class="page">
        <!-- Cabeçalho (2.4.3) -->
        <table class="head g">
            <colgroup><col style="width: 20%"><col style="width: 52%"><col style="width: 28%"></colgroup>
            <tr>
                <td>
                    <?php if ($logo): ?>
                    <img src="<?= htmlspecialchars($logo) ?>" alt="NFS-e" style="width: 4cm;">
                    <?php endif; ?>
                </td>
                <td class="head-title">
                    <div>DANFSe v2.0</div>
                    <div>Documento Auxiliar da NFS-e</div>
                    <?php if ($homologacao): ?>
                    <div class="invalid">NFS-e SEM VALIDADE JURÍDICA</div>
                    <?php endif; ?>
                </td>
                <td class="head-right">
                    <?php if ($cab['municipio'] !== ''): ?>
                    <div style="font-size: 8pt;"><?= $cab['municipio'] ?></div>
                    <?php endif; ?>
                    <div style="font-size: 6pt;"><?= $cab['ambiente_gerador'] ?></div>
                    <div style="font-size: 6pt;"><?= $cab['tipo_ambiente'] ?></div>
                    <?php if ($municipality): ?>
                    <!-- Identificação opcional do ente municipal (extensão da biblioteca, fora da NT). -->
                    <?php if ($municipality->logoDataUri): ?>
                    <div style="padding-top: 3pt;"><img style="height: 0.6cm; width: auto; display: block;" src="<?= htmlspecialchars($municipality->logoDataUri) ?>" alt="Prefeitura"></div>
                    <?php endif; ?>
                    <div style="font-size: 6pt; padding-top: 1pt;">
                        <?= htmlspecialchars($municipality->name) ?>
                        <?php if ($municipality->department): ?><br><?= htmlspecialchars($municipality->department) ?><?php endif; ?>
                        <?php if ($municipality->email): ?><br><?= htmlspecialchars($municipality->email) ?><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <!-- Identificação da NFS-e (2.1.2) -->
        <table class="blk id">
            <colgroup><col><col><col><col></colgroup>
            <tr>
                <?= $cell('CHAVE DE ACESSO DA NFS-e', $data['chave_acesso'], 3) ?>
                <td rowspan="4" style="text-align: center;">
                    <img src="<?= htmlspecialchars($qrCode) ?>" alt="QR Code" style="width: 2cm; height: 2cm;">
                    <div class="qr-note" style="text-align: left;">A autenticidade desta NFS-e pode ser verificada pela leitura deste código QR ou pela consulta da chave de acesso no portal nacional da NFS-e</div>
                </td>
            </tr>
            <tr>
                <?= $cell('NÚMERO DA NFS-e', $data['numero_nfse']) ?>
                <?= $cell('COMPETÊNCIA DA NFS-e', $data['competencia']) ?>
                <?= $cell('DATA E HORA DA EMISSÃO DA NFS-e', $data['emissao_nfse']) ?>
            </tr>
            <tr>
                <?= $cell('NÚMERO DA DPS', $data['numero_dps']) ?>
                <?= $cell('SÉRIE DA DPS', $data['serie_dps']) ?>
                <?= $cell('DATA E HORA DA EMISSÃO DA DPS', $data['emissao_dps']) ?>
            </tr>
            <tr>
                <?= $cell('EMITENTE DA NFS-e', $data['tipo_emitente'], 1, 'g') ?>
                <?= $cell('SITUAÇÃO DA NFS-e', $data['situacao']) ?>
                <?= $cell('FINALIDADE', $data['finalidade']) ?>
            </tr>
        </table>

        <!-- Prestador / Fornecedor (2.1.3) -->
        <?= $person('PRESTADOR / FORNECEDOR', $emitente,
            '<tr>' . $cell('Simples Nacional na Data de Competência', $emitente['simples_nacional'])
            . $cell('Regime de Apuração Tributária pelo SN', $emitente['regime_sn'], 3) . '</tr>') ?>

        <!-- Tomador / Adquirente (2.1.4) -->
        <?php if ($data['tomador'] !== null): ?>
            <?= $person('TOMADOR / ADQUIRENTE', $data['tomador']) ?>
        <?php else: ?>
            <?= $band('TOMADOR/ADQUIRENTE DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e') ?>
        <?php endif; ?>

        <!-- Destinatário da operação (2.1.5) -->
        <?php if ($data['destinatario']['modo'] === 'dados'): ?>
            <?= $person('DESTINATÁRIO DA OPERAÇÃO', $data['destinatario']['dados']) ?>
        <?php elseif ($data['destinatario']['modo'] === 'proprio_tomador'): ?>
            <?= $band('O DESTINATÁRIO É O PRÓPRIO TOMADOR/ADQUIRENTE DA OPERAÇÃO') ?>
        <?php else: ?>
            <?= $band('DESTINATÁRIO DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e') ?>
        <?php endif; ?>

        <!-- Intermediário da operação (2.1.6) -->
        <?php if ($data['intermediario'] !== null): ?>
            <?= $person('INTERMEDIÁRIO DA OPERAÇÃO', $data['intermediario']) ?>
        <?php else: ?>
            <?= $band('INTERMEDIÁRIO DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e') ?>
        <?php endif; ?>

        <!-- Serviço prestado (2.1.7) -->
        <table class="blk">
            <colgroup><col><col><col><col></colgroup>
            <tr>
                <?= $title('SERVIÇO PRESTADO') ?>
                <?= $cell('Código de Tributação Nacional / Municipal', $serv['codigo_trib']) ?>
                <?= $cell('Código da NBS', $serv['nbs']) ?>
                <?= $cell('Local da Prestação / Sigla UF / País', $serv['local_prestacao']) ?>
            </tr>
            <tr class="text-area">
                <td colspan="4" style="height: auto;">
                    <div class="v"><?= $serv['descricao_codigo'] ?></div>
                </td>
            </tr>
            <tr class="text-area">
                <td colspan="4" style="height: 1.2cm;">
                    <div class="l">Descrição do Serviço</div>
                    <div class="v"><?= $serv['descricao'] ?></div>
                </td>
            </tr>
        </table>

        <!-- Tributação municipal - ISSQN (2.1.8) -->
        <table class="blk">
            <colgroup><col><col><col><col></colgroup>
            <tr>
                <?= $title('TRIBUTAÇÃO MUNICIPAL (ISSQN)') ?>
                <?= $cell('Tipo de Tributação do ISSQN', $mun['tributacao_issqn']) ?>
                <?= $cell('Município / Sigla UF / País de Incidência do ISSQN', $mun['incidencia'], 2) ?>
            </tr>
            <?php if ($mun['exibir_linha_regime']): ?>
            <tr>
                <?= $cell('Regime Especial de Tributação do ISSQN', $mun['regime_especial']) ?>
                <?= $cell('Tipo de Imunidade do ISSQN', $mun['tipo_imunidade']) ?>
                <?= $cell('Suspensão da Exigibilidade do ISSQN', $mun['suspensao']) ?>
                <?= $cell('Número Processo Suspensão', $mun['processo_suspensao']) ?>
            </tr>
            <?php endif; ?>
            <?php if ($mun['exibir_linha_beneficio']): ?>
            <tr>
                <?= $cell('Benefício Municipal', $mun['beneficio_municipal']) ?>
                <?= $cell('Cálculo do BM', $mun['calculo_bm']) ?>
                <?= $cell('Total Deduções/Reduções', $mun['total_deducoes']) ?>
                <?= $cell('Desconto Incondicionado', $mun['desconto_incondicionado']) ?>
            </tr>
            <?php endif; ?>
            <tr>
                <?= $cell('BC ISSQN', $mun['bc_issqn']) ?>
                <?= $cell('Alíquota Aplicada', $mun['aliquota']) ?>
                <?= $cell('Retenção do ISSQN', $mun['retencao_issqn']) ?>
                <?= $cell('ISSQN Apurado', $mun['issqn_apurado']) ?>
            </tr>
        </table>

        <!-- Tributação federal, exceto CBS (2.1.9) -->
        <table class="blk">
            <colgroup><col><col><col><col></colgroup>
            <tr>
                <?= $title('TRIBUTAÇÃO FEDERAL (EXCETO CBS)') ?>
                <?= $cell('IRRF', $fed['irrf']) ?>
                <?= $cell('Contribuição Previdenciária - Retida', $fed['cp']) ?>
                <?= $cell('Contribuições Sociais - Retidas', $fed['csll']) ?>
            </tr>
            <?php if ($fed['exibir_pis_cofins'] || $fed['desc_csll'] !== '-'): ?>
            <tr>
                <?php if ($fed['exibir_pis_cofins']): ?>
                    <?= $cell('PIS - Débito Apuração Própria', $fed['pis']) ?>
                    <?= $cell('COFINS - Débito Apuração Própria', $fed['cofins']) ?>
                <?php else: ?>
                    <td colspan="2"></td>
                <?php endif; ?>
                <?= $cell('Descrição Contrib. Sociais - Retidas', $fed['desc_csll'], 2) ?>
            </tr>
            <?php endif; ?>
        </table>

        <!-- Tributação IBS/CBS (2.1.10) -->
        <table class="blk">
            <colgroup><col><col><col><col></colgroup>
            <tr>
                <?= $title('TRIBUTAÇÃO IBS / CBS') ?>
                <?= $cell('CST / cClassTrib', $ibs['cst_classtrib']) ?>
                <?= $cell('Indicador de Operação / Código IBGE Incidência / Município Incidência / Sigla UF', $ibs['incidencia'], 2) ?>
            </tr>
            <tr>
                <?= $cell('Exclusões e Reduções da Base de Cálculo', $ibs['exclusoes']) ?>
                <?= $cell('Base de Cálculo Após Exclusões e Reduções', $ibs['bc']) ?>
                <?= $cell('Red. Alíquota IBS UF / Mun / Red. Alíquota CBS', $ibs['reducao_aliquota']) ?>
                <?= $cell('Alíquota - IBS UF / IBS Mun', $ibs['aliquota_ibs']) ?>
            </tr>
            <tr>
                <?= $cell('Alíq. Efetiva Municipal - IBS', $ibs['aliquota_efetiva_mun']) ?>
                <?= $cell('Valor Apurado Municipal - IBS', $ibs['valor_mun']) ?>
                <?= $cell('Alíq. Efetiva Estadual - IBS', $ibs['aliquota_efetiva_uf']) ?>
                <?= $cell('Valor Apurado Estadual - IBS', $ibs['valor_uf']) ?>
            </tr>
            <tr>
                <?= $cell('Valor Total Apurado - IBS', $ibs['valor_ibs']) ?>
                <?= $cell('Alíquota - CBS', $ibs['aliquota_cbs']) ?>
                <?= $cell('Alíquota Efetiva - CBS', $ibs['aliquota_efetiva_cbs']) ?>
                <?= $cell('Valor Total Apurado - CBS', $ibs['valor_cbs']) ?>
            </tr>
        </table>

        <!-- Valor total da NFS-e (2.1.11) -->
        <table class="blk">
            <colgroup><col><col><col><col></colgroup>
            <tr>
                <?= $title('VALOR TOTAL DA NFS-e') ?>
                <?= $cell('Valor da Operação / Serviço', $tot['valor_servico']) ?>
                <?= $cell('Desconto Incondicionado', $tot['desconto_incondicionado']) ?>
                <?= $cell('Desconto Condicionado', $tot['desconto_condicionado']) ?>
            </tr>
            <tr>
                <?= $cell('Total das Retenções (ISSQN / Federais)', $tot['total_retencoes']) ?>
                <?= $cell('VALOR LÍQUIDO DA NFS-e', $tot['valor_liquido']) ?>
                <?= $cell('Total do IBS/CBS', $tot['total_ibscbs']) ?>
                <?= $cell('VALOR LÍQUIDO DA NFS-e + IBS/CBS', $tot['valor_liquido_ibscbs'], 1, 'g') ?>
            </tr>
        </table>

        <!-- Informações complementares (2.1.12) -->
        <table class="blk">
            <tr>
                <td class="g" style="height: 0.39cm;"><div class="bt">INFORMAÇÕES COMPLEMENTARES</div></td>
            </tr>
            <tr class="text-area">
                <td style="height: 1.5cm;">
                    <div class="v"><?= $data['informacoes_complementares'] ?></div>
                </td>
            </tr>
        </table>

        <!-- Canhoto (2.1.13, opcional) -->
        <?php if ($data['mostrar_canhoto']): ?>
        <table class="blk canhoto-box">
            <colgroup><col><col><col><col></colgroup>
            <tr>
                <?= $cell('DATA CIENTIFICAÇÃO:', '&nbsp;', 1, 'canhoto') ?>
                <?= $cell('IDENTIFICAÇÃO E ASSINATURA', '&nbsp;', 1, 'canhoto') ?>
                <?= $cell('Nº NFS-e / CHAVE NFS-e', $data['canhoto']['chave'], 2, 'canhoto') ?>
            </tr>
        </table>
        <?php endif; ?>
    </div>
</body>
</html>
