<?php

namespace App\Avisos;

use App\Consultas\ConsumoDeIa;
use App\Models\Configuracao;
use App\Models\SaldoDeIa;
use App\Support\Dolar;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Throwable;

/** Quando avisar o administrador sobre a IA (passo 63). Textos aprovados pelo Sergio em 2026-12-26. */
class AvisosDeIa
{
    private const FUSO = 'America/Sao_Paulo';

    private const SALDO_BAIXO = 1_000_000; // US$ 1

    private const DIAS_ANTES = 30;

    private const COBRANCA = 'https://platform.claude.com/spending/billing';

    public function __construct(private readonly CaixaDeAvisos $caixa) {}

    /** Chamada pelo bombocado:conferir-avisos. Um aviso com erro não impede os outros. */
    public function conferir(): void
    {
        foreach ([$this->limiteDoMes(...), $this->saldoBaixo(...), $this->chaveVencendo(...)] as $conferencia) {
            try {
                $conferencia();
            } catch (Throwable $erro) {
                report($erro);
            }
        }
    }

    public function semCredito(): void
    {
        $this->caixa->gravar('sem-credito-'.now(self::FUSO)->toDateString(), 'Bom Bocado: API sem crédito, leitura parada', implode("\n", [
            'A API da Anthropic recusou uma leitura por falta de crédito. Enquanto isso não for resolvido, as receitas enviadas ficam como rascunho.',
            '',
            '- Confira o saldo e o limite de gasto da conta: '.self::COBRANCA,
            '- Depois de recarregar, informe o novo saldo na Administração: '.route('admin.painel'),
            '- Nos rascunhos que ficaram sem leitura, toque em "Ler de novo"',
        ]));
    }

    private function limiteDoMes(): void
    {
        $limite = Configuracao::atual()->teto_mensal_microdolares;
        $gasto = ConsumoDeIa::doMes();
        if ($limite === 0 || $gasto * 100 < $limite * 80) {
            return;
        }

        $mes = ConsumoDeIa::nomeDoMes();
        $anoMes = now(self::FUSO)->format('Y-m');
        $valores = [
            "- Gasto em {$mes}: ".Dolar::porExtenso($gasto),
            '- Limite do mês: '.Dolar::porExtenso($limite),
        ];

        if ($gasto < $limite) {
            $this->caixa->gravar("teto-80-{$anoMes}", "Bom Bocado: 80% do limite da IA usado em {$mes}", implode("\n", [
                'O Bom Bocado já usou 80% do limite de gasto com a IA neste mês.',
                '',
                ...$valores,
                '',
                'As receitas continuam sendo lidas. Quando o gasto chegar ao limite, a leitura automática para até o dia 1º.',
                '',
                'Se quiser aumentar o limite, abra a Administração: '.route('admin.painel'),
            ]));

            return;
        }

        $this->caixa->reservar("teto-80-{$anoMes}"); // o de 80% não sai depois, se o limite aumentar
        $this->caixa->gravar("teto-100-{$anoMes}", 'Bom Bocado: limite da IA atingido, leitura parada', implode("\n", [
            'O Bom Bocado chegou ao limite de gasto com a IA neste mês, e a leitura automática parou.',
            '',
            ...$valores,
            '',
            'O que for enviado agora fica como rascunho. A leitura volta no dia 1º, ou assim que você aumentar o limite na Administração: '.route('admin.painel'),
            '',
            'Depois disso, cada pessoa toca em "Ler de novo" nos rascunhos dela.',
        ]));
    }

    private function saldoBaixo(): void
    {
        $saldo = SaldoDeIa::atual();
        $estimado = $saldo?->estimado();
        if ($estimado === null || $estimado >= self::SALDO_BAIXO) {
            return;
        }

        $this->caixa->gravar("saldo-{$saldo->id}", 'Bom Bocado: saldo da API abaixo de US$ 1', implode("\n", [
            'O saldo da API da Anthropic está acabando.',
            '',
            '- Saldo estimado: '.Dolar::porExtenso($estimado),
            '- Último saldo informado: '.Dolar::porExtenso($saldo->valor_microdolares).', em '.$saldo->informado_em->setTimezone(self::FUSO)->format('d/m/Y'),
            '',
            'Confira o saldo real e recarregue, se precisar: '.self::COBRANCA,
            '',
            'Depois, informe o novo saldo na Administração, em "Limites e saldo": '.route('admin.painel'),
        ]));
    }

    private function chaveVencendo(): void
    {
        $data = config('ia.chave_vence_em');
        if (! $data) {
            return;
        }
        // hasFormat recusa também data que não existe, como 31/02.
        if (! Carbon::hasFormat($data, 'Y-m-d')) {
            throw new InvalidArgumentException('IA_CHAVE_VENCE_EM precisa ser uma data AAAA-MM-DD.');
        }

        $vence = Carbon::createFromFormat('!Y-m-d', $data, self::FUSO);
        $dias = (int) round(now(self::FUSO)->startOfDay()->diffInDays($vence));
        if ($dias < 0 || $dias > self::DIAS_ANTES) {
            return;
        }

        $quando = $vence->format('d/m/Y').', '.match ($dias) {
            0 => 'hoje',
            1 => 'daqui a 1 dia',
            default => "daqui a {$dias} dias",
        };
        $this->caixa->gravar("chave-{$data}", 'Bom Bocado: a chave da API vence em '.$vence->format('d/m/Y'), implode("\n", [
            "A chave da API usada pelo Bom Bocado vence em {$quando}. Sem uma chave nova, a leitura automática das receitas para nessa data.",
            '',
            '- Crie a chave nova no console da Anthropic: https://platform.claude.com/',
            '- No .env da produção, troque ANTHROPIC_API_KEY pela chave nova e IA_CHAVE_VENCE_EM pela nova data',
            '- Publique o app de novo, para a troca valer',
        ]));
    }
}
