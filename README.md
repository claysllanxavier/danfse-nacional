# DANFSe Nacional

Biblioteca PHP para geração de PDF do DANFSe (Documento Auxiliar da Nota Fiscal de Serviços eletrônica) a partir do XML da NFS-e Padrão Nacional.

A biblioteca recebe o XML de uma NFS-e autorizada e devolve o conteúdo binário de um PDF em A4 retrato, sem nenhuma dependência de framework. Pode ser usada em projetos Laravel, Symfony, ou em scripts PHP puro.

O documento segue o **DANFSe v2.0** da [Nota Técnica SE/CGNFS-e nº 008/2026](https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/rtc/nt-008-se-cgnfse-danfse-20260505.pdf). A API de geração do DANFSe do Ambiente Nacional é suspensa em 1º de julho de 2026 e a NT passa a servir de base para os softwares emissores. O layout inclui os campos da reforma tributária (IBS e CBS).

Nas NFS-e do ambiente de Homologação (`tpAmb = 2`), o cabeçalho traz, em vermelho, a expressão "NFS-e SEM VALIDADE JURÍDICA", exigida pela NT, além de uma marca d’água adicional "HOMOLOGAÇÃO" para diferenciar os PDFs de teste dos emitidos em Produção.

## Exemplos

- [DANFSe - Produção](examples/danfse.pdf)
- [DANFSe - Homologação](examples/danfse-homologacao.pdf)

## Requisitos

PHP 8.1 ou superior com as extensões `simplexml`, `mbstring` e `fileinfo` habilitadas.

## Instalação

```bash
composer require andrevabo/danfse-nacional
```

## Uso básico

O caminho mais direto é passar o XML e receber o PDF em uma única chamada.

```php
use DanfseNacional\DanfseGenerator;

$xml = file_get_contents('nfse_autorizada.xml');

$generator = new DanfseGenerator();
$pdf = $generator->generateFromXml($xml);

file_put_contents('danfse.pdf', $pdf);
```

## Logo da empresa

Por padrão, o cabeçalho do documento exibe o logo incluído no pacote. Para substituí-lo pelo logo da empresa, informe o caminho do arquivo de imagem via `logoPath`. A biblioteca detecta o MIME type e monta o data URI automaticamente.

```php
use DanfseNacional\DanfseGenerator;
use DanfseNacional\Config\DanfseConfig;

$config = new DanfseConfig(logoPath: '/caminho/para/logo.png');
$generator = new DanfseGenerator($config);

$pdf = $generator->generateFromXml($xml);
```

Para suprimir o logo completamente, passe `false`.

```php
$config = new DanfseConfig(logoPath: false);
```

Caso o dado já esteja disponível como data URI (por exemplo, quando o logo é armazenado em banco de dados), é possível fornecê-lo diretamente via `logoDataUri`. Se ambos `logoDataUri` e `logoPath` forem informados, `logoDataUri` tem precedência. `logoPath: false` sempre suprime o logo, independente de `logoDataUri`.

```php
$config = new DanfseConfig(logoDataUri: 'data:image/png;base64,...');
```

## Layout (NT 008/2026)

O PDF ocupa uma única página A4 em retrato, com os blocos na ordem do Anexo I da NT:

1. **Cabeçalho:** logomarca da NFS-e, "DANFSe v2.0", município do emitente, ambiente gerador e tipo de ambiente. O município não é impresso para códigos de tributação nacional iniciados em 99.
2. **Identificação da NFS-e:** chave de acesso, número, competência, emissão da NFS-e e da DPS, emitente, situação, finalidade e QR Code da consulta pública.
3. **Prestador / Fornecedor, Tomador / Adquirente, Destinatário e Intermediário da operação.** Quando o XML não traz os dados, o bloco vira uma faixa: "… NÃO IDENTIFICADO NA NFS-e" ou, se `indDest = 0`, "O DESTINATÁRIO É O PRÓPRIO TOMADOR/ADQUIRENTE DA OPERAÇÃO".
4. **Serviço prestado**, **Tributação municipal (ISSQN)** e **Tributação federal (exceto CBS)**. As linhas opcionais do ISSQN só saem quando todos os campos delas estão vazios; a linha de PIS/COFINS só é impressa para competência até 2026.
5. **Tributação IBS/CBS**, preenchida com os grupos `IBSCBS` da DPS e da NFS-e.
6. **Valor total da NFS-e**, com o total do IBS/CBS e o valor líquido + IBS/CBS.
7. **Informações complementares:** os campos preenchidos separados por pipes (`|`), na ordem da NT, terminando na linha fixa "Totais Aproximados dos Tributos cfe. Lei nº 12.741/2012". O texto é cortado com reticências ao passar de 2000 caracteres, sem perder a linha dos totais.
8. **Canhoto** (opcional).

Campo sem informação no XML é impresso como `-`, e textos acima do tamanho máximo de cada campo terminam em reticências, como manda a NT.

### Cancelada e substituída

O XML da NFS-e não registra cancelamento nem substituição. Para imprimir a marca d’água "CANCELADA" ou "SUBSTITUÍDA" (itens 2.5.1 e 2.5.2 da NT), informe a situação ao gerar o PDF:

```php
use DanfseNacional\Config\DanfseConfig;
use DanfseNacional\Enums\StatusDocumento;

$config = new DanfseConfig(status: StatusDocumento::CANCELADA);
```

### Canhoto

O canhoto é opcional na NT. Para suprimi-lo, use `canhoto: false`; o espaço vira área do bloco de informações complementares.

