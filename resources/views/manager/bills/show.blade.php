{{--
    One bill, its corrections, and every payment that touched it.

    Rendered by: App\Http\Controllers\Manager\UtilityBillController@show
    Route:       GET /manager/bills/{bill}   (manager.bills.show)
    Receives:    $bill  (with tenant, lease.unit, batch.bills.lease,
                         adjustments.createdBy, allocations.payment)

    The point of this page: `amount` is never edited once a tenant has seen it.
    Everything that changed the figure afterwards shows here as its own entry,
    so a tenant querying a charge gets an answer instead of a shrug.
--}}
@extends('layouts.managerdashboardlayout')

@section('title', 'Pinikitan Rental | Bill #' . $bill->id)
@section('page-title', 'Bill #' . $bill->id)

@push('styles')
    @include('partials.manager-ui')
@endpush

@section('content')

    @foreach(['success', 'error', 'info'] as $key)
        @if(session($key))
            <div class="pr-alert pr-alert--{{ $key === 'error' ? 'error' : ($key === 'info' ? 'info' : 'success') }}">
                <i class="bi bi-info-circle-fill pr-alert__icon"></i>
                <div>{{ session($key) }}</div>
            </div>
        @endif
    @endforeach

    @if($errors->any())
        <div class="pr-alert pr-alert--error">
            <i class="bi bi-exclamation-octagon-fill pr-alert__icon"></i>
            <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        </div>
    @endif

    @if($bill->isVoid())
        <div class="pr-alert pr-alert--warning">
            <i class="bi bi-slash-circle pr-alert__icon"></i>
            <div>
                <strong>This bill was voided</strong>
                on {{ $bill->voided_at?->format('M d, Y') }}.
                Reason: {{ $bill->void_reason ?: 'not recorded' }}.
                It is kept visible on purpose — a tenant who remembers the charge
                should be able to see what happened to it.
            </div>
        </div>
    @endif

    {{-- Summary --}}
    <div class="pr-card">
        <div class="pr-card__header">
            <h3 class="pr-card__title">
                {{ $bill->billing_type }} — {{ $bill->billing_month }}
            </h3>
            <span class="pr-badge pr-badge--{{ $bill->status === 'paid' ? 'paid' : ($bill->status === 'partial' ? 'partial' : ($bill->isVoid() ? 'void' : 'unpaid')) }}">
                {{ $bill->statusLabel() }}
            </span>
        </div>
        <div class="pr-card__body">
            <div class="pr-dl">
                <div>
                    <div class="pr-dl__label">Tenant</div>
                    <div class="pr-dl__value">
                        {{ trim(($bill->tenant->first_name ?? '') . ' ' . ($bill->tenant->last_name ?? '')) ?: '—' }}
                    </div>
                </div>
                <div>
                    <div class="pr-dl__label">Room</div>
                    <div class="pr-dl__value">{{ $bill->lease->room_no ?? ($bill->lease->unit->room_no ?? 'N/A') }}</div>
                </div>
                <div>
                    <div class="pr-dl__label">Issued</div>
                    <div class="pr-dl__value">{{ $bill->created_at?->format('M d, Y') ?? '—' }}</div>
                </div>
                <div>
                    <div class="pr-dl__label">Due</div>
                    <div class="pr-dl__value">
                        {{ $bill->due_date?->format('M d, Y') ?? '—' }}
                        @if($bill->isOverdue())
                            <span class="pr-badge pr-badge--overdue">{{ $bill->daysOverdue() }} days late</span>
                        @endif
                    </div>
                </div>
            </div>

            <hr style="margin:20px 0;border:0;border-top:1px solid rgba(12,26,58,.07);">

            <div class="pr-dl">
                <div>
                    <div class="pr-dl__label">Originally billed</div>
                    <div class="pr-dl__value">PHP {{ number_format((float) $bill->amount, 2) }}</div>
                </div>
                <div>
                    <div class="pr-dl__label">Adjustments</div>
                    <div class="pr-dl__value">
                        {{ $bill->adjustmentTotal() >= 0 ? '+' : '−' }}
                        PHP {{ number_format(abs($bill->adjustmentTotal()), 2) }}
                    </div>
                </div>
                <div>
                    <div class="pr-dl__label">Total due</div>
                    <div class="pr-dl__value" style="font-weight:700;">PHP {{ number_format($bill->totalDue(), 2) }}</div>
                </div>
                <div>
                    <div class="pr-dl__label">Paid</div>
                    <div class="pr-dl__value">PHP {{ number_format((float) $bill->amount_paid, 2) }}</div>
                </div>
                <div>
                    <div class="pr-dl__label">Outstanding</div>
                    <div class="pr-dl__value" style="font-weight:700;color:{{ $bill->outstanding() > 0 ? '#b91c1c' : '#166534' }};">
                        PHP {{ number_format($bill->outstanding(), 2) }}
                    </div>
                </div>
            </div>

            @if($bill->notes)
                <div style="margin-top:18px;">
                    <div class="pr-dl__label">Notes</div>
                    <div class="pr-dl__value" style="white-space:pre-line;">{{ $bill->notes }}</div>
                </div>
            @endif

            @if($bill->file_path)
                <div style="margin-top:18px;">
                    <div class="pr-dl__label">Provider bill</div>
                    <img src="{{ asset('storage/' . $bill->file_path) }}" alt="Provider bill"
                         style="max-width:100%;border-radius:12px;border:1px solid #e5e7eb;margin-top:8px;">
                </div>
            @endif
        </div>
    </div>

    {{-- Shared split explanation --}}
    @if($bill->batch)
        <div class="pr-card">
            <div class="pr-card__header">
                <h3 class="pr-card__title"><i class="bi bi-diagram-3 me-2" style="color:var(--pr-gold);"></i>How this share was worked out</h3>
            </div>
            <div class="pr-card__body">
                <p style="margin-top:0;">{{ $bill->batch->splitExplanation() }}</p>

                <div class="pr-table-wrap">
                    <table class="pr-table">
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th class="num">Basis</th>
                                <th class="num">Share</th>
                                <th class="num">Rounding</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bill->batch->bills as $sibling)
                                <tr style="{{ $sibling->id === $bill->id ? 'background:rgba(201,168,76,.08);' : '' }}">
                                    <td>
                                        {{ $sibling->lease->room_no ?? 'N/A' }}
                                        @if($sibling->id === $bill->id)<strong>(this bill)</strong>@endif
                                    </td>
                                    <td class="num">{{ rtrim(rtrim((string) $sibling->share_basis_value, '0'), '.') ?: '—' }}</td>
                                    <td class="num">{{ number_format((float) $sibling->amount, 2) }}</td>
                                    <td class="num">
                                        {{ (float) $sibling->rounding_adjustment > 0
                                            ? '+' . number_format((float) $sibling->rounding_adjustment, 2)
                                            : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                            <tr style="font-weight:700;">
                                <td>Provider total</td>
                                <td class="num">—</td>
                                <td class="num">{{ number_format((float) $bill->batch->total_amount, 2) }}</td>
                                <td class="num">
                                    @if($bill->batch->remainder_policy === 'landlord' && (float) $bill->batch->rounding_absorbed > 0)
                                        {{ number_format((float) $bill->batch->rounding_absorbed, 2) }} absorbed
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- Reconcile an estimate --}}
    @if($bill->isUnreconciledEstimate() && !$bill->isVoid())
        <div class="pr-card">
            <div class="pr-card__header">
                <h3 class="pr-card__title"><i class="bi bi-arrow-left-right me-2" style="color:var(--pr-gold);"></i>Reconcile this estimate</h3>
                <span class="pr-badge pr-badge--est">Estimated</span>
            </div>
            <div class="pr-card__body">
                <div class="pr-alert pr-alert--info">
                    <i class="bi bi-info-circle-fill pr-alert__icon"></i>
                    <div>
                        Enter what the provider actually charged. The difference is written as a
                        correction entry — the PHP {{ number_format((float) $bill->amount, 2) }} the tenant
                        was first shown stays on the record. If the estimate was too high and they
                        have already overpaid, the excess comes back as credit automatically.
                    </div>
                </div>

                <form method="POST" action="{{ route('manager.bills.reconcile', $bill->id) }}">
                    @csrf
                    <div class="pr-grid-2">
                        <div class="pr-field">
                            <label>Actual amount on the provider bill (PHP)</label>
                            <input type="number" name="actual_amount" step="0.01" min="0" required>
                        </div>
                        <div class="pr-field">
                            <label>Reason (optional)</label>
                            <input type="text" name="reason" placeholder="e.g. Actual Meralco bill received">
                        </div>
                    </div>
                    <button type="submit" class="pr-btn pr-btn--navy"><i class="bi bi-check2"></i> Reconcile</button>
                </form>
            </div>
        </div>
    @endif

    {{-- Adjustment history --}}
    <div class="pr-card">
        <div class="pr-card__header">
            <h3 class="pr-card__title"><i class="bi bi-pencil-square me-2" style="color:var(--pr-gold);"></i>Corrections</h3>
            <span class="pr-card__count">{{ $bill->adjustments->count() }}</span>
        </div>

        @if($bill->adjustments->isEmpty())
            <div class="pr-empty">No corrections. The bill stands as issued.</div>
        @else
            <div class="pr-table-wrap">
                <table class="pr-table">
                    <thead>
                        <tr><th>When</th><th>Type</th><th class="num">Amount</th><th>Reason</th><th>By</th></tr>
                    </thead>
                    <tbody>
                        @foreach($bill->adjustments->sortBy('created_at') as $adj)
                            <tr>
                                <td>{{ $adj->created_at?->format('M d, Y') }}</td>
                                <td>
                                    <span class="pr-badge pr-badge--{{ $adj->isCredit() ? 'paid' : 'unpaid' }}">
                                        {{ $adj->label() }}
                                    </span>
                                </td>
                                <td class="num">
                                    {{ $adj->isCredit() ? '−' : '+' }} {{ number_format(abs((float) $adj->amount), 2) }}
                                </td>
                                <td style="white-space:normal;">{{ $adj->reason }}</td>
                                <td>
                                    {{ trim(($adj->createdBy->first_name ?? '') . ' ' . ($adj->createdBy->last_name ?? '')) ?: 'System' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Payments against this bill --}}
    <div class="pr-card">
        <div class="pr-card__header">
            <h3 class="pr-card__title"><i class="bi bi-cash-stack me-2" style="color:var(--pr-gold);"></i>Payments applied</h3>
            <span class="pr-card__count">{{ $bill->allocations->whereNull('reversed_at')->count() }} live</span>
        </div>

        @if($bill->allocations->isEmpty())
            <div class="pr-empty">Nothing has been paid against this bill yet.</div>
        @else
            <div class="pr-table-wrap">
                <table class="pr-table">
                    <thead>
                        <tr><th>Date</th><th>Reference</th><th>Method</th><th class="num">Applied</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach($bill->allocations->sortBy('created_at') as $alloc)
                            <tr style="{{ $alloc->reversed_at ? 'opacity:.55;' : '' }}">
                                <td>{{ $alloc->payment?->pay_date?->format('M d, Y') ?? $alloc->created_at?->format('M d, Y') }}</td>
                                <td>{{ $alloc->payment->reference_number ?? '—' }}</td>
                                <td>{{ $alloc->payment->pay_method ?? '—' }}</td>
                                <td class="num">{{ number_format((float) $alloc->amount, 2) }}</td>
                                <td>
                                    @if($alloc->reversed_at)
                                        <span class="pr-badge pr-badge--void">Reversed</span>
                                        <div style="font-size:.72rem;color:var(--pr-gray-500);">{{ $alloc->reversal_reason }}</div>
                                    @else
                                        <span class="pr-badge pr-badge--paid">Applied</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Manual actions --}}
    @if(!$bill->isVoid())
        <div class="pr-card">
            <div class="pr-card__header">
                <h3 class="pr-card__title"><i class="bi bi-tools me-2" style="color:var(--pr-gold);"></i>Corrections and void</h3>
            </div>
            <div class="pr-card__body">
                <form method="POST" action="{{ route('manager.bills.adjust', $bill->id) }}" style="margin-bottom:26px;">
                    @csrf
                    <div class="pr-grid-2">
                        <div class="pr-field">
                            <label>Amount (PHP)</label>
                            <input type="number" name="amount" step="0.01" required placeholder="Negative for a credit">
                            <div class="pr-field__hint">Positive adds a charge; negative credits the tenant.</div>
                        </div>
                        <div class="pr-field">
                            <label>Type</label>
                            <select name="type" required>
                                <option value="correction">Correction</option>
                                <option value="goodwill">Goodwill</option>
                                <option value="rounding">Rounding</option>
                            </select>
                        </div>
                    </div>
                    <div class="pr-field">
                        <label>Reason (shown to the tenant)</label>
                        <textarea name="reason" rows="2" required></textarea>
                    </div>
                    <button type="submit" class="pr-btn pr-btn--gold">Record correction</button>
                </form>

                <form method="POST" action="{{ route('manager.bills.void', $bill->id) }}"
                      onsubmit="return confirm('Void this bill? It stays visible to the tenant, marked void.');">
                    @csrf
                    <div class="pr-field">
                        <label>Void this bill — reason</label>
                        <input type="text" name="void_reason" required placeholder="e.g. Issued to the wrong room">
                        <div class="pr-field__hint">
                            Only possible while nothing has been paid against it. If money has already
                            landed, post a credit correction instead.
                        </div>
                    </div>
                    <button type="submit" class="pr-btn pr-btn--danger"
                            {{ (float) $bill->amount_paid > 0 ? 'disabled' : '' }}>
                        <i class="bi bi-slash-circle"></i> Void bill
                    </button>
                </form>
            </div>
        </div>
    @endif

    <a href="{{ route('manager.bills.index') }}" class="pr-btn pr-btn--outline">← Back to bills</a>

@endsection

@push('scripts')
@endpush
