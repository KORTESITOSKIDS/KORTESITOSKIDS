@props(['design' => null, 'title' => null, 'preheader' => null])

@php
    $designAssets = $design ? config('mail.assets.designs.'.$design, []) : [];
    $mediaUrl = rtrim((string) config(($designAssets['use_frontend_assets'] ?? false)
        ? 'app.frontend_url'
        : 'filesystems.disks.s3.url'), '/');
    $assetUrl = static fn (?string $path): ?string => $path && str_starts_with($mediaUrl, 'https://')
        ? $mediaUrl.'/'.ltrim($path, '/')
        : null;
    $logoUrl = $assetUrl($designAssets['logo'] ?? config('mail.assets.brand_logo'));
    $bannerUrl = !isset($header) ? $assetUrl($designAssets['banner'] ?? null) : null;
    $coverUrl = $assetUrl($designAssets['cover'] ?? null);
@endphp

<x-mail::layout>
<x-slot:head>
<style>
@font-face {
    font-family: Fredoka;
    font-style: normal;
    font-weight: 400 700;
    font-display: swap;
    src: url('https://fonts.gstatic.com/s/fredoka/v17/X7n64b87HvSqjb_WIi2yDCRwoQ_k7367_DWu89XgHPyh.woff2') format('woff2');
}
</style>
</x-slot:head>

<x-slot:header>
@if ($preheader)
<tr class="mail-preheader" aria-hidden="true">
<td>{{ $preheader }}</td>
</tr>
@endif
@isset($header)
{!! $header !!}
@else
<tr>
<td align="center" class="mail-banner">
<table class="inner-body mail-brand-panel{{ $design ? ' mail-brand-panel--'.$design : '' }}" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
@if ($bannerUrl)
<tr>
<td class="mail-banner-header">
<h1 class="mail-banner-heading">
<a href="{{ config('app.frontend_url') }}">
<img src="{{ $bannerUrl }}" width="570" alt="{{ config('app.name') }}{{ $title ? '. '.$title : '' }}" class="mail-banner-image">
</a>
</h1>
</td>
</tr>
@else
<tr>
<td class="mail-brand">
<a href="{{ config('app.frontend_url') }}">
@if ($logoUrl)
<img src="{{ $logoUrl }}" width="188" height="44" alt="{{ config('app.name') }}" class="mail-logo">
@else
{{ config('app.name') }}
@endif
</a>
</td>
</tr>
@endif
@if ($coverUrl && !$bannerUrl)
<tr>
<td class="mail-cover"><img src="{{ $coverUrl }}" width="538" alt="" class="mail-banner-image"></td>
</tr>
@endif
</table>
</td>
</tr>
@endisset
</x-slot:header>

@if ($title && !$bannerUrl)
<h1>{{ $title }}</h1>
@endif

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ config('app.name') }}. Todos los derechos reservados.
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
