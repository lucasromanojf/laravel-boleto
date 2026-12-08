<?php

namespace Eduardokum\LaravelBoleto\Boleto\Banco;

use Eduardokum\LaravelBoleto\Util;
use Eduardokum\LaravelBoleto\Boleto\AbstractBoleto;
use Eduardokum\LaravelBoleto\Contracts\Boleto\Boleto;
use Eduardokum\LaravelBoleto\Contracts\Boleto\Boleto as BoletoContract;

/**
 * Boletos do PagBank, registrados pelo BancoSeguro S.A. (banco 081, do grupo PagBank).
 *
 * O PagBank não publica o layout do campo livre. O layout abaixo foi levantado em boletos
 * reais emitidos pelo PagBank, direto e por intermediadores (Safe2Pay):
 * um prefixo fixo de 15 posições, o nosso número com 9 posições e um dígito verificador
 * (módulo 11 das 24 posições anteriores, pesos 2 a 9; resto que resulte em 0, 10 ou 11 vira 1).
 */
class Pagbank extends AbstractBoleto implements BoletoContract
{
    /**
     * Prefixo fixo do campo livre (posições 20 a 34 do código de barras).
     */
    const PREFIXO_CAMPO_LIVRE = '708100010000001';

    /**
     * Código do banco
     *
     * @var string
     */
    protected $codigoBanco = Boleto::COD_BANCO_BANCOSEGURO;

    /**
     * Define as carteiras disponíveis para este banco
     *
     * @var array
     */
    protected $carteiras = ['000'];

    /**
     * Código da carteira impressa nos boletos do PagBank
     *
     * @var string
     */
    protected $carteira = '000';

    public function __construct(array $params = [])
    {
        parent::__construct($params);
        $this->setCamposObrigatorios('numero');
    }

    /**
     * Gera o Nosso Número.
     *
     * @return string
     */
    protected function gerarNossoNumero()
    {
        return Util::numberFormatGeral($this->getNumero(), 9);
    }

    /**
     * Método para gerar o código da posição de 20 a 44
     *
     * @return string
     */
    protected function getCampoLivre()
    {
        if ($this->campoLivre) {
            return $this->campoLivre;
        }

        $campoLivre = self::PREFIXO_CAMPO_LIVRE . Util::numberFormatGeral($this->getNossoNumero(), 9);

        $resto = Util::modulo11($campoLivre, 2, 9, 0);
        $dv = in_array($resto, [0, 10, 11]) ? 1 : $resto;

        return $this->campoLivre = $campoLivre . $dv;
    }

    /**
     * Método onde qualquer boleto deve extender para gerar o código da posição de 20 a 44
     *
     * @param $campoLivre
     *
     * @return array
     */
    public static function parseCampoLivre($campoLivre)
    {
        return [
            'convenio'        => null,
            'agencia'         => null,
            'agenciaDv'       => null,
            'contaCorrente'   => null,
            'contaCorrenteDv' => null,
            'carteira'        => null,
            'nossoNumero'     => substr($campoLivre, 15, 9),
            'nossoNumeroDv'   => substr($campoLivre, 24, 1),
            'nossoNumeroFull' => substr($campoLivre, 15, 9),
        ];
    }
}
