<?php

declare(strict_types=1);

namespace App\Services\Nfse\Dps;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use DOMDocument;
use DOMElement;

/**
 * Traduz `DadosDps` para o XML da DPS, leiaute 1.01 (ESPECIFICACAO §9).
 *
 * Regras do leiaute que moldam o XML (Anexo I, 24/11/2026):
 * - namespace padrão, sem prefixo (E1228); UTF-8 (E1229);
 * - prestador emitente não leva nome nem endereço (E0121, E0128);
 * - Simples ME/EPP: opSimpNac 3 com regApTribSN (E0166) e tributos aproximados
 *   pelo percentual do Simples, pTotTribSN (E0712);
 * - tomador com CNPJ/CPF leva o nome (E0233);
 * - indDest 0 (destinatário = tomador) sem o grupo dest, que é proibido nesse caso.
 * Nenhuma regra de negócio do sistema fica aqui: ela já veio decidida em `DadosDps`.
 */
final class MontadorDps
{
    public const string NAMESPACE = 'http://www.sped.fazenda.gov.br/nfse';

    private DOMDocument $doc;

    public function __construct(
        private readonly VarianteLeiauteEnum $variante,
        private readonly string $versaoLeiaute,
        private readonly string $versaoAplicativo,
        private readonly string $tipoAmbiente,
    ) {}

    /** Montador com o leiaute, a versão e o tpAmb configurados para o ambiente (config/nfse.php). */
    public static function paraAmbiente(AmbienteEmissaoEnum $ambiente): self
    {
        $config = (array) config("nfse.ambientes.{$ambiente->value}");

        return new self(
            VarianteLeiauteEnum::from((string) $config['leiaute']),
            (string) config('nfse.versao_leiaute'),
            (string) config('nfse.versao_aplicativo'),
            (string) $config['tp_amb'],
        );
    }

    /** @return array{id: string, xml: string} XML ainda sem assinatura */
    public function montar(DadosDps $d): array
    {
        $this->doc = new DOMDocument('1.0', 'UTF-8');
        $id = IdentificadorDps::de($d->municipioEmissor, $d->cnpjPrestador, $d->serie, $d->numero);

        $dps = $this->doc->createElementNS(self::NAMESPACE, 'DPS');
        $dps->setAttribute('versao', $this->versaoLeiaute);
        $this->doc->appendChild($dps);

        $inf = $this->filho($dps, 'infDPS');
        $inf->setAttribute('Id', $id);
        $this->filho($inf, 'tpAmb', $this->tipoAmbiente);
        $this->filho($inf, 'dhEmi', $d->emitidaEm->format('Y-m-d\TH:i:sP'));
        $this->filho($inf, 'verAplic', $this->versaoAplicativo);
        $this->filho($inf, 'serie', ltrim($d->serie, '0') ?: '0');
        $this->filho($inf, 'nDPS', (string) $d->numero);
        $this->filho($inf, 'dCompet', $d->competencia);
        // 1 = o próprio prestador emite (o único caso do produto).
        $this->filho($inf, 'tpEmit', '1');
        if ($this->variante->informaFinalidade()) {
            // 0 = NFS-e regular.
            $this->filho($inf, 'finNFSe', '0');
        }
        $this->filho($inf, 'cLocEmi', $d->municipioEmissor);
        if ($d->substituicao !== null) {
            $subst = $this->filho($inf, 'subst');
            $this->filho($subst, 'chSubstda', $d->substituicao->chaveSubstituida);
            $this->filho($subst, 'cMotivo', $d->substituicao->codigoMotivo);
            $this->filho($subst, 'xMotivo', $d->substituicao->motivo);
        }

        $this->prestador($inf, $d);
        if ($d->tomador !== null) {
            $this->tomador($inf, $d->tomador);
        }
        if ($this->variante->informaDestinatario()) {
            // 0 = o destinatário é o próprio tomador. O produto não emite para terceiro destinatário.
            $this->filho($inf, 'indDest', '0');
        }
        $this->servico($inf, $d);
        $this->valores($inf, $d);

        return ['id' => $id, 'xml' => (string) $this->doc->saveXML()];
    }

    private function prestador(DOMElement $inf, DadosDps $d): void
    {
        $prest = $this->filho($inf, 'prest');
        $this->filho($prest, 'CNPJ', $d->cnpjPrestador);
        if ($d->inscricaoMunicipal !== null && $d->inscricaoMunicipal !== '') {
            $this->filho($prest, 'IM', $d->inscricaoMunicipal);
        }

        $regTrib = $this->filho($prest, 'regTrib');
        // 3 = optante ME/EPP; 1 = tributos federais e municipal apurados pelo Simples.
        $this->filho($regTrib, 'opSimpNac', '3');
        $this->filho($regTrib, 'regApTribSN', '1');
        // 0 = nenhum regime especial (com regime especial a alíquota não pode ir, E0604).
        $this->filho($regTrib, 'regEspTrib', '0');
    }

