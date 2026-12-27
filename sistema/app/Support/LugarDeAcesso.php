<?php

namespace App\Support;

use Illuminate\Http\Request;

/** De onde vem o acesso, para os limites de tentativas: o IPv4 inteiro ou a faixa /64 do IPv6, que é de uma casa só. */
final class LugarDeAcesso
{
    public static function de(Request $request): string
    {
        $ip = (string) $request->ip();
        $bytes = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? inet_pton($ip) : false;

        // "::ffff:1.2.3.4" é um IPv4 escrito como IPv6: a faixa dele juntaria todo mundo.
        if ($bytes === false || str_starts_with($bytes, str_repeat("\0", 10)."\xff\xff")) {
            return $ip;
        }

        return inet_ntop(substr($bytes, 0, 8).str_repeat("\0", 8)).'/64';
    }
}
