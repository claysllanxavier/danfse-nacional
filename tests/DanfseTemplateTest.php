<?php

namespace DanfseNacional\Tests;

use DanfseNacional\Config\DanfseConfig;
use DanfseNacional\DanfseGenerator;
use DanfseNacional\Enums\StatusDocumento;
use DanfseNacional\Template\DanfseTemplate;
use PHPUnit\Framework\TestCase;

/**
 * Regras da Nota Técnica SE/CGNFS-e nº 008/2026 (DANFSe v2.0).
 */
class DanfseTemplateTest extends TestCase
{
    private string $xml;

    protected function setUp(): void
    {
        $this->xml = file_get_contents(__DIR__ . '/../examples/nfse_exemplo.xml');
    }

    /** @return array<string, mixed> */
    private function data(?string $xml = null): array
    {
        $nfse = (new DanfseGenerator())->parseXml($xml ?? $this->xml);

        return (new DanfseTemplate())->buildData($nfse);
    }

    private function html(?string $xml = null, ?DanfseConfig $config = null): string
    {
        $generator = new DanfseGenerator($config ?? new DanfseConfig());

        return $generator->generateHtml($generator->parseXml($xml ?? $this->xml));
    }

    private function withoutIbsCbs(): string
    {
        return preg_replace('#<IBSCBS>.*?</IBSCBS>#s', '', $this->xml);
    }

    public function test_ibs_cbs_groups_of_the_dps_and_of_the_nfse_are_parsed(): void
    {
        $nfse = (new DanfseGenerator())->parseXml($this->xml);

        $this->assertSame('1.35', $nfse->infNFSe->IBSCBS->totCIBS->gIBS->vIBSTot);
        $this->assertSame('0.90', $nfse->infNFSe->IBSCBS->valores->fed->pCBS);
        $this->assertSame('000001', $nfse->infNFSe->DPS->infDPS->IBSCBS->valores->trib->gIBSCBS->cClassTrib);
    }

    public function test_ibs_cbs_block_follows_the_nt_fields(): void
    {
        $ibs = $this->data()['ibscbs'];

        $this->assertSame('000 / 000001', $ibs['cst_classtrib']);
        // Indicador de operação / IBGE (sem pontuação) / município / UF
        $this->assertSame('100301 / 3303302 / Niterói / RJ', $ibs['incidencia']);
        $this->assertSame('R$ 1.350,00', $ibs['bc']);
        $this->assertSame('-', $ibs['reducao_aliquota']);
        $this->assertSame('0,10% / 0,00%', $ibs['aliquota_ibs']);
        $this->assertSame('0,00%', $ibs['aliquota_efetiva_mun']);
        $this->assertSame('R$ 0,00', $ibs['valor_mun']);
        $this->assertSame('0,10%', $ibs['aliquota_efetiva_uf']);
        $this->assertSame('R$ 1,35', $ibs['valor_uf']);
        $this->assertSame('R$ 1,35', $ibs['valor_ibs']);
        $this->assertSame('0,90%', $ibs['aliquota_cbs']);
        $this->assertSame('0,90%', $ibs['aliquota_efetiva_cbs']);
        $this->assertSame('R$ 12,15', $ibs['valor_cbs']);
    }

