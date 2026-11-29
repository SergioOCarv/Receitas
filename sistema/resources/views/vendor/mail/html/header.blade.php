@props(['url'])
{{-- Topo dos e-mails do Bom Bocado: só o nome (passo 20). Imagem em e-mail depende de endereço público. --}}
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
{!! $slot !!}
</a>
</td>
</tr>