    private function tomador(DOMElement $inf, TomadorDps $t): void
    {
        $toma = $this->filho($inf, 'toma');
        $this->filho($toma, $t->ehCnpj() ? 'CNPJ' : 'CPF', $t->documento);
        $this->filho($toma, 'xNome', $t->nome);

        if ($t->endereco !== null) {
            $end = $this->filho($toma, 'end');
            $nac = $this->filho($end, 'endNac');
            $this->filho($nac, 'cMun', $t->endereco->municipioIbge);
            $this->filho($nac, 'CEP', $t->endereco->cep);
            $this->enderecoSimples($end, $t->endereco);
        }

        if ($t->email !== null && $t->email !== '') {
            $this->filho($toma, 'email', $t->email);
        }
    }

    private function servico(DOMElement $inf, DadosDps $d): void
    {
        $serv = $this->filho($inf, 'serv');
        $loc = $this->filho($serv, 'locPrest');
        $this->filho($loc, 'cLocPrestacao', $d->municipioPrestacao);

        $cServ = $this->filho($serv, 'cServ');
        $this->filho($cServ, 'cTribNac', $d->codigoTributacaoNacional);
        if ($this->variante->nbsAntesDaDescricao()) {
            $this->nbs($cServ, $d);
            $this->filho($cServ, 'xDescServ', $d->descricao);
        } else {
            $this->filho($cServ, 'xDescServ', $d->descricao);
            $this->nbs($cServ, $d);
        }

        if ($d->obra !== null) {
            $this->obra($serv, $d->obra);
        }
    }

    private function obra(DOMElement $serv, ObraDps $o): void
    {
        $obra = $this->filho($serv, 'obra');
        if (!blank($o->inscricaoImobiliaria)) {
            $this->filho($obra, 'inscImobFisc', $o->inscricaoImobiliaria);
        }

        if (!blank($o->cno)) {
            $this->filho($obra, 'cObra', $o->cno);

            return;
        }

        // Sem CNO, o endereço da obra (sem o município: vale o local da prestação).
        $end = $this->filho($obra, 'end');
        $this->filho($end, 'CEP', $o->endereco->cep);
        $this->enderecoSimples($end, $o->endereco);
    }

    /** xLgr, nro, xCpl e xBairro, na ordem do leiaute. */
    private function enderecoSimples(DOMElement $end, EnderecoDps $e): void
    {
        $this->filho($end, 'xLgr', $e->logradouro);
        $this->filho($end, 'nro', $e->numero);
        if (!blank($e->complemento)) {
            $this->filho($end, 'xCpl', $e->complemento);
        }
        $this->filho($end, 'xBairro', $e->bairro);
    }

    private function nbs(DOMElement $cServ, DadosDps $d): void
    {
        if ($d->codigoNbs !== null && $d->codigoNbs !== '') {
            $this->filho($cServ, 'cNBS', $d->codigoNbs);
        }
    }

    private function valores(DOMElement $inf, DadosDps $d): void
    {
        $valores = $this->filho($inf, 'valores');
        $vServPrest = $this->filho($valores, 'vServPrest');
        $this->filho($vServPrest, 'vServ', $d->valorServico);

        $trib = $this->filho($valores, 'trib');
        $tribMun = $this->filho($trib, 'tribMun');
        // 1 = operação tributável.
        $this->filho($tribMun, 'tribISSQN', '1');
        // 1 = não retido; 2 = retido pelo tomador (exige tomador identificado, E0204).
        $this->filho($tribMun, 'tpRetISSQN', $d->issRetido ? '2' : '1');

        $totTrib = $this->filho($trib, 'totTrib');
        $this->filho($totTrib, 'pTotTribSN', $d->percentualTributosSimples);
    }

    /** Elemento no namespace da NFS-e, sem prefixo. Texto passa pelo escape do DOM. */
    private function filho(DOMElement $pai, string $nome, ?string $texto = null): DOMElement
    {
        $el = $this->doc->createElementNS(self::NAMESPACE, $nome);
        if ($texto !== null) {
            $el->appendChild($this->doc->createTextNode($texto));
        }
        $pai->appendChild($el);

        return $el;
    }
}