    public function test_exclusions_and_reductions_are_the_sum_of_the_fields_listed_in_the_nt(): void
    {
        // vDescIncond 100,00 + vISSQN 27,00 + vPIS 9,75 + vCOFINS 45,00
        $this->assertSame('R$ 181,75', $this->data()['ibscbs']['exclusoes']);

        // + vCalcReeRepRes 10,00
        $xml = str_replace('<vBC>1350.00</vBC>
                <uf>', '<vBC>1350.00</vBC><vCalcReeRepRes>10.00</vCalcReeRepRes>
                <uf>', $this->xml);
        $this->assertStringContainsString('vCalcReeRepRes', $xml);
        $this->assertSame('R$ 191,75', $this->data($xml)['ibscbs']['exclusoes']);
    }

    public function test_notes_without_ibs_cbs_print_dashes(): void
    {
        $data = $this->data($this->withoutIbsCbs());

        foreach ($data['ibscbs'] as $field => $value) {
            $this->assertSame('-', $value, $field);
        }
        $this->assertSame('-', $data['totais']['total_ibscbs']);
        $this->assertSame('-', $data['totais']['valor_liquido_ibscbs']);
    }

    public function test_total_values_block(): void
    {
        $tot = $this->data()['totais'];

        $this->assertSame('R$ 1.500,00', $tot['valor_servico']);
        $this->assertSame('R$ 100,00', $tot['desconto_incondicionado']);
        $this->assertSame('R$ 50,00', $tot['desconto_condicionado']);
        $this->assertSame('R$ 52,50', $tot['total_retencoes']);
        $this->assertSame('R$ 1.292,75', $tot['valor_liquido']);
        $this->assertSame('R$ 13,50', $tot['total_ibscbs']);
        $this->assertSame('R$ 1.306,25', $tot['valor_liquido_ibscbs']);
    }

    public function test_recipient_block_modes(): void
    {
        // indDest = 0 com tomador identificado
        $this->assertSame('proprio_tomador', $this->data()['destinatario']['modo']);

        // Sem grupo IBSCBS
        $this->assertSame('nao_identificado', $this->data($this->withoutIbsCbs())['destinatario']['modo']);

        // Com dados no DPS/IBSCBS/dest
        $xml = str_replace(
            '<indDest>0</indDest>',
            '<indDest>1</indDest><dest><CNPJ>11222333000181</CNPJ><xNome>DESTINATARIO LTDA</xNome><end><endNac><cMun>3304557</cMun><CEP>20040020</CEP></endNac><xLgr>Rua do Ouvidor</xLgr><nro>50</nro><xCpl>sala 2</xCpl><xBairro>Centro</xBairro></end></dest>',
            $this->xml,
        );
        $dest = $this->data($xml)['destinatario'];
        $this->assertSame('dados', $dest['modo']);
        $this->assertSame('Rio de Janeiro / RJ', $dest['dados']['municipio']);
        $this->assertSame('3304557 / 20.040-020', $dest['dados']['ibge_cep']);
        $this->assertSame('Rua do Ouvidor, 50, sala 2, Centro', $dest['dados']['endereco']);
    }

    public function test_unidentified_blocks_use_the_texts_of_the_nt(): void
    {
        $xml = preg_replace(['#<toma>.*?</toma>#s', '#<interm>.*?</interm>#s'], '', $this->withoutIbsCbs());

        $data = $this->data($xml);
        $this->assertNull($data['tomador']);
        $this->assertNull($data['intermediario']);

        $html = $this->html($xml);
        $this->assertStringContainsString('TOMADOR/ADQUIRENTE DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e', $html);
        $this->assertStringContainsString('DESTINATÁRIO DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e', $html);
        $this->assertStringContainsString('INTERMEDIÁRIO DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e', $html);
        $this->assertStringContainsString('O DESTINATÁRIO É O PRÓPRIO TOMADOR/ADQUIRENTE DA OPERAÇÃO', $this->html());
    }

    public function test_foreign_tax_id_is_not_mangled(): void
    {
        $xml = str_replace('<CNPJ>91712343000134</CNPJ>', '<NIF>AB12345</NIF>', $this->xml);

        $this->assertSame('AB12345', $this->data($xml)['tomador']['cnpj_cpf']);
    }

    public function test_complementary_information_uses_pipes_and_ends_with_the_approximate_taxes(): void
    {
        $xml = str_replace(
            '<xInfComp>',
            '<docRef>OS 159</docRef><xPed>PED-9</xPed><gItemPed><xItemPed>ITEM-3</xItemPed></gItemPed><xInfComp>',
            $this->xml,
        );
        $xml = str_replace('</infNFSe>', '</infNFSe>', $xml);
        $xml = str_replace('<xTribNac>', '<xOutInf>Obs municipal</xOutInf><xTribNac>', $xml);

        $info = $this->data($xml)['informacoes_complementares'];

        $this->assertStringStartsWith('Inf. Cont.: Referente ao contrato', $info);
        $this->assertStringContainsString(' | Doc. Ref.: OS 159 | ', $info);
        $this->assertStringContainsString(' | Núm. Ped.: PED-9 | Item Ped.: ITEM-3', $info);
        $this->assertStringEndsWith(
            'Totais Aproximados dos Tributos cfe. Lei nº 12.741/2012: Federais: 4,50%; Estaduais: 0,10%; Municipais: 2,00%;',
            $info,
        );
    }

    public function test_complementary_information_prints_the_replaced_nfse_key(): void
    {
        $xml = str_replace(
            '<prest>',
            '<subst><chSubstda>33033021122334500001950000000000000100000000009</chSubstda><cMotivo>01</cMotivo></subst><prest>',
            $this->xml,
        );

        $this->assertStringContainsString(
            'NFS-e Subst.: 33033021122334500001950000000000000100000000009',
            $this->data($xml)['informacoes_complementares'],
        );
    }

    public function test_complementary_information_respects_the_2000_character_limit_without_losing_the_totals(): void
    {
        $xml = preg_replace('#<xInfComp>.*?</xInfComp>#s', '<xInfComp>' . str_repeat('texto longo ', 300) . '</xInfComp>', $this->xml);

        $info = $this->data($xml)['informacoes_complementares'];

        $this->assertLessThanOrEqual(2000, mb_strlen($info));
        $this->assertStringContainsString('... | Totais Aproximados', $info);
        $this->assertStringEndsWith('Municipais: 2,00%;', $info);
    }

    public function test_approximate_taxes_text_with_monetary_values_and_without_data(): void
    {
        $xml = preg_replace(
            '#<totTrib>.*?</totTrib>#s',
            '<totTrib><vTotTrib><vTotTribFed>10.00</vTotTribFed><vTotTribEst>5.50</vTotTribEst><vTotTribMun>2.25</vTotTribMun></vTotTrib></totTrib>',
            $this->xml,
        );
        $this->assertStringEndsWith(
            'Federais: R$ 10,00; Estaduais: R$ 5,50; Municipais: R$ 2,25;',
            $this->data($xml)['informacoes_complementares'],
        );

        // Simples Nacional (pTotTribSN) não se divide entre as esferas: a NT só prevê os três campos.
        $xml = preg_replace('#<totTrib>.*?</totTrib>#s', '<totTrib><pTotTribSN>6.00</pTotTribSN></totTrib>', $this->xml);
        $this->assertStringEndsWith(
            'Federais: -; Estaduais: -; Municipais: -;',
            $this->data($xml)['informacoes_complementares'],
        );
    }

    public function test_pis_cofins_line_is_only_printed_up_to_the_2026_competence(): void
    {
        $this->assertTrue($this->data()['tributacao_federal']['exibir_pis_cofins']);

        $xml = str_replace('<dCompet>2026-01-15</dCompet>', '<dCompet>2027-01-15</dCompet>', $this->xml);
        $this->assertFalse($this->data($xml)['tributacao_federal']['exibir_pis_cofins']);
    }

    public function test_issqn_lines_are_suppressed_only_when_every_field_of_the_line_is_empty(): void
    {
        $this->assertTrue($this->data()['tributacao_municipal']['exibir_linha_regime']);
        $this->assertTrue($this->data()['tributacao_municipal']['exibir_linha_beneficio']);

        $xml = str_replace('<regEspTrib>6</regEspTrib>', '', $this->xml);
        $xml = str_replace('<vDescIncond>100.00</vDescIncond>', '', $xml);
        $mun = $this->data($xml)['tributacao_municipal'];

        $this->assertFalse($mun['exibir_linha_regime']);
        $this->assertFalse($mun['exibir_linha_beneficio']);
    }

    public function test_issqn_optional_fields_are_mapped(): void
    {
        $xml = str_replace(
            '<tpRetISSQN>2</tpRetISSQN>',
            '<tpImunidade>4</tpImunidade><exigSusp><tpSusp>2</tpSusp><nProcesso>PROC-77</nProcesso></exigSusp><tpRetISSQN>2</tpRetISSQN>',
            $this->xml,
        );
        $xml = str_replace('<vLiq>', '<vCalcDR>30.00</vCalcDR><tpBM>1</tpBM><vCalcBM>5.00</vCalcBM><vLiq>', $xml);

        $mun = $this->data($xml)['tributacao_municipal'];

        // Limite de 40 caracteres do campo: o mesmo texto do exemplo da NT
        $this->assertSame('Livros, jornais, periódicos e o papel...', $mun['tipo_imunidade']);
        // Limite de 40 caracteres do campo, com reticências
        $this->assertSame('Exigibilidade Suspensa por Processo A...', $mun['suspensao']);
        $this->assertSame('PROC-77', $mun['processo_suspensao']);
        $this->assertSame('Isenção', $mun['beneficio_municipal']);
        $this->assertSame('R$ 5,00', $mun['calculo_bm']);
        $this->assertSame('R$ 30,00', $mun['total_deducoes']);
        $this->assertSame('R$ 100,00', $mun['desconto_incondicionado']);
    }

    public function test_header_follows_the_nt(): void
    {
        $cab = $this->data()['cabecalho'];

        $this->assertSame('Município: Niterói / RJ', $cab['municipio']);
        $this->assertSame('Ambiente Gerador: Prefeitura', $cab['ambiente_gerador']);
        $this->assertSame('Tipo de Ambiente: Produção', $cab['tipo_ambiente']);
    }

    public function test_municipality_is_hidden_for_national_taxation_codes_starting_with_99(): void
    {
        $xml = str_replace('<cTribNac>010700</cTribNac>', '<cTribNac>990101</cTribNac>', $this->xml);

        $this->assertSame('', $this->data($xml)['cabecalho']['municipio']);
    }

    public function test_identification_block_labels(): void
    {
        $data = $this->data();

        $this->assertSame('Prestador', $data['tipo_emitente']);
        $this->assertSame('NFS-e Gerada', $data['situacao']);
        $this->assertSame('NFS-e regular', $data['finalidade']);
    }

    public function test_homologation_notice_is_printed_only_for_tp_amb_2(): void
    {
        $html = $this->html();
        $this->assertStringContainsString('DANFSe v2.0', $html);
        $this->assertStringContainsString('Documento Auxiliar da NFS-e', $html);
        $this->assertStringNotContainsString('NFS-e SEM VALIDADE JURÍDICA', $html);

        $homologacao = $this->html(str_replace('<tpAmb>1</tpAmb>', '<tpAmb>2</tpAmb>', $this->xml));
        $this->assertStringContainsString('NFS-e SEM VALIDADE JURÍDICA', $homologacao);
        $this->assertStringContainsString('Tipo de Ambiente: Homologação', $homologacao);
    }

    public function test_document_status_watermark(): void
    {
        $this->assertStringNotContainsString('class="watermark watermark-status"', $this->html());

        $cancelada = $this->html(null, new DanfseConfig(status: StatusDocumento::CANCELADA));
        $this->assertStringContainsString('class="watermark watermark-status">CANCELADA<', $cancelada);

        $substituida = $this->html(null, new DanfseConfig(status: StatusDocumento::SUBSTITUIDA));
        $this->assertStringContainsString('SUBSTITUÍDA', $substituida);
    }

    public function test_receipt_block_is_optional(): void
    {
        $with = $this->html();
        $this->assertStringContainsString('DATA CIENTIFICAÇÃO:', $with);
        $this->assertStringContainsString('Nº NFS-e / CHAVE NFS-e', $with);

        $without = $this->html(null, new DanfseConfig(canhoto: false));
        $this->assertStringNotContainsString('DATA CIENTIFICAÇÃO:', $without);
    }

    public function test_html_has_all_the_blocks_of_the_nt_in_order(): void
    {
        $html = $this->html();
        $blocks = [
            'CHAVE DE ACESSO DA NFS-e',
            'PRESTADOR / FORNECEDOR',
            'TOMADOR / ADQUIRENTE',
            'INTERMEDIÁRIO DA OPERAÇÃO',
            'SERVIÇO PRESTADO',
            'TRIBUTAÇÃO MUNICIPAL (ISSQN)',
            'TRIBUTAÇÃO FEDERAL (EXCETO CBS)',
            'TRIBUTAÇÃO IBS / CBS',
            'VALOR TOTAL DA NFS-e',
            'INFORMAÇÕES COMPLEMENTARES',
            'DATA CIENTIFICAÇÃO:',
        ];

        $last = -1;
        foreach ($blocks as $block) {
            $position = strpos($html, $block);
            $this->assertNotFalse($position, $block);
            $this->assertGreaterThan($last, $position, $block);
            $last = $position;
        }
    }

    public function test_qr_code_url_is_the_one_required_by_the_nt(): void
    {
        $this->assertSame('https://www.nfse.gov.br/ConsultaPublica/?tpc=1&chave=', DanfseTemplate::URL_CONSULTA_PUBLICA);
    }

    public function test_pdf_with_maximum_content_still_fits_in_a_single_page(): void
    {
        $words = 'serviço contrato desenvolvimento manutenção sistema relatório ';
        $xml = preg_replace('#<xDescServ>.*?</xDescServ>#s', '<xDescServ>' . mb_substr(str_repeat($words, 40), 0, 1300) . '</xDescServ>', $this->xml);
        $xml = preg_replace('#<xInfComp>.*?</xInfComp>#s', '<xInfComp>' . mb_substr(str_repeat($words, 60), 0, 1900) . '</xInfComp>', $xml);
        $xml = str_replace(
            '<indDest>0</indDest>',
            '<indDest>1</indDest><dest><CNPJ>11222333000181</CNPJ><xNome>DESTINATARIO LTDA</xNome><end><endNac><cMun>3304557</cMun><CEP>20040020</CEP></endNac><xLgr>Rua do Ouvidor</xLgr><nro>50</nro><xBairro>Centro</xBairro></end><fone>2133334444</fone><email>dest@example.org</email></dest>',
            $xml,
        );
        $xml = str_replace('<tpAmb>1</tpAmb>', '<tpAmb>2</tpAmb>', $xml);

        $pdf = (new DanfseGenerator())->generateFromXml($xml);

        $this->assertSame(1, preg_match_all('#/Type\s*/Page(?!s)#', $pdf));
    }
}
