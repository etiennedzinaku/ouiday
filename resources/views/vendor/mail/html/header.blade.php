@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
{{-- Marque OuiDay en lettres (aucune image distante : mieux affichée par les messageries). --}}
{!! $slot !!}
</a>
</td>
</tr>
