@props(['url'])
{{-- Text only: Laravel's own header loads its logo when the name is "Laravel". --}}
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
{!! $slot !!}
</a>
</td>
</tr>
