<?php

namespace App\Leitura;

/**
 * Uma conexão só, nos IPs já conferidos pelo BuscadorSeguro. Não confere endereço nenhum:
 * quem precisa abrir um link usa o BuscadorSeguro, nunca esta classe direto.
 */
class TransporteCurl
{
    private const CONECTAR_EM_SEGUNDOS = 10;

    /** @param  list<string>  $ips */
    public function pedir(string $endereco, string $host, int $porta, array $ips, int $maximo, float $segundos): RespostaHttp
    {
        $corpo = '';
        $destino = null;
        $grande = false;

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $endereco,
            // Sem isto, o nome seria resolvido de novo e poderia apontar para outro lugar.
            CURLOPT_RESOLVE => ["{$host}:{$porta}:".implode(',', $ips)],
            CURLOPT_PROXY => '',
            CURLOPT_PROTOCOLS_STR => 'http,https',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => self::CONECTAR_EM_SEGUNDOS,
            CURLOPT_TIMEOUT_MS => max(1, (int) ($segundos * 1000)),
            CURLOPT_NOSIGNAL => true,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; BomBocado/1.0)',
            CURLOPT_HTTPHEADER => ['Accept-Language: pt-BR,pt;q=0.9'],
            CURLOPT_HEADERFUNCTION => function ($curl, string $linha) use (&$destino): int {
                if (stripos($linha, 'location:') === 0) {
                    $destino = trim(substr($linha, 9));
                }

                return strlen($linha);
            },
            // Recebe já descompactado: um arquivo pequeno que vira um enorme também é cortado.
            CURLOPT_WRITEFUNCTION => function ($curl, string $pedaco) use (&$corpo, &$grande, $maximo): int {
                if (strlen($corpo) + strlen($pedaco) > $maximo) {
                    $grande = true;

                    return -1;
                }
                $corpo .= $pedaco;

                return strlen($pedaco);
            },
        ]);

        $certo = curl_exec($curl);

        if (! $certo) {
            throw new FalhaDeLeitura(match (true) {
                $grande => 'A página é grande demais para o app ler.',
                curl_errno($curl) === CURLE_OPERATION_TIMEDOUT => 'O site demorou demais para responder.',
                default => 'O site não respondeu.',
            });
        }

        return new RespostaHttp(
            curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
            curl_getinfo($curl, CURLINFO_CONTENT_TYPE) ?: null,
            $destino,
            $corpo,
        );
    }
}
