<table class="code" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="code-content">
{{ $slot }}
</td>
</tr>
@isset($expiry)
<tr>
<td class="code-expiry"><span aria-hidden="true">◷</span> {{ $expiry }}</td>
</tr>
@endisset
</table>