```php
$config = new DanfseConfig(canhoto: false);
```

### Fontes

A NT pede Arial nos títulos e Microsoft Sans Serif no conteúdo. O CSS já declara essa ordem, mas o dompdf só usa a Microsoft Sans Serif se ela estiver registrada; sem isso o conteúdo sai em Arial (Helvetica).

## Identificação do município

> Extensão da biblioteca, fora da NT. O nome do município do emitente já sai no cabeçalho a partir do XML; o bloco abaixo só acrescenta, de forma opcional, o brasão e os dados da secretaria.

Por padrão nada é acrescentado. Para exibir o brasão, a secretaria e o e-mail de contato no canto direito do cabeçalho, configure `MunicipalityBranding` com o nome do município, a secretaria responsável e o e-mail de contato. O logotipo do município segue a mesma convenção: aceita caminho de arquivo ou data URI.

```php
use DanfseNacional\DanfseGenerator;
use DanfseNacional\Config\DanfseConfig;
use DanfseNacional\Config\MunicipalityBranding;

$config = new DanfseConfig(
    logoPath: '/caminho/para/logo-empresa.png',
    municipality: new MunicipalityBranding(
        name: 'Prefeitura de Niterói',
        department: 'Secretaria Municipal de Fazenda',
        email: 'iss@fazenda.niteroi.rj.gov.br',
        logoPath: '/caminho/para/logo-prefeitura.png',
    ),
);

$generator = new DanfseGenerator($config);
$pdf = $generator->generateFromXml($xml);
```

## Geração em dois passos

É possível acessar o método `parseXml()` para obter um objeto `DanfseNacional\Dto\NFSe` com os dados da NFS-e antes de gerar o PDF.

```php
use DanfseNacional\DanfseGenerator;

$generator = new DanfseGenerator();

$nfse = $generator->parseXml($xml);

// Acessa os dados tipados via DTOs
$numeroNfse = $nfse->infNFSe->nNFSe;
$cnpjEmitente = $nfse->infNFSe->emit->CNPJ;
$valorLiquido = $nfse->infNFSe->valores->vLiq;
$descricaoServico = $nfse->infNFSe->DPS->infDPS->serv->cServ->xDescServ;

$pdf = $generator->generatePdf($nfse);
```

## Geração do HTML intermediário

Para inspecionar o HTML gerado antes da renderização, útil em testes e depuração, use `generateHtml()`.

```php
use DanfseNacional\DanfseGenerator;

$generator = new DanfseGenerator();
$nfse = $generator->parseXml($xml);

$html = $generator->generateHtml($nfse);
```

## Entrega da resposta em aplicações web

Em vez de salvar o arquivo em disco, o conteúdo binário do PDF pode ser enviado diretamente como resposta HTTP.

```php
// PHP puro
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="danfse.pdf"');
echo $pdf;

// Laravel
return response($pdf, 200, [
    'Content-Type' => 'application/pdf',
    'Content-Disposition' => 'inline; filename="danfse.pdf"',
]);
```

## Estrutura dos dados mapeados

O método `parseXml()` retorna um objeto `DanfseNacional\Dto\NFSe` com propriedades tipadas e `readonly`. A hierarquia segue a estrutura do XML da NFS-e Nacional:

```
NFSe
└── InfNFSe
    ├── emit (Emitente)
    │   └── enderNac (EnderecoEmitente)
    ├── valores (ValoresNFSe)
    ├── IBSCBS (IbsCbsNfse)
    │   ├── valores (IbsCbsValores)
    │   │   └── uf / mun / fed (IbsCbsAliquotaUf / Mun / Fed)
    │   └── totCIBS (IbsCbsTotais)
    │       └── gIBS (TotalIbs) / gCBS (TotalCbs)
    └── DPS (Dps)
        └── infDPS (InfDPS)
            ├── subst (Substituicao)
            ├── IBSCBS (IbsCbsDps)
            │   ├── dest (Destinatario)
            │   └── valores → trib → gIBSCBS (IbsCbsSitClas)
            ├── prest (Prestador)
            │   └── regTrib (RegTrib)
            ├── toma (Tomador)
            │   └── end (Endereco)
            │       └── endNac (EnderecoNacional)
            ├── interm (Intermediario)
            │   └── end (Endereco)
            ├── serv (Servico)
            │   ├── locPrest (LocPrest)
            │   ├── cServ (CServ)
            │   ├── obra (Obra) / atvEvento (AtvEvento)
            │   └── infoCompl (InfoCompl)
            └── valores (Valores)
                ├── vServPrest (VServPrest)
                └── trib (Tributacao)
                    ├── tribMun (TribMunicipal)
                    │   └── exigSusp (ExigSuspensa) / BM (BeneficioMunicipal)
                    ├── tribFed (TribFederal)
                    │   └── piscofins (PisCofins)
                    └── totTrib (TotTrib)
                        └── pTotTrib (TotTribPercent)
```

Todos os campos opcionais no esquema da NFS-e são representados como propriedades `nullable` ou com valor padrão de string vazia, portanto o acesso nunca lança exceções por campo ausente.

## Dependências

A biblioteca depende exclusivamente de pacotes sem acoplamento a frameworks:

`dompdf/dompdf` para renderização do HTML em PDF, `cuyz/valinor` para o mapeamento seguro do array XML para os DTOs tipados, e `bacon/bacon-qr-code` para a geração do QR Code de consulta pública.

## Testes

```bash
composer install
./vendor/bin/phpunit
```
