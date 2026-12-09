<?php

namespace DanfseNacional\Template;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use DanfseNacional\Config\DanfseConfig;
use DanfseNacional\Data\Municipios;
use DanfseNacional\Dto\Endereco;
use DanfseNacional\Dto\EnderecoEmitente;
use DanfseNacional\Dto\NFSe;
use DanfseNacional\Enums\AmbienteGerador;
use DanfseNacional\Enums\OpSimpNac;
use DanfseNacional\Enums\RegApTribSN;
use DanfseNacional\Enums\RegEspTrib;
use DanfseNacional\Enums\StatusNfse;
use DanfseNacional\Enums\TipoAmbiente;
use DanfseNacional\Enums\TipoBeneficioMunicipal;
use DanfseNacional\Enums\TipoEmitente;
use DanfseNacional\Enums\TipoImunidade;
use DanfseNacional\Enums\TpRetISSQN;
use DanfseNacional\Enums\TpRetPisCofins;
use DanfseNacional\Enums\TpSusp;
use DanfseNacional\Enums\TribISSQN;
use DanfseNacional\Formatter;

/**
 * Constrói o array de dados para o template (DANFSe v2.0, NT SE/CGNFS-e nº 008/2026) e gera o QR Code.
 *
 * Os valores saem prontos para impressão: campo sem informação no XML vira "-" (nota 12 do item 2.4.5)
 * e textos acima do tamanho máximo do item 2.4.5 terminam em reticências.
 */
class DanfseTemplate
{
    /** Endereço do QR Code exigido pelo item 2.4.3 da NT 008. */
    public const URL_CONSULTA_PUBLICA = 'https://www.nfse.gov.br/ConsultaPublica/?tpc=1&chave=';

    /** Último ano de competência em que a linha de PIS/COFINS é impressa (nota 6 do item 2.4.5). */
    private const ULTIMO_ANO_PIS_COFINS = 2026;

    private Formatter $fmt;

    public function __construct()
    {
        $this->fmt = new Formatter();
    }

    /**
     * Renderiza o template e retorna o HTML completo
     */
    public function render(NFSe $nfse, DanfseConfig $config): string
    {
        $data = $this->buildData($nfse);
        $data['mostrar_canhoto'] = $config->canhoto;
        $data['status_documento'] = $config->status?->label();
        $logo = $config->logoDataUri;
        $municipality = $config->municipality;
        $qrCode = $this->generateQrCode($data['chave_acesso']);
        array_walk_recursive($data, fn(&$v) => $v = is_string($v) ? htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : $v);

        $templatePath = __DIR__ . '/danfse.php';

        ob_start();
        include $templatePath;
        return ob_get_clean();
    }

