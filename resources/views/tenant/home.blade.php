{{-- resources/views/tenant/home.blade.php --}}
@extends('layouts.tenantdashboardlayout')

@section('title', 'Tenant Dashboard')
@section('page-title', 'Dashboard')

@push('styles')
<style>
    /* ===================== ALERTS ===================== */
    .pr-alert { display:flex; align-items:flex-start; gap:12px; padding:14px 18px; border-radius:12px; font-size:.88rem; margin-bottom:20px; animation:slideDown .3s ease; }
    @keyframes slideDown { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
    .pr-alert--success { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; }
    .pr-alert--error   { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; }
    .pr-alert__icon  { font-size:1.1rem; flex-shrink:0; margin-top:1px; }
    .pr-alert__close { margin-left:auto; background:none; border:none; cursor:pointer; opacity:.5; font-size:.9rem; padding:0; transition:opacity .2s; }
    .pr-alert__close:hover { opacity:1; }

    /* ===================== PAGE HEADER ===================== */
    .pr-dash-header { margin-bottom:28px; }
    .pr-dash-header__eyebrow { font-size:.72rem; font-weight:700; letter-spacing:.14em; text-transform:uppercase; color:var(--pr-gold); margin-bottom:6px; }
    .pr-dash-header__title { font-family:var(--pr-font-display); font-size:1.7rem; font-weight:700; color:var(--pr-navy); margin:0 0 4px; line-height:1.2; }
    .pr-dash-header__title em { font-style:italic; color:var(--pr-gold); }
    .pr-dash-header__sub { font-size:.88rem; color:var(--pr-gray-500); margin:0; }

    /* ===================== STAT CARDS ===================== */
    .pr-stats-grid {
        display:grid;
        grid-template-columns:repeat(3,1fr);
        gap:20px;
        margin-bottom:28px;
    }
    .pr-stat-card {
        background:var(--pr-white); border-radius:18px; padding:24px;
        border:1px solid rgba(12,26,58,.06);
        box-shadow:0 2px 12px rgba(12,26,58,.06);
        display:flex; flex-direction:column; gap:16px;
        transition:transform .25s ease, box-shadow .25s ease;
        position:relative; overflow:hidden;
    }
    .pr-stat-card::before {
        content:''; position:absolute; top:0; left:0; right:0; height:3px; border-radius:18px 18px 0 0;
    }
    .pr-stat-card:hover { transform:translateY(-4px); box-shadow:0 12px 32px rgba(12,26,58,.12); }
    .pr-stat-card--navy::before  { background:linear-gradient(90deg,var(--pr-navy),#1a2d55); }
    .pr-stat-card--green::before { background:linear-gradient(90deg,#16a34a,#4ade80); }
    .pr-stat-card--amber::before { background:linear-gradient(90deg,#d97706,#fbbf24); }

    .pr-stat-card__top { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; }
    .pr-stat-card__icon { width:46px; height:46px; border-radius:13px; display:flex; align-items:center; justify-content:center; font-size:1.25rem; flex-shrink:0; }
    .pr-stat-card--navy  .pr-stat-card__icon { background:rgba(12,26,58,.07); color:var(--pr-navy); }
    .pr-stat-card--green .pr-stat-card__icon { background:rgba(34,197,94,.1); color:#16a34a; }
    .pr-stat-card--amber .pr-stat-card__icon { background:rgba(245,158,11,.1); color:#d97706; }

    .pr-stat-card__value { font-family:var(--pr-font-display); font-size:2rem; font-weight:700; color:var(--pr-navy); line-height:1; margin-bottom:4px; }
    .pr-stat-card__label { font-size:.78rem; font-weight:600; color:var(--pr-gray-500); text-transform:uppercase; letter-spacing:.07em; }

    /* ===================== INFO CARD ===================== */
    .pr-info-card {
        background:var(--pr-white); border:1px solid rgba(12,26,58,.07);
        border-radius:18px; box-shadow:0 2px 12px rgba(12,26,58,.06);
        overflow:hidden; margin-bottom:28px;
    }
    .pr-info-card__header {
        display:flex; align-items:center; justify-content:space-between;
        gap:12px; padding:18px 24px;
        background:linear-gradient(135deg,var(--pr-navy),var(--pr-navy-mid));
        border-bottom:1px solid rgba(201,168,76,.15);
    }
    .pr-info-card__header-left { display:flex; align-items:center; gap:12px; }
    .pr-info-card__header-icon {
        width:38px; height:38px; border-radius:10px;
        background:rgba(201,168,76,.15);
        display:flex; align-items:center; justify-content:center;
        color:var(--pr-gold-lt); font-size:1rem;
    }
    .pr-info-card__title { font-family:var(--pr-font-display); font-size:1rem; font-weight:700; color:var(--pr-white); margin:0; }
    .pr-info-card__body { padding:24px; }

    /* ===================== INFO GRID ===================== */
    .pr-info-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; }

    .pr-info-section__label {
        font-size:.72rem; font-weight:700; letter-spacing:.12em; text-transform:uppercase;
        color:var(--pr-gold); margin-bottom:14px;
        display:flex; align-items:center; gap:8px;
    }
    .pr-info-section__label::after { content:''; flex:1; height:1px; background:linear-gradient(to right,rgba(201,168,76,.25),transparent); }

    .pr-info-row { display:flex; align-items:flex-start; gap:12px; margin-bottom:14px; }
    .pr-info-row:last-child { margin-bottom:0; }
    .pr-info-row__icon {
        width:32px; height:32px; border-radius:8px;
        background:rgba(12,26,58,.05); color:var(--pr-navy);
        display:flex; align-items:center; justify-content:center;
        font-size:.85rem; flex-shrink:0; margin-top:1px;
    }
    .pr-info-row__content {}
    .pr-info-row__label { font-size:.72rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--pr-gray-500); margin-bottom:2px; }
    .pr-info-row__value { font-size:.9rem; font-weight:600; color:var(--pr-navy); }
    .pr-info-row__sub { font-size:.78rem; color:var(--pr-gray-500); margin-top:2px; }

    /* Status pill */
    .pr-pill { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:999px; font-size:.71rem; font-weight:600; }
    .pr-pill::before { content:''; width:5px; height:5px; border-radius:50%; background:currentColor; }
    .pr-pill--green  { background:#f0fdf4; color:#16a34a; }
    .pr-pill--amber  { background:#fffbeb; color:#d97706; }
    .pr-pill--red    { background:#fef2f2; color:#dc2626; }
    .pr-pill--navy   { background:rgba(12,26,58,.07); color:var(--pr-navy); }

    /* Lease date block */
    .pr-lease-block {
        background:rgba(12,26,58,.03); border:1px solid rgba(12,26,58,.06);
        border-radius:10px; padding:12px 14px; margin-bottom:8px;
    }
    .pr-lease-block__room {
        font-size:.72rem; font-weight:700; color:var(--pr-gold); text-transform:uppercase;
        letter-spacing:.08em; margin-bottom:6px;
    }
    .pr-lease-block__dates { display:flex; gap:20px; flex-wrap:wrap; }
    .pr-lease-block__date {}
    .pr-lease-block__date-label { font-size:.68rem; color:var(--pr-gray-500); font-weight:600; text-transform:uppercase; letter-spacing:.08em; }
    .pr-lease-block__date-val { font-size:.85rem; font-weight:600; color:var(--pr-navy); }

    /* No lease empty */
    .pr-no-lease {
        text-align:center; padding:32px 16px; color:var(--pr-gray-500);
    }
    .pr-no-lease__icon { font-size:2rem; margin-bottom:8px; opacity:.3; }
    .pr-no-lease__text { font-size:.85rem; }

    /* ===================== RESPONSIVE ===================== */
    @media (max-width:900px) {
        .pr-stats-grid { grid-template-columns:1fr 1fr; }
        .pr-info-grid  { grid-template-columns:1fr; }
    }
    @media (max-width:560px) {
        .pr-stats-grid { grid-template-columns:1fr; }
        .pr-stat-card__value { font-size:1.7rem; }
    }
</style>
@endpush

@section('content')

    @php
        $user         = Auth::user();
        $payments     = $payments  ?? collect();
        $requests     = $requests  ?? collect();
        $activeLeases = $user->leases()->where('lea_status','active')->with('unit')->get();

        $unitInfo = $activeLeases->map(fn($l) => [
            'room_no'   => $l->room_no ?? 'N/A',
            'unit_type' => $l->unit?->type ?? 'N/A',
            'full_name' => ($l->unit?->type ?? 'Unit') . ' · Room ' . ($l->room_no ?? 'N/A'),
        ]);

        $roomList = $activeLeases->pluck('room_no')->filter()->join(', ');
    @endphp

    {{-- Alerts --}}
    {{-- @if(session('success'))
        <div class="pr-alert pr-alert--success">
            <span class="pr-alert__icon"><i class="bi bi-check-circle-fill"></i></span>
            <span>{{ session('success') }}</span>
            <button class="pr-alert__close" onclick="this.closest('.pr-alert').remove()">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="pr-alert pr-alert--error">
            <span class="pr-alert__icon"><i class="bi bi-exclamation-circle-fill"></i></span>
            <span>{{ session('error') }}</span>
            <button class="pr-alert__close" onclick="this.closest('.pr-alert').remove()">✕</button>
        </div>
    @endif --}}

    @if(session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    @if(session('error'))
        <x-alert type="error">{{ session('error') }}</x-alert>
    @endif

    {{-- Page header --}}
    <div class="pr-dash-header">
        <div class="pr-dash-header__eyebrow">Tenant Portal</div>
        <h2 class="pr-dash-header__title">
            Welcome back, <em>{{ $user->first_name ?? $user->name }}</em> 👋
        </h2>
        <p class="pr-dash-header__sub">{{ now()->format('l, F j, Y') }} · Here's your tenant overview.</p>
    </div>

    {{-- Stat cards --}}
    <div class="pr-stats-grid">

        <div class="pr-stat-card pr-stat-card--navy">
            <div class="pr-stat-card__top">
                <div class="pr-stat-card__icon"><i class="bi bi-cash-stack"></i></div>
            </div>
            <div>
                <div class="pr-stat-card__value">₱{{ number_format($payments->sum('pay_amount'), 2) }}</div>
                <div class="pr-stat-card__label">Total Payments</div>
            </div>
        </div>

        <div class="pr-stat-card pr-stat-card--amber">
            <div class="pr-stat-card__top">
                <div class="pr-stat-card__icon"><i class="bi bi-clock-fill"></i></div>
            </div>
            <div>
                <div class="pr-stat-card__value">{{ $requests->where('status','Pending')->count() }}</div>
                <div class="pr-stat-card__label">Pending Requests</div>
            </div>
        </div>

        <div class="pr-stat-card pr-stat-card--green">
            <div class="pr-stat-card__top">
                <div class="pr-stat-card__icon"><i class="bi bi-tools"></i></div>
            </div>
            <div>
                <div class="pr-stat-card__value">{{ $requests->count() }}</div>
                <div class="pr-stat-card__label">Total Requests</div>
            </div>
        </div>

    </div>

    {{-- Tenant Info card --}}
    <div class="pr-info-card">
        <div class="pr-info-card__header">
            <div class="pr-info-card__header-left">
                <div class="pr-info-card__header-icon">
                    <i class="bi bi-person-badge-fill"></i>
                </div>
                <h3 class="pr-info-card__title">Your Information</h3>
            </div>
            <span class="pr-pill {{ match($user->status) { 'approved'=>'pr-pill--green', 'pending'=>'pr-pill--amber', default=>'pr-pill--red' } }}"
                  style="background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.25);">
                {{ ucfirst($user->status) }}
            </span>
        </div>

        <div class="pr-info-card__body">
            <div class="pr-info-grid">

                {{-- Left: Personal details --}}
                <div>
                    <div class="pr-info-section__label">Personal Details</div>

                    <div class="pr-info-row">
                        <div class="pr-info-row__icon"><i class="bi bi-person-circle"></i></div>
                        <div class="pr-info-row__content">
                            <div class="pr-info-row__label">Full Name</div>
                            <div class="pr-info-row__value">{{ $user->name }}</div>
                        </div>
                    </div>

                    <div class="pr-info-row">
                        <div class="pr-info-row__icon"><i class="bi bi-envelope-fill"></i></div>
                        <div class="pr-info-row__content">
                            <div class="pr-info-row__label">Email Address</div>
                            <div class="pr-info-row__value">{{ $user->email }}</div>
                        </div>
                    </div>

                    <div class="pr-info-row">
                        <div class="pr-info-row__icon"><i class="bi bi-patch-check-fill"></i></div>
                        <div class="pr-info-row__content">
                            <div class="pr-info-row__label">Account Status</div>
                            <div class="pr-info-row__value">
                                @php
                                    $sPill = match($user->status) {
                                        'approved' => 'pr-pill--green',
                                        'pending'  => 'pr-pill--amber',
                                        default    => 'pr-pill--red',
                                    };
                                @endphp
                                <span class="pr-pill {{ $sPill }}">{{ ucfirst($user->status) }}</span>
                            </div>
                        </div>
                    </div>

                    @if($activeLeases->count() > 0)
                        <div class="pr-info-row">
                            <div class="pr-info-row__icon"><i class="bi bi-building"></i></div>
                            <div class="pr-info-row__content">
                                <div class="pr-info-row__label">Active Unit(s)</div>
                                <div class="pr-info-row__value">{{ $roomList ?: 'N/A' }}</div>
                                @if($unitInfo->count() > 0)
                                    <div class="pr-info-row__sub">
                                        {{ $unitInfo->pluck('full_name')->join(' · ') }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Right: Lease dates --}}
                <div>
                    <div class="pr-info-section__label">Lease Information</div>

                    @if($activeLeases->count() > 0)
                        @foreach($activeLeases as $lease)
                            <div class="pr-lease-block">
                                <div class="pr-lease-block__room">
                                    <i class="bi bi-door-open" style="font-size:.75rem;margin-right:5px;"></i>
                                    Room {{ $lease->room_no ?? 'N/A' }}
                                    @if($lease->unit)
                                        · {{ $lease->unit->type }}
                                    @endif
                                </div>
                                <div class="pr-lease-block__dates">
                                    <div class="pr-lease-block__date">
                                        <div class="pr-lease-block__date-label">Start</div>
                                        <div class="pr-lease-block__date-val">
                                            {{ $lease->lea_start_date
                                                ? \Carbon\Carbon::parse($lease->lea_start_date)->format('M d, Y')
                                                : 'N/A' }}
                                        </div>
                                    </div>
                                    <div class="pr-lease-block__date">
                                        <div class="pr-lease-block__date-label">End</div>
                                        <div class="pr-lease-block__date-val">
                                            {{ $lease->lea_end_date
                                                ? \Carbon\Carbon::parse($lease->lea_end_date)->format('M d, Y')
                                                : 'N/A' }}
                                        </div>
                                    </div>
                                    <div class="pr-lease-block__date">
                                        <div class="pr-lease-block__date-label">Status</div>
                                        <div class="pr-lease-block__date-val">
                                            <span class="pr-pill pr-pill--green" style="font-size:.68rem;">
                                                {{ ucfirst($lease->lea_status) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="pr-no-lease">
                            <div class="pr-no-lease__icon"><i class="bi bi-house-slash"></i></div>
                            <div class="pr-no-lease__text">No active leases found.</div>
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </div>

@endsection