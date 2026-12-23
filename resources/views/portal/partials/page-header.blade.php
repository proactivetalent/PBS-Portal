{{--
    Page heading (portal refresh, phase 2). Presentation only.
    @include('portal.partials.page-header', ['eyebrow' => 'DOB', 'title' => 'Violations', 'subtitle' => '…'])
--}}
<div class="pr-page-header">
    <div>
        @if(!empty($eyebrow))<span class="pr-eyebrow">{{ $eyebrow }}</span>@endif
        <h1>{{ $title }}</h1>
        @if(!empty($subtitle))<p>{{ $subtitle }}</p>@endif
    </div>
</div>
