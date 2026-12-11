<?php

namespace App\Support;

/**
 * Lista fixa de tipos de receita (design 5.6), na ordem dos filtros da tela.
 * É a fonte da tabela `tipos` (gravada pela migração das receitas). A tela tem a
 * mesma lista em resources/js/lib/tipos.ts, e o TiposTest confere que as duas batem.
 */
final class Tipos
{
    /** @var array<string, string> slug => nome */
    public const TODOS = [
        'quente' => 'Quente',
        'frio' => 'Frio',
        'gelado' => 'Gelado',
        'assado' => 'Assado',
        'frito' => 'Frito',
        'cozido' => 'Cozido',
        'cru-salada' => 'Cru/salada',
        'bebida' => 'Bebida',
        'doce' => 'Doce',
        'salgado' => 'Salgado',
        'sobremesa' => 'Sobremesa',
        'lanche' => 'Lanche',
        'cafe-da-manha' => 'Café da manhã',
        'prato-principal' => 'Prato principal',
        'acompanhamento' => 'Acompanhamento',
        'molho' => 'Molho',
        'pao-massa' => 'Pão/massa',
        'vegetariano' => 'Vegetariano',
    ];
}