    /**
     * Constrói o array de dados para o template a partir dos DTOs
     */
    public function buildData(NFSe $nfse): array
    {
        $inf = $nfse->infNFSe;
        $infDps = $inf->DPS->infDPS;
        $emit = $inf->emit;
        $prest = $infDps->prest;
        $regTrib = $prest->regTrib;
        $serv = $infDps->serv;
        $valoresDps = $infDps->valores;
        $trib = $valoresDps->trib;
        $tribMun = $trib->tribMun;
        $tribFed = $trib->tribFed;
        $valoresNfse = $inf->valores;
        $ibs = $inf->IBSCBS;
        $ibsDps = $infDps->IBSCBS;

        // Chave de acesso (remove prefixo "NFS")
        $id = $inf->Id;
        $chaveAcesso = str_starts_with($id, 'NFS') ? substr($id, 3) : $id;

        $descontos = is_array($valoresDps->vDescCondIncond) ? $valoresDps->vDescCondIncond : [];
        $vDescIncond = (string) ($descontos['vDescIncond'] ?? $tribMun->vDescIncond);
        $vDescCond = (string) ($descontos['vDescCond'] ?? $tribMun->vDescCond);

        $emitente = $this->person(
            $emit->documento() ?: $prest->documento(),
            $emit->IM ?: $prest->IM,
            $emit->fone ?: $prest->fone,
            $emit->xNome ?: $prest->xNome,
            $emit->email ?: $prest->email,
            $this->emitAddress($emit->enderNac) ?? $this->address($prest->end),
            $inf->xLocEmi,
        );
        $emitente['simples_nacional'] = $this->label(OpSimpNac::class, $regTrib->opSimpNac);
        $emitente['regime_sn'] = $this->label(RegApTribSN::class, $regTrib->regApTribSN);

        $tomador = $infDps->toma !== null
            ? $this->person(
                $infDps->toma->documento(),
                $infDps->toma->IM,
                $infDps->toma->fone,
                $infDps->toma->xNome,
                $infDps->toma->email,
                $this->address($infDps->toma->end),
            )
            : null;

        $intermediario = $infDps->interm !== null
            ? $this->person(
                $infDps->interm->documento(),
                $infDps->interm->IMPrestMun,
                $infDps->interm->fone,
                $infDps->interm->xNome,
                $infDps->interm->email,
                $this->address($infDps->interm->end),
            )
            : null;

        $dest = $ibsDps?->dest;
        if ($dest !== null && ($dest->documento() !== '' || $dest->xNome !== '')) {
            $destinatario = [
                'modo' => 'dados',
                'dados' => $this->person($dest->documento(), '', $dest->fone, $dest->xNome, $dest->email, $this->address($dest->end)),
            ];
        } elseif ($ibsDps?->indDest === '0' && $tomador !== null) {
            $destinatario = ['modo' => 'proprio_tomador', 'dados' => null];
        } else {
            $destinatario = ['modo' => 'nao_identificado', 'dados' => null];
        }

        $cTribNac = $serv->cServ->cTribNac;
        $ufEmit = $emit->enderNac->UF ?: Municipios::uf($infDps->cLocEmi);
        // O município não é impresso para códigos de tributação nacional iniciados em 99 (item 2.4.5).
        $municipioCabecalho = ($inf->xLocEmi === '' || str_starts_with($cTribNac, '99'))
            ? ''
            : 'Município: ' . implode(' / ', array_filter([$inf->xLocEmi, $ufEmit]));

        $totTrib = $trib->totTrib;
        $vTotTrib = is_array($totTrib->vTotTrib) ? $totTrib->vTotTrib : [];

        return [
            // Identificação (2.1.2)
            'chave_acesso' => $chaveAcesso,
            'numero_nfse' => $this->dash($inf->nNFSe),
            'competencia' => $this->fmt->date($infDps->dCompet),
            'emissao_nfse' => $this->fmt->dateTime($inf->dhProc),
            'numero_dps' => $this->dash($infDps->nDPS),
            'serie_dps' => $this->dash($infDps->serie),
            'emissao_dps' => $this->fmt->dateTime($infDps->dhEmi),
            'ambiente' => (int) ($infDps->tpAmb ?: 1),
            'tipo_emitente' => $this->label(TipoEmitente::class, $infDps->tpEmit),
            'situacao' => $this->fmt->truncate($this->label(StatusNfse::class, $inf->cStat), 40),
            'finalidade' => $this->finalidade($ibsDps?->finNFSe ?? ''),

            'cabecalho' => [
                'municipio' => $municipioCabecalho,
                'ambiente_gerador' => 'Ambiente Gerador: ' . $this->label(AmbienteGerador::class, $inf->ambGer),
                'tipo_ambiente' => 'Tipo de Ambiente: ' . $this->label(TipoAmbiente::class, $infDps->tpAmb, 'label'),
            ],

            'emitente' => $emitente,
            'tomador' => $tomador,
            'destinatario' => $destinatario,
            'intermediario' => $intermediario,

            // Serviço prestado (2.1.7)
            'servico' => [
                'codigo_trib' => $this->fmt->codTribNacional($cTribNac) . ' / ' . $this->dash($serv->cServ->cTribMun),
                'nbs' => $this->fmt->nbs($serv->cServ->cNBS),
                'local_prestacao' => $this->placeWithCountry(
                    $inf->xLocPrestacao ?: Municipios::name((string) $serv->locPrest->cLocPrestacao),
                    (string) $serv->locPrest->cLocPrestacao,
                    (string) $serv->locPrest->cPaisPrestacao,
                ),
                // Sem título no DANFSe: descrição municipal quando existir, senão a nacional.
                'descricao_codigo' => $this->fmt->truncate($inf->xTribMun !== '' ? trim($inf->xTribMun) : trim($inf->xTribNac), 170),
                'descricao' => $this->fmt->truncate($this->dash($serv->cServ->xDescServ), 1300),
            ],

            // Tributação municipal - ISSQN (2.1.8)
            'tributacao_municipal' => $this->tributacaoMunicipal($nfse, $vDescIncond),

            // Tributação federal, exceto CBS (2.1.9)
            'tributacao_federal' => [
                'irrf' => $this->money($tribFed?->vRetIRRF ?? ''),
                'cp' => $this->money($tribFed?->vRetCP ?? ''),
                'csll' => $this->money($tribFed?->vRetCSLL ?? ''),
                'pis' => $this->money($tribFed?->piscofins?->vPis ?? ''),
                'cofins' => $this->money($tribFed?->piscofins?->vCofins ?? ''),
                'desc_csll' => $this->fmt->truncate($this->label(TpRetPisCofins::class, $tribFed?->piscofins?->tpRetPisCofins ?? ''), 35),
                'exibir_pis_cofins' => $this->competenciaAte($infDps->dCompet, self::ULTIMO_ANO_PIS_COFINS),
            ],

            // Tributação IBS/CBS (2.1.10)
            'ibscbs' => $this->ibsCbs($nfse),

            // Valor total da NFS-e (2.1.11)
            'totais' => [
                'valor_servico' => $this->money($valoresDps->vServPrest->vServ),
                'desconto_incondicionado' => $this->money($vDescIncond),
                'desconto_condicionado' => $this->money($vDescCond),
                'total_retencoes' => $this->money($valoresNfse->vTotalRet),
                'valor_liquido' => $this->money($valoresNfse->vLiq),
                'total_ibscbs' => $this->totalIbsCbs($nfse),
                'valor_liquido_ibscbs' => $this->money($ibs?->totCIBS->vTotNF ?? ''),
            ],

            // Informações complementares (2.1.12)
            'informacoes_complementares' => $this->informacoesComplementares($nfse, [
                'federais' => $vTotTrib['vTotTribFed'] ?? null,
                'estaduais' => $vTotTrib['vTotTribEst'] ?? null,
                'municipais' => $vTotTrib['vTotTribMun'] ?? null,
            ]),

            // Canhoto (2.1.13)
            'canhoto' => [
                'chave' => $this->dash($inf->nNFSe) . ' / ' . $this->dash($chaveAcesso),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function tributacaoMunicipal(NFSe $nfse, string $vDescIncond): array
    {
        $inf = $nfse->infNFSe;
        $infDps = $inf->DPS->infDPS;
        $tribMun = $infDps->valores->trib->tribMun;
        $regTrib = $infDps->prest->regTrib;
        $valores = $inf->valores;
        $bm = $tribMun->BM;

        $deducao = $valores->vCalcDR !== '' ? $valores->vCalcDR : ($infDps->valores->vDedRed?->vDR ?? '');
        $reembolso = $inf->IBSCBS?->valores->vCalcReeRepRes ?? '';
        $totalDeducoes = $this->sum($deducao, $reembolso);

        $regime = $regTrib->regEspTrib === '' ? '-' : RegEspTrib::labelFor($regTrib->regEspTrib);
        $imunidade = $this->fmt->truncate($this->label(TipoImunidade::class, $tribMun->tpImunidade), 40);
        $suspensao = $this->fmt->truncate($this->label(TpSusp::class, $tribMun->exigSusp?->tpSusp ?? ''), 40);
        $processo = $this->dash($tribMun->exigSusp?->nProcesso ?? '');
        $beneficio = $this->fmt->truncate($this->label(TipoBeneficioMunicipal::class, $valores->tpBM), 40);
        $calculoBm = $this->money($valores->vCalcBM !== '' ? $valores->vCalcBM : ($bm?->vRedBCBM ?? ''));
        $deducoes = $totalDeducoes === null ? '-' : $this->fmt->currency($totalDeducoes);
        $descIncond = $this->money($vDescIncond);

        return [
            'tributacao_issqn' => $this->label(TribISSQN::class, $tribMun->tribISSQN),
            'incidencia' => $this->placeWithCountry($inf->xLocIncid, $inf->cLocIncid, $tribMun->cPaisResult),
            'regime_especial' => $regime,
            'tipo_imunidade' => $imunidade,
            'suspensao' => $suspensao,
            'processo_suspensao' => $processo,
            'beneficio_municipal' => $beneficio,
            'calculo_bm' => $calculoBm,
            'total_deducoes' => $deducoes,
            'desconto_incondicionado' => $descIncond,
            // Nota 5: a linha só sai quando todos os campos dela estão sem dado no XML.
            'exibir_linha_regime' => $this->anyData([$regime, $imunidade, $suspensao, $processo]),
            'exibir_linha_beneficio' => $this->anyData([$beneficio, $calculoBm, $deducoes, $descIncond]),
            'bc_issqn' => $this->money($valores->vBC !== '' ? $valores->vBC : $tribMun->vBC),
            'aliquota' => $this->fmt->percent($valores->pAliqAplic !== '' ? $valores->pAliqAplic : $tribMun->pAliq),
            'retencao_issqn' => $this->label(TpRetISSQN::class, $tribMun->tpRetISSQN),
            'issqn_apurado' => $this->money($valores->vISSQN !== '' ? $valores->vISSQN : $tribMun->vISSQN),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function ibsCbs(NFSe $nfse): array
    {
        $inf = $nfse->infNFSe;
        $infDps = $inf->DPS->infDPS;
        $ibs = $inf->IBSCBS;
        $dps = $infDps->IBSCBS;
        $sit = $dps?->valores->trib->gIBSCBS;
        $uf = $ibs?->valores->uf;
        $mun = $ibs?->valores->mun;
        $fed = $ibs?->valores->fed;
        $totais = $ibs?->totCIBS;
        $piscofins = $infDps->valores->trib->tribFed?->piscofins;
        $descontos = is_array($infDps->valores->vDescCondIncond) ? $infDps->valores->vDescCondIncond : [];

        // "Exclusões e reduções da base de cálculo" é o somatório de vDescIncond, vCalcReeRepRes,
        // vISSQN, vPIS e vCOFINS (item 2.4.5).
        $exclusoes = $ibs === null ? null : $this->sum(
            (string) ($descontos['vDescIncond'] ?? $infDps->valores->trib->tribMun->vDescIncond),
            $ibs->valores->vCalcReeRepRes,
            $inf->valores->vISSQN !== '' ? $inf->valores->vISSQN : $infDps->valores->trib->tribMun->vISSQN,
            $piscofins?->vPis ?? '',
            $piscofins?->vCofins ?? '',
        ) ?? 0.0;

        return [
            'cst_classtrib' => $this->slashed([$sit?->CST ?? '', $sit?->cClassTrib ?? '']),
            'incidencia' => $this->slashed([
                $dps?->cIndOp ?? '',
                $ibs?->cLocalidadeIncid ?? '',
                $ibs?->xLocalidadeIncid ?? '',
                Municipios::uf($ibs?->cLocalidadeIncid ?? ''),
            ]),
            'exclusoes' => $exclusoes === null ? '-' : $this->fmt->currency($exclusoes),
            'bc' => $this->money($ibs?->valores->vBC ?? ''),
            'reducao_aliquota' => $this->slashed([
                $this->fmt->percent($uf?->pRedAliqUF ?? ''),
                $this->fmt->percent($mun?->pRedAliqMun ?? ''),
                $this->fmt->percent($fed?->pRedAliqCBS ?? ''),
            ]),
            'aliquota_ibs' => $this->slashed([
                $this->fmt->percent($uf?->pIBSUF ?? ''),
                $this->fmt->percent($mun?->pIBSMun ?? ''),
            ]),
            'aliquota_efetiva_mun' => $this->fmt->percent($mun?->pAliqEfetMun ?? ''),
            'valor_mun' => $this->money($totais?->gIBS->gIBSMunTot->vIBSMun ?? ''),
            'aliquota_efetiva_uf' => $this->fmt->percent($uf?->pAliqEfetUF ?? ''),
            'valor_uf' => $this->money($totais?->gIBS->gIBSUFTot->vIBSUF ?? ''),
            'valor_ibs' => $this->money($totais?->gIBS->vIBSTot ?? ''),
            'aliquota_cbs' => $this->fmt->percent($fed?->pCBS ?? ''),
            'aliquota_efetiva_cbs' => $this->fmt->percent($fed?->pAliqEfetCBS ?? ''),
            'valor_cbs' => $this->money($totais?->gCBS->vCBS ?? ''),
        ];
    }

    private function totalIbsCbs(NFSe $nfse): string
    {
        $totais = $nfse->infNFSe->IBSCBS?->totCIBS;
        $total = $totais === null ? null : $this->sum($totais->gIBS->vIBSTot, $totais->gCBS->vCBS);

        return $total === null ? '-' : $this->fmt->currency($total);
    }

    /**
     * Une os campos de informações complementares na ordem da NT, separados por pipes, e fecha com a linha
     * fixa de Totais Aproximados dos Tributos (nota 10). O limite de 2000 caracteres corta só a primeira parte.
     *
     * @param  array{federais: mixed, estaduais: mixed, municipais: mixed}  $totaisTributos
     */
    private function informacoesComplementares(NFSe $nfse, array $totaisTributos): string
    {
        $inf = $nfse->infNFSe;
        $infDps = $inf->DPS->infDPS;
        $serv = $infDps->serv;
        $compl = $serv->infoCompl;
        $pTot = $infDps->valores->trib->totTrib->pTotTrib;

        $parts = [];
        $add = function (string $label, string $value) use (&$parts): void {
            if (trim($value) !== '') {
                $parts[] = $label . trim($value);
            }
        };

        $add('Inf. Cont.: ', $compl?->xInfComp ?? '');
        $add('NFS-e Subst.: ', $infDps->subst?->chSubstda ?? '');
        $add('Doc. Ref.: ', $compl?->docRef ?? '');
        $add('Cod. Obra: ', $serv->obra?->cObra ?? '');
        $add('Insc. Imob.: ', $serv->obra?->inscImobFisc ?? ($infDps->IBSCBS?->imovel?->inscImobFisc ?? ''));
        $add('Cod. Evt.: ', $serv->atvEvento?->idAtvEvt ?? '');
        $add('Doc. Tec.: ', $compl?->idDocTec ?? '');
        $add('Núm. Ped.: ', $compl?->xPed ?? '');
        $add('Item Ped.: ', $compl?->gItemPed?->xItemPed ?? '');
        $add('Inf. A.T.M.: ', $inf->xOutInf);

        if (is_array($infDps->valores->trib->totTrib->vTotTrib) && $totaisTributos['federais'] !== null) {
            $valor = fn(mixed $v): string => $this->money((string) ($v ?? ''));
            $valores = [$valor($totaisTributos['federais']), $valor($totaisTributos['estaduais']), $valor($totaisTributos['municipais'])];
        } elseif ($pTot !== null) {
            $valores = [$this->fmt->percent($pTot->pTotTribFed), $this->fmt->percent($pTot->pTotTribEst), $this->fmt->percent($pTot->pTotTribMun)];
        } else {
            $valores = ['-', '-', '-'];
        }

        $totais = "Totais Aproximados dos Tributos cfe. Lei nº 12.741/2012: Federais: {$valores[0]}; Estaduais: {$valores[1]}; Municipais: {$valores[2]};";
        $livre = 2000 - mb_strlen($totais) - 3;
        $texto = $this->fmt->truncate(implode(' | ', $parts), max($livre, 0));

        return $texto === '' ? $totais : $texto . ' | ' . $totais;
    }

    /**
     * Dados de pessoa (prestador, tomador, intermediário ou destinatário) no formato dos blocos da NT.
     *
     * @param  array<string, string>|null  $address
     * @return array<string, string>
     */
    private function person(string $doc, string $im, string $fone, string $nome, string $email, ?array $address, string $cityHint = ''): array
    {
        $address ??= [];
        $cMun = $address['cMun'] ?? '';
        $cep = $address['cep'] ?? '';

        if (($address['cEndPost'] ?? '') !== '') {
            // Endereço no exterior: não há código IBGE.
            $municipio = $this->slashed([$address['xCidade'] ?? '', $address['xEstProvReg'] ?? ''], true);
            $ibgeCep = $address['cEndPost'];
        } else {
            $municipio = $this->slashed([
                $cityHint !== '' ? $cityHint : ($cMun !== '' ? (Municipios::name($cMun) ?: $cMun) : ''),
                ($address['uf'] ?? '') ?: Municipios::uf($cMun),
            ], true);
            $ibgeCep = $this->slashed([$cMun, $cep !== '' ? $this->fmt->cepNt($cep) : ''], true);
        }

        $endereco = implode(', ', array_filter([
            trim(($address['xLgr'] ?? '') . ', ' . ($address['nro'] ?? ''), ', '),
            $address['xCpl'] ?? '',
            $address['xBairro'] ?? '',
        ], fn(string $part): bool => $part !== ''));

        return [
            'cnpj_cpf' => $this->document($doc),
            'im' => $this->dash($im),
            'telefone' => $this->fmt->phone($fone),
            'nome' => $this->fmt->truncate($this->dash($nome), 80),
            'municipio' => $municipio,
            'ibge_cep' => $ibgeCep,
            'endereco' => $this->fmt->truncate($this->dash($endereco), 80),
            'email' => $this->dash(strtolower($email)),
        ];
    }

    /**
     * @return array<string, string>|null
     */
    private function address(?Endereco $end): ?array
    {
        if ($end === null) {
            return null;
        }

        return [
            'xLgr' => $end->xLgr,
            'nro' => $end->nro,
            'xCpl' => $end->xCpl,
            'xBairro' => $end->xBairro,
            'cMun' => $end->endNac?->cMun ?? '',
            'cep' => $end->endNac?->CEP ?? '',
            'cEndPost' => $end->endExt?->cEndPost ?? '',
            'xCidade' => $end->endExt?->xCidade ?? '',
            'xEstProvReg' => $end->endExt?->xEstProvReg ?? '',
        ];
    }

    /**
     * @return array<string, string>|null
     */
    private function emitAddress(EnderecoEmitente $end): ?array
    {
        if ($end->xLgr === '' && $end->cMun === '' && $end->CEP === '') {
            return null;
        }

        return [
            'xLgr' => $end->xLgr,
            'nro' => $end->nro,
            'xCpl' => $end->xCpl,
            'xBairro' => $end->xBairro,
            'cMun' => $end->cMun,
            'uf' => $end->UF,
            'cep' => $end->CEP,
        ];
    }

    /**
     * "Município / UF / País" do local de prestação e de incidência. O código de país de 2 dígitos é BR
     * para município brasileiro; para o exterior vem do próprio XML.
     */
    private function placeWithCountry(string $name, string $cMun, string $country): string
    {
        $uf = $cMun !== '' ? Municipios::uf($cMun) : '';
        $country = $country !== '' ? $country : ($cMun !== '' ? 'BR' : '');

        return $this->slashed([$name, $uf, $country], true);
    }

    /**
     * Junta partes com " / ". Partes vazias viram "-" e, se todas forem vazias, sai um único "-".
     * Com $skipEmpty as partes vazias são omitidas em vez de virarem "-".
     *
     * @param  array<int, string>  $parts
     */
    private function slashed(array $parts, bool $skipEmpty = false): string
    {
        $parts = array_map(static fn(string $p): string => $p === '-' ? '' : $p, $parts);

        if (implode('', $parts) === '') {
            return '-';
        }

        if ($skipEmpty) {
            return implode(' / ', array_filter($parts, static fn(string $p): bool => $p !== ''));
        }

        return implode(' / ', array_map(static fn(string $p): string => $p === '' ? '-' : $p, $parts));
    }

    private function finalidade(string $code): string
    {
        return match ($code) {
            '' => '-',
            '0' => 'NFS-e regular',
            default => $code,
        };
    }

    /**
     * CNPJ/CPF formatados; NIF e demais identificadores alfanuméricos saem como vieram.
     */
    private function document(string $doc): string
    {
        if ($doc === '') {
            return '-';
        }

        return preg_match('/^[\d.\-\/]+$/', $doc) === 1 ? $this->fmt->cnpjCpf($doc) : $doc;
    }

    private function dash(string $value): string
    {
        $value = trim($value);

        return $value === '' ? '-' : $value;
    }

    private function money(string $value): string
    {
        return $this->fmt->currency($value);
    }

    /**
     * Soma os valores informados; null quando nenhum foi informado.
     */
    private function sum(string ...$values): ?float
    {
        $sum = 0.0;
        $any = false;

        foreach ($values as $value) {
            if ($value !== '') {
                $sum += (float) $value;
                $any = true;
            }
        }

        return $any ? $sum : null;
    }

    /**
     * @param  array<int, string>  $values
     */
    private function anyData(array $values): bool
    {
        foreach ($values as $value) {
            if ($value !== '-' && $value !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Rótulo de um enum (labelFor ou, com $method, a partir do valor numérico); "-" para código vazio.
     *
     * @param  class-string  $enum
     */
    private function label(string $enum, string $code, string $method = 'labelFor'): string
    {
        if ($code === '') {
            return '-';
        }

        if ($method === 'label') {
            $case = $enum::tryFrom((int) $code);

            return $case ? $case->label() : '-';
        }

        return $enum::labelFor($code);
    }

    private function competenciaAte(string $dCompet, int $ano): bool
    {
        if ($dCompet === '') {
            return true;
        }

        try {
            return (int) (new \DateTimeImmutable($dCompet))->format('Y') <= $ano;
        } catch (\Exception) {
            return true;
        }
    }

    /**
     * Gera QR Code como data URI SVG
     */
    private function generateQrCode(string $chaveAcesso): string
    {
        $url = self::URL_CONSULTA_PUBLICA . $chaveAcesso;

        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd(),
        );
        $writer = new Writer($renderer);
        $svg = $writer->writeString($url);

        // Retorna como SVG embutido em data URI
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
