{{--
    Dashboard summary cards (portal refresh, phase 3). Presentation only.
    Totals come from the same property_active_summary rows the Property
    Summary tab shows, so they match that tab's footer totals.
    Expects: $propers (collection of property_active_summary rows), $propertyCount.
--}}
@php
    $kpiDob = $propers->sum(fn($p) => (int) $p->dob_violations_count);
    $kpiHpd = $propers->sum(fn($p) => (int) $p->hpd_violations_count);
    $kpiHearings = $propers->sum(fn($p) => (int) $p->ecb_hearings_count);
    $kpiPenalty = $propers->sum(fn($p) => (float) preg_replace('/[^0-9.\-]/', '', (string) $p->ecb_violations_penality));
@endphp
<div class="row pr-kpis">
    <div class="col-6 col-lg">
        <a class="pr-kpi" href="{{ route('buildingProfiles') }}">
            <span class="pr-kpi-icon"><i class="fas fa-building"></i></span>
            <span class="pr-kpi-label">Buildings</span>
            <span class="pr-kpi-value">{{ number_format($propertyCount) }}</span>
        </a>
    </div>
    <div class="col-6 col-lg">
        <a class="pr-kpi {{ $kpiDob ? 'is-alert' : '' }}" href="{{ route('liveViolation') }}">
            <span class="pr-kpi-icon"><i class="fas fa-exclamation-triangle"></i></span>
            <span class="pr-kpi-label">Active DOB violations</span>
            <span class="pr-kpi-value">{{ number_format($kpiDob) }}</span>
        </a>
    </div>
    <div class="col-6 col-lg">
        <a class="pr-kpi {{ $kpiHpd ? 'is-alert' : '' }}" href="{{ route('HPDliveViolations') }}">
            <span class="pr-kpi-icon"><i class="fas fa-home"></i></span>
            <span class="pr-kpi-label">Active HPD violations</span>
            <span class="pr-kpi-value">{{ number_format($kpiHpd) }}</span>
        </a>
    </div>
    <div class="col-6 col-lg">
        <a class="pr-kpi {{ $kpiHearings ? 'is-warn' : '' }}" href="{{ route('ECBliveHearings') }}">
            <span class="pr-kpi-icon"><i class="fas fa-gavel"></i></span>
            <span class="pr-kpi-label">ECB hearings</span>
            <span class="pr-kpi-value">{{ number_format($kpiHearings) }}</span>
        </a>
    </div>
    <div class="col-12 col-lg">
        <a class="pr-kpi {{ $kpiPenalty > 0 ? 'is-warn' : '' }}" href="{{ route('ECBviolations') }}">
            <span class="pr-kpi-icon"><i class="fas fa-dollar-sign"></i></span>
            <span class="pr-kpi-label">ECB penalties</span>
            <span class="pr-kpi-value">${{ number_format($kpiPenalty, 2) }}</span>
        </a>
    </div>
</div>
