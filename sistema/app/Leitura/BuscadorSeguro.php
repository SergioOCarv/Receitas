<?php

namespace App\Leitura;

use Closure;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;
use Psr\Http\Message\UriInterface;

/**
 * Abre na internet um link que veio de fora (passo 51). O servidor fica na rede de casa: sem estas
 * conferências, um link poderia fazê-lo abrir o roteador, o banco ou outro computador daqui.
 */
class BuscadorSeguro
{
    private const PORTAS = ['http' => 80, 'https' => 443];

    private const REDIRECIONAMENTOS = 5;

    private const SEGUNDOS = 20;

    private const MAXIMO_DA_PAGINA = 5 * 1024 * 1024;

    private const MAXIMO_DA_IMAGEM = 15 * 1024 * 1024;

    /** @param  ?Closure(string): list<string>  $resolver  os IPs de um nome */
    public function __construct(
        private readonly TransporteCurl $transporte = new TransporteCurl,
        private readonly ?Closure $resolver = null,
    ) {}

    /** @throws FalhaDeLeitura */
    public function pagina(string $link): RespostaHttp
    {
        return $this->abrir($link, self::MAXIMO_DA_PAGINA);
    }

    /**
     * Quem usa ainda confere se é mesmo uma imagem, pelo App\Support\LeitorDeImagem.
     *
     * @throws FalhaDeLeitura
     */
    public function imagem(string $link): RespostaHttp
    {
        return $this->abrir($link, self::MAXIMO_DA_IMAGEM);
    }

    private function abrir(string $link, int $maximo): RespostaHttp
    {
        $prazo = microtime(true) + self::SEGUNDOS;
        $uri = $this->uri($link);

        for ($voltas = 0; $voltas <= self::REDIRECIONAMENTOS; $voltas++) {
            [$host, $porta] = $this->conferirEndereco($uri);
            $uri = $uri->withHost($host)->withFragment('');
            $ips = $this->ipsConferidos($host);

            // A busca do nome também gasta o prazo.
            $resta = $prazo - microtime(true);
            if ($resta <= 0) {
                throw new FalhaDeLeitura('O site demorou demais para responder.');
            }

            $resposta = $this->transporte->pedir((string) $uri, $host, $porta, $ips, $maximo, $resta);

            if ($resposta->status >= 300 && $resposta->status < 400 && $resposta->destino) {
                $uri = UriResolver::resolve($uri, $this->uri($resposta->destino));

                continue;
            }

            $this->conferirStatus($resposta->status);

            return new RespostaHttp($resposta->status, $resposta->tipo, null, $resposta->corpo, (string) $uri);
        }

        throw new FalhaDeLeitura('O link dá voltas demais e não chega na página.');
    }

    private function uri(string $link): UriInterface
    {
        try {
            return new Uri($link);
        } catch (InvalidArgumentException) {
            throw $this->proibido();
        }
    }

    /** @return array{string, int} o nome do site, sem acentos, e a porta */
    private function conferirEndereco(UriInterface $uri): array
    {
        $porta = self::PORTAS[$uri->getScheme()] ?? null;
        $host = $uri->getHost() === '' ? false : idn_to_ascii($uri->getHost());

        // Só nomes completos ("site.com"). IP escrito de qualquer jeito (127.1, 2130706433, 0x7f.0.0.1,
        // [::1]) não termina em letras, e os contêineres vizinhos ("banco") não têm ponto.
        if (! $porta || ! $host || $uri->getUserInfo() !== '' || ($uri->getPort() ?? $porta) !== $porta
            || ! preg_match('/^(?:[a-z0-9_](?:[a-z0-9_-]*[a-z0-9_])?\.)+(?:[a-z]{2,}|xn--[a-z0-9-]+)$/D', $host)) {
            throw $this->proibido();
        }

        return [$host, $porta];
    }

    /** @return list<string> */
    private function ipsConferidos(string $host): array
    {
        // Só IPv4: os aparelhos de casa podem ter IPv6 público, que não dá para distinguir da internet.
        // O ponto no fim impede que o nome seja completado com o domínio da rede.
        $ips = $this->resolver ? ($this->resolver)($host) : (gethostbynamel("{$host}.") ?: []);

        if ($ips === []) {
            throw new FalhaDeLeitura('O site não respondeu.');
        }

        foreach ($ips as $ip) {
            if (! self::daInternet($ip)) {
                throw $this->proibido();
            }
        }

        return $ips;
    }

    private static function daInternet(string $ip): bool
    {
        // O filtro cobre a rede de casa, o próprio servidor, o Tailscale (100.64/10) e os reservados;
        // de 224 em diante são endereços de grupo (multicast).
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) !== false
            && (int) $ip < 224;
    }

    private function conferirStatus(int $status): void
    {
        match (true) {
            $status >= 200 && $status < 300 => null,
            in_array($status, [401, 403, 429, 451], true) => throw new FalhaDeLeitura('O site não deixou o app ler a página.'),
            in_array($status, [404, 410], true) => throw new FalhaDeLeitura('A página não existe mais.'),
            default => throw new FalhaDeLeitura('O site está com problema. Tente de novo mais tarde.'),
        };
    }

    private function proibido(): FalhaDeLeitura
    {
        return new FalhaDeLeitura('O app não pode abrir esse endereço.');
    }
}
