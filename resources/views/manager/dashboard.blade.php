@extends('layouts.managerdashboardlayout')

@section('title', 'Pinikitan Rental | Dashboard')
@section('page-title', 'Overview')

@push('styles')
<style>
    /* ===================== ALERTS ===================== */
    .pr-alert {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 18px;
        border-radius: 12px;
        font-size: .88rem;
        margin-bottom: 20px;
        animation: slideDown .3s ease;
    }
    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-8px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .pr-alert--success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
    .pr-alert--warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
    .pr-alert--error   { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .pr-alert__icon { font-size: 1.1rem; flex-shrink: 0; margin-top: 1px; }
    .pr-alert__close {
        margin-left: auto;
        background: none; border: none;
        cursor: pointer; opacity: .5;
        font-size: .9rem; padding: 0;
        transition: opacity .2s;
    }
    .pr-alert__close:hover { opacity: 1; }

    /* ===================== SECTION HEADER ===================== */
    .pr-dash-header {
        margin-bottom: 28px;
    }
    .pr-dash-header__eyebrow {
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: var(--pr-gold);
        margin-bottom: 6px;
    }
    .pr-dash-header__title {
        font-family: var(--pr-font-display);
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--pr-navy);
        margin: 0 0 4px;
        line-height: 1.2;
    }
    .pr-dash-header__sub {
        font-size: .85rem;
        color: var(--pr-gray-500);
        margin: 0;
    }

    /* ===================== STAT CARDS ===================== */
    .pr-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 28px;
    }

    .pr-stat-card {
        background: var(--pr-white);
        border-radius: 18px;
        padding: 24px;
        border: 1px solid rgba(12,26,58,.06);
        box-shadow: 0 2px 12px rgba(12,26,58,.06);
        display: flex;
        flex-direction: column;
        gap: 16px;
        transition: transform .25s ease, box-shadow .25s ease;
        position: relative;
        overflow: hidden;
    }
    .pr-stat-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
        border-radius: 18px 18px 0 0;
    }
    .pr-stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px rgba(12,26,58,.12);
    }

    /* Color accents per card */
    .pr-stat-card--navy::before  { background: linear-gradient(90deg, var(--pr-navy), var(--pr-navy-light)); }
    .pr-stat-card--gold::before  { background: linear-gradient(90deg, var(--pr-gold), var(--pr-gold-lt)); }
    .pr-stat-card--green::before { background: linear-gradient(90deg, #22c55e, #4ade80); }
    .pr-stat-card--amber::before { background: linear-gradient(90deg, #f59e0b, #fbbf24); }

    .pr-stat-card__top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }
    .pr-stat-card__icon {
        width: 46px; height: 46px;
        border-radius: 13px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    .pr-stat-card--navy  .pr-stat-card__icon { background: rgba(12,26,58,.07);  color: var(--pr-navy); }
    .pr-stat-card--gold  .pr-stat-card__icon { background: rgba(201,168,76,.12); color: var(--pr-gold); }
    .pr-stat-card--green .pr-stat-card__icon { background: rgba(34,197,94,.1);   color: #16a34a; }
    .pr-stat-card--amber .pr-stat-card__icon { background: rgba(245,158,11,.1);  color: #d97706; }

    .pr-stat-card__trend {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: .72rem;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
    }
    .pr-stat-card__trend--up   { background: #f0fdf4; color: #16a34a; }
    .pr-stat-card__trend--down { background: #fef2f2; color: #dc2626; }
    .pr-stat-card__trend--warn { background: #fffbeb; color: #d97706; }
    .pr-stat-card__trend--info { background: rgba(12,26,58,.06); color: var(--pr-navy); }

    .pr-stat-card__value {
        font-family: var(--pr-font-display);
        font-size: 2.4rem;
        font-weight: 700;
        color: var(--pr-navy);
        line-height: 1;
        margin-bottom: 4px;
    }
    .pr-stat-card__label {
        font-size: .8rem;
        font-weight: 600;
        color: var(--pr-gray-500);
        text-transform: uppercase;
        letter-spacing: .07em;
    }

    /* ===================== MAIN GRID (chart + lists) ===================== */
    .pr-dash-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 28px;
    }

    /* ===================== CARDS ===================== */
    .pr-card {
        background: var(--pr-white);
        border-radius: 18px;
        border: 1px solid rgba(12,26,58,.06);
        box-shadow: 0 2px 12px rgba(12,26,58,.06);
        overflow: hidden;
    }
    .pr-card--full { grid-column: span 2; }

    .pr-card__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 24px;
        border-bottom: 1px solid rgba(12,26,58,.06);
    }
    .pr-card__header-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .pr-card__header-icon {
        width: 34px; height: 34px;
        border-radius: 9px;
        background: rgba(12,26,58,.06);
        display: flex; align-items: center; justify-content: center;
        color: var(--pr-navy);
        font-size: .95rem;
    }
    .pr-card__title {
        font-family: var(--pr-font-display);
        font-size: 1rem;
        font-weight: 700;
        color: var(--pr-navy);
        margin: 0;
    }
    .pr-card__badge {
        font-size: .72rem;
        font-weight: 600;
        padding: 4px 11px;
        border-radius: 999px;
        background: rgba(201,168,76,.12);
        color: var(--pr-gold);
        border: 1px solid rgba(201,168,76,.2);
        white-space: nowrap;
    }
    .pr-card__body {
        padding: 24px;
    }

    /* ===================== CHART ===================== */
    .pr-chart-wrap {
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px 24px 28px;
    }
    .pr-chart-wrap canvas {
        max-width: 320px;
        max-height: 320px;
    }

    /* ===================== QUICK-STATS LIST ===================== */
    .pr-qstat-list {
        display: flex;
        flex-direction: column;
        gap: 0;
    }
    .pr-qstat-item {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px 24px;
        border-bottom: 1px solid rgba(12,26,58,.04);
        transition: background .2s;
    }
    .pr-qstat-item:last-child { border-bottom: 0; }
    .pr-qstat-item:hover { background: rgba(12,26,58,.02); }
    .pr-qstat-dot {
        width: 10px; height: 10px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .pr-qstat-label {
        font-size: .88rem;
        font-weight: 500;
        color: var(--pr-gray-800);
        flex: 1;
    }
    .pr-qstat-value {
        font-family: var(--pr-font-display);
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--pr-navy);
    }
    .pr-qstat-pct {
        font-size: .78rem;
        color: var(--pr-gray-500);
        min-width: 36px;
        text-align: right;
    }

    /* ===================== OCCUPANCY BAR ===================== */
    .pr-occ-bar {
        margin: 0 24px 24px;
    }
    .pr-occ-bar__track {
        height: 8px;
        background: var(--pr-gray-100);
        border-radius: 999px;
        overflow: hidden;
        margin-bottom: 8px;
    }
    .pr-occ-bar__fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--pr-navy), var(--pr-navy-light));
        transition: width .8s cubic-bezier(.4,0,.2,1);
    }
    .pr-occ-bar__labels {
        display: flex;
        justify-content: space-between;
        font-size: .78rem;
        color: var(--pr-gray-500);
    }
    .pr-occ-bar__labels strong { color: var(--pr-navy); }

    /* ===================== RECENT ACTIVITY / TABLE ===================== */
    .pr-table {
        width: 100%;
        border-collapse: collapse;
        font-size: .86rem;
    }
    .pr-table thead th {
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--pr-gray-500);
        padding: 0 24px 12px;
        border-bottom: 1px solid rgba(12,26,58,.06);
        text-align: left;
    }
    .pr-table tbody td {
        padding: 13px 24px;
        color: var(--pr-gray-800);
        border-bottom: 1px solid rgba(12,26,58,.04);
        vertical-align: middle;
    }
    .pr-table tbody tr:last-child td { border-bottom: 0; }
    .pr-table tbody tr:hover td { background: rgba(12,26,58,.02); }

    .pr-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: .72rem;
        font-weight: 600;
    }
    .pr-status-pill::before {
        content: '';
        width: 5px; height: 5px;
        border-radius: 50%;
        background: currentColor;
    }
    .pr-status-pill--approved { background: #f0fdf4; color: #16a34a; }
    .pr-status-pill--pending  { background: #fffbeb; color: #d97706; }
    .pr-status-pill--rejected { background: #fef2f2; color: #dc2626; }

    /* ===================== EMPTY STATE ===================== */
    .pr-empty {
        text-align: center;
        padding: 36px 24px;
        color: var(--pr-gray-500);
    }
    .pr-empty__icon { font-size: 2rem; margin-bottom: 8px; opacity: .4; }
    .pr-empty__text { font-size: .88rem; }

    /* ===================== RESPONSIVE ===================== */
    @media (max-width: 1200px) {
        .pr-stats-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 768px) {
        .pr-stats-grid { grid-template-columns: 1fr 1fr; gap: 14px; }
        .pr-dash-grid  { grid-template-columns: 1fr; }
        .pr-card--full { grid-column: span 1; }
        .pr-stat-card__value { font-size: 1.9rem; }
    }
    @media (max-width: 480px) {
        .pr-stats-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')

    {{-- ── Alerts ─────────────────────────────────────────────── --}}
    {{-- @if(session('success'))
        <div class="pr-alert pr-alert--success">
            <span class="pr-alert__icon">✓</span>
            <span>{{ session('success') }}</span>
            <button class="pr-alert__close" onclick="this.closest('.pr-alert').remove()">✕</button>
        </div>
    @endif
    @if(session('warning'))
        <div class="pr-alert pr-alert--warning">
            <span class="pr-alert__icon">⚠</span>
            <span>{{ session('warning') }}</span>
            <button class="pr-alert__close" onclick="this.closest('.pr-alert').remove()">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="pr-alert pr-alert--error">
            <span class="pr-alert__icon">✕</span>
            <span>{{ session('error') }}</span>
            <button class="pr-alert__close" onclick="this.closest('.pr-alert').remove()">✕</button>
        </div>
    @endif --}}

    @if(session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    {{-- ── Page header ────────────────────────────────────────── --}}
    <div class="pr-dash-header">
        <div class="pr-dash-header__eyebrow">Manager Portal</div>
        <h2 class="pr-dash-header__title">Property Overview</h2>
        <p class="pr-dash-header__sub">{{ now()->format('l, F j, Y') }} · Here's what's happening today.</p>
    </div>

    {{-- ── Stat cards ─────────────────────────────────────────── --}}
    <div class="pr-stats-grid">

        <div class="pr-stat-card pr-stat-card--navy">
            <div class="pr-stat-card__top">
                <div class="pr-stat-card__icon">
                    <i class="bi bi-building-check"></i>
                </div>
                <span class="pr-stat-card__trend pr-stat-card__trend--info">
                    <i class="bi bi-layers"></i> Total
                </span>
            </div>
            <div>
                <div class="pr-stat-card__value">{{ $totalUnits }}</div>
                <div class="pr-stat-card__label">Total Units</div>
            </div>
        </div>

        <div class="pr-stat-card pr-stat-card--green">
            <div class="pr-stat-card__top">
                <div class="pr-stat-card__icon">
                    <i class="bi bi-house-door-fill"></i>
                </div>
                <span class="pr-stat-card__trend pr-stat-card__trend--up">
                    <i class="bi bi-arrow-up"></i>
                    @php
                        $occPct = $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100) : 0;
                    @endphp
                    {{ $occPct }}%
                </span>
            </div>
            <div>
                <div class="pr-stat-card__value">{{ $occupiedUnits }}</div>
                <div class="pr-stat-card__label">Occupied Units</div>
            </div>
        </div>

        <div class="pr-stat-card pr-stat-card--gold">
            <div class="pr-stat-card__top">
                <div class="pr-stat-card__icon">
                    <i class="bi bi-door-closed-fill"></i>
                </div>
                <span class="pr-stat-card__trend pr-stat-card__trend--warn">
                    <i class="bi bi-circle-fill" style="font-size:.5rem;"></i> Available
                </span>
            </div>
            <div>
                <div class="pr-stat-card__value">{{ $vacantUnits }}</div>
                <div class="pr-stat-card__label">Vacant Units</div>
            </div>
        </div>

        <div class="pr-stat-card pr-stat-card--amber">
            <div class="pr-stat-card__top">
                <div class="pr-stat-card__icon">
                    <i class="bi bi-clipboard-check-fill"></i>
                </div>
                <span class="pr-stat-card__trend pr-stat-card__trend--warn">
                    <i class="bi bi-clock"></i> Pending
                </span>
            </div>
            <div>
                <div class="pr-stat-card__value">{{ $pendingApplications }}</div>
                <div class="pr-stat-card__label">Pending Applications</div>
            </div>
        </div>

    </div>

    {{-- ── Main grid ───────────────────────────────────────────── --}}
    <div class="pr-dash-grid">

        {{-- Doughnut Chart --}}
        <div class="pr-card">
            <div class="pr-card__header">
                <div class="pr-card__header-left">
                    <div class="pr-card__header-icon"><i class="bi bi-pie-chart-fill"></i></div>
                    <h3 class="pr-card__title">Tenant Status</h3>
                </div>
                <span class="pr-card__badge">{{ now()->format('M d, Y') }}</span>
            </div>
            <div class="pr-chart-wrap">
                <canvas id="tenantStatusChart"></canvas>
            </div>
        </div>

        {{-- Quick stats + occupancy ─────────────────────────── --}}
        <div class="pr-card">
            <div class="pr-card__header">
                <div class="pr-card__header-left">
                    <div class="pr-card__header-icon"><i class="bi bi-bar-chart-steps"></i></div>
                    <h3 class="pr-card__title">Status Breakdown</h3>
                </div>
            </div>

            {{-- Occupancy bar --}}
            <div class="pr-occ-bar" style="margin-top:20px;">
                <div class="pr-occ-bar__track">
                    <div class="pr-occ-bar__fill" style="width: {{ $occPct }}%;"></div>
                </div>
                <div class="pr-occ-bar__labels">
                    <span>Occupancy rate</span>
                    <strong>{{ $occPct }}%</strong>
                </div>
            </div>

            @php
                $total = $approvedTenants + $pendingApplications + $rejectedTenants;
                $aPct  = $total > 0 ? round($approvedTenants      / $total * 100) : 0;
                $pPct  = $total > 0 ? round($pendingApplications  / $total * 100) : 0;
                $rPct  = $total > 0 ? round($rejectedTenants      / $total * 100) : 0;
            @endphp

            <div class="pr-qstat-list">
                <div class="pr-qstat-item">
                    <div class="pr-qstat-dot" style="background:#22c55e;"></div>
                    <span class="pr-qstat-label">Approved Tenants</span>
                    <span class="pr-qstat-value">{{ $approvedTenants }}</span>
                    <span class="pr-qstat-pct">{{ $aPct }}%</span>
                </div>
                <div class="pr-qstat-item">
                    <div class="pr-qstat-dot" style="background:#f59e0b;"></div>
                    <span class="pr-qstat-label">Pending Applications</span>
                    <span class="pr-qstat-value">{{ $pendingApplications }}</span>
                    <span class="pr-qstat-pct">{{ $pPct }}%</span>
                </div>
                <div class="pr-qstat-item">
                    <div class="pr-qstat-dot" style="background:#ef4444;"></div>
                    <span class="pr-qstat-label">Rejected Tenants</span>
                    <span class="pr-qstat-value">{{ $rejectedTenants }}</span>
                    <span class="pr-qstat-pct">{{ $rPct }}%</span>
                </div>
                <div class="pr-qstat-item">
                    <div class="pr-qstat-dot" style="background:var(--pr-navy);"></div>
                    <span class="pr-qstat-label">Vacant Units</span>
                    <span class="pr-qstat-value">{{ $vacantUnits }}</span>
                    <span class="pr-qstat-pct">
                        {{ $totalUnits > 0 ? round($vacantUnits / $totalUnits * 100) : 0 }}%
                    </span>
                </div>
            </div>
        </div>

        {{-- Pending applications table ──────────────────────── --}}
        <div class="pr-card pr-card--full">
            <div class="pr-card__header">
                <div class="pr-card__header-left">
                    <div class="pr-card__header-icon"><i class="bi bi-people-fill"></i></div>
                    <h3 class="pr-card__title">Pending Applications</h3>
                </div>
                @if(count($pendingTenants) > 0)
                    <span class="pr-card__badge">{{ count($pendingTenants) }} awaiting review</span>
                @endif
            </div>

            @if(count($pendingTenants) > 0)
                <table class="pr-table">
                    <thead>
                        <tr>
                            <th>Applicant</th>
                            <th>Email</th>
                            <th>Applied</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingTenants as $tenant)
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--pr-navy),var(--pr-navy-light));display:flex;align-items:center;justify-content:center;color:var(--pr-gold);font-weight:700;font-size:.75rem;flex-shrink:0;">
                                            {{ strtoupper(substr($tenant->first_name ?? $tenant->name ?? '?', 0, 1)) }}
                                        </div>
                                        <div>
                                            <div style="font-weight:600;color:var(--pr-navy);">
                                                {{ $tenant->first_name ?? '' }} {{ $tenant->last_name ?? $tenant->name ?? '' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="color:var(--pr-gray-500);">{{ $tenant->email }}</td>
                                <td style="color:var(--pr-gray-500);">{{ $tenant->created_at->format('M d, Y') }}</td>
                                <td><span class="pr-status-pill pr-status-pill--pending">Pending</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="pr-empty">
                    <div class="pr-empty__icon"><i class="bi bi-inbox"></i></div>
                    <div class="pr-empty__text">No pending applications right now.</div>
                </div>
            @endif
        </div>

        {{-- Approved tenants table ──────────────────────────── --}}
        <div class="pr-card pr-card--full">
            <div class="pr-card__header">
                <div class="pr-card__header-left">
                    <div class="pr-card__header-icon" style="background:rgba(34,197,94,.1);color:#16a34a;">
                        <i class="bi bi-person-check-fill"></i>
                    </div>
                    <h3 class="pr-card__title">Approved Tenants</h3>
                </div>
                @if(count($approvedTenantList) > 0)
                    <span class="pr-card__badge">{{ count($approvedTenantList) }} active</span>
                @endif
            </div>

            @if(count($approvedTenantList) > 0)
                <table class="pr-table">
                    <thead>
                        <tr>
                            <th>Tenant</th>
                            <th>Email</th>
                            <th>Joined</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($approvedTenantList as $tenant)
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#22c55e,#4ade80);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.75rem;flex-shrink:0;">
                                            {{ strtoupper(substr($tenant->first_name ?? $tenant->name ?? '?', 0, 1)) }}
                                        </div>
                                        <div>
                                            <div style="font-weight:600;color:var(--pr-navy);">
                                                {{ $tenant->first_name ?? '' }} {{ $tenant->last_name ?? $tenant->name ?? '' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="color:var(--pr-gray-500);">{{ $tenant->email }}</td>
                                <td style="color:var(--pr-gray-500);">{{ $tenant->created_at->format('M d, Y') }}</td>
                                <td><span class="pr-status-pill pr-status-pill--approved">Approved</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="pr-empty">
                    <div class="pr-empty__icon"><i class="bi bi-person-x"></i></div>
                    <div class="pr-empty__text">No approved tenants yet.</div>
                </div>
            @endif
        </div>

    </div>
    {{-- end pr-dash-grid --}}

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    const ctx = document.getElementById('tenantStatusChart').getContext('2d');

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Approved', 'Pending', 'Rejected'],
            datasets: [{
                data: [{{ $approvedTenants }}, {{ $pendingApplications }}, {{ $rejectedTenants }}],
                backgroundColor: ['#22c55e', '#f59e0b', '#ef4444'],
                borderColor: ['#ffffff', '#ffffff', '#ffffff'],
                borderWidth: 3,
                hoverOffset: 12,
            }]
        },
        options: {
            responsive: true,
            cutout: '68%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        font: { size: 13, family: "'DM Sans', sans-serif", weight: '600' },
                        padding: 20,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        color: '#222222',
                    }
                },
                tooltip: {
                    backgroundColor: '#0c1a3a',
                    titleColor: '#e2c580',
                    bodyColor: '#ffffff',
                    padding: 12,
                    cornerRadius: 10,
                    callbacks: {
                        label: function(ctx) {
                            const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                            const pct   = total > 0 ? Math.round(ctx.raw / total * 100) : 0;
                            return `  ${ctx.label}: ${ctx.raw} (${pct}%)`;
                        }
                    }
                }
            }
        }
    });
})();
</script>
@endpush