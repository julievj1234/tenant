<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Lease;
use App\Models\Notification;
use App\Models\UtilityBillBatch;
use App\Models\UtilityBillingProof;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * The utility bill ledger.
 *
 *   GET    /manager/bills                      index()     every bill, filterable
 *   POST   /manager/bills                      store()     issue to one lease
 *   POST   /manager/bills/shared               storeShared() split across leases
 *   GET    /manager/bills/{bill}               show()      one bill + its history
 *   POST   /manager/bills/{bill}/reconcile     reconcile() estimate -> actual
 *   POST   /manager/bills/{bill}/adjust        adjust()    manual correction
 *   POST   /manager/bills/{bill}/void          void()      cancel a wrong bill
 *
 * This screen is separate from /manager/utilities (UtilityController), which is
 * the older per-tenant balance view. The distinction: that one shows a single
 * rolled-up number per room, this one shows the individual bills behind it —
 * which is where partial payments and arrears become visible.
 *
 * All arithmetic is in App\Services\BillingService.
 */
class UtilityBillController extends Controller
{
    public function __construct(private BillingService $billing)
    {
    }

    public function index(Request $request)
    {
        $query = UtilityBillingProof::with(['tenant', 'lease.unit', 'batch'])
            ->orderByDesc('created_at');

        if ($status = $request->query('status')) {
            $status === 'arrears'
                ? $query->arrears()
                : $query->where('status', $status);
        }

        if ($type = $request->query('type')) {
            $query->where('billing_type', $type);
        }

        if ($search = $request->query('search')) {
            $query->whereHas('tenant', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $bills = $query->paginate(25)->withQueryString();

        // Leases that can be billed, for the "issue a bill" form.
        $leases = Lease::with(['unit', 'tenant'])
            ->whereIn('lea_status', ['active', 'Active'])
            ->get();

        $summary = [
            'open'      => UtilityBillingProof::open()->get()->sum(fn ($b) => $b->outstanding()),
            'arrears'   => UtilityBillingProof::arrears()->get()->sum(fn ($b) => $b->outstanding()),
            'estimates' => UtilityBillingProof::open()
                ->where('is_estimated', true)->whereNull('reconciled_at')->count(),
        ];

        return view('manager.bills.index', compact('bills', 'leases', 'summary'));
    }

    public function show($id)
    {
        $bill = UtilityBillingProof::with([
            'tenant', 'lease.unit', 'batch.bills.lease',
            'adjustments.createdBy',
            'allocations.payment',
        ])->findOrFail($id);

        return view('manager.bills.show', compact('bill'));
    }

    /** Issue a bill against one lease. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'lease_id'      => 'required|exists:leases,id',
            'billing_type'  => 'required|string|in:Electricity,Water,Repair,Other',
            'billing_month' => 'required|string|max:50',
            'amount'        => 'required|numeric|min:0',
            'due_date'      => 'nullable|date',
            'is_estimated'  => 'nullable|boolean',
            'notes'         => 'nullable|string|max:1000',
            'file'          => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        $lease = Lease::with('tenant')->findOrFail($data['lease_id']);

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('utility_proofs', 'public');
        }

        $bill = $this->billing->issueBill($lease, $data, Auth::user());

        $this->billing->syncLeaseUtilityBalance($lease);

        $this->notifyTenant($lease, $bill);

        return redirect()->route('manager.bills.index')
            ->with('success', 'Bill issued: PHP ' . number_format((float) $bill->amount, 2)
                . ' to ' . ($lease->room_no ?? 'the lease')
                . ($bill->is_estimated ? ' (estimated — reconcile it when the provider bill arrives).' : '.'));
    }

    /**
     * Split one provider bill across several leases (shared meter).
     *
     * The split rule and the remainder policy are recorded on the batch so the
     * answer to "why is my share a centavo more than my neighbour's" is on file
     * rather than being recalculated from memory months later.
     */
    public function storeShared(Request $request)
    {
        $data = $request->validate([
            'lease_ids'        => 'required|array|min:2',
            'lease_ids.*'      => 'exists:leases,id',
            'billing_type'     => 'required|string|in:Electricity,Water,Other',
            'billing_month'    => 'required|string|max:50',
            'total_amount'     => 'required|numeric|min:0.01',
            'due_date'         => 'nullable|date',
            'split_rule'       => 'required|in:equal,headcount,unit_size',
            'remainder_policy' => 'required|in:landlord,designated_tenant',
            'is_estimated'     => 'nullable|boolean',
            'notes'            => 'nullable|string|max:1000',
            'file'             => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        $leases = Lease::with(['unit', 'tenant'])
            ->whereIn('id', $data['lease_ids'])
            ->whereIn('lea_status', ['active', 'Active'])
            ->get();

        if ($leases->count() < 2) {
            return redirect()->back()
                ->with('error', 'A shared bill needs at least two active leases.');
        }

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('utility_proofs', 'public');
        }

        // Splitting the same provider bill twice would double-charge everyone.
        $lock = Cache::lock('shared-bill:' . md5($data['billing_type'] . $data['billing_month'] . $data['total_amount']), 15);

        if (! $lock->get()) {
            return redirect()->back()->with('info', 'That bill is already being split. Give it a moment.');
        }

        try {
            $batch = $this->billing->issueSharedBill($leases, $data, Auth::user());

            foreach ($batch->bills as $bill) {
                if ($bill->lease) {
                    $this->billing->syncLeaseUtilityBalance($bill->lease);
                    $this->notifyTenant($bill->lease, $bill, $batch);
                }
            }
        } catch (\Throwable $e) {
            Log::error('Shared bill split failed: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Could not split that bill: ' . $e->getMessage());
        } finally {
            $lock->release();
        }

        return redirect()->route('manager.bills.index')
            ->with('success', $batch->splitExplanation());
    }

    /**
     * The provider's real bill arrived. Records the difference as an adjustment
     * entry — the original amount the tenant was shown is never rewritten.
     */
    public function reconcile(Request $request, $id)
    {
        $data = $request->validate([
            'actual_amount' => 'required|numeric|min:0',
            'reason'        => 'nullable|string|max:1000',
        ]);

        $bill = UtilityBillingProof::with('lease', 'tenant')->findOrFail($id);

        try {
            $adjustment = $this->billing->reconcileEstimate(
                $bill,
                (float) $data['actual_amount'],
                $data['reason'] ?? null,
                Auth::user()
            );
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        if ($bill->lease) {
            $this->billing->syncLeaseUtilityBalance($bill->lease);
        }

        if (! $adjustment) {
            return redirect()->back()
                ->with('success', 'Reconciled — the estimate matched the actual bill, so nothing changed.');
        }

        $isCredit = $adjustment->isCredit();
        $amount   = number_format(abs((float) $adjustment->amount), 2);

        if ($bill->tenant) {
            Notification::create([
                'user_id' => $bill->tenant->id,
                'title'   => 'Utility Bill Reconciled',
                'message' => 'Your estimated ' . strtolower((string) $bill->billing_type) . ' bill for '
                    . $bill->billing_month . ' has been reconciled against the actual provider bill. '
                    . ($isCredit
                        ? 'You have been credited PHP ' . $amount . '.'
                        : 'An additional PHP ' . $amount . ' has been charged.')
                    . ' Now outstanding: PHP ' . number_format($bill->outstanding(), 2) . '.',
            ]);
        }

        return redirect()->back()->with('success',
            'Reconciled. ' . ($isCredit ? 'Credit' : 'Additional charge') . ' of PHP ' . $amount . ' recorded.');
    }

    /** A manual correction, for anything that is not an estimate reconciliation. */
    public function adjust(Request $request, $id)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|not_in:0',
            'type'   => 'required|in:correction,goodwill,rounding',
            'reason' => 'required|string|max:1000',
        ]);

        $bill = UtilityBillingProof::with('lease')->findOrFail($id);

        if ($bill->isVoid()) {
            return redirect()->back()->with('error', 'That bill has been voided.');
        }

        // A credit larger than the bill would leave a negative balance. Cap it
        // and say so rather than quietly creating money.
        $amount = round((float) $data['amount'], 2);

        if ($amount < 0 && abs($amount) > $bill->totalDue()) {
            return redirect()->back()->with('error',
                'That credit is larger than the bill (PHP ' . number_format($bill->totalDue(), 2)
                . '). Void the bill instead, or reduce the credit.');
        }

        $bill->adjustments()->create([
            'type'       => $data['type'],
            'amount'     => $amount,
            'reason'     => $data['reason'],
            'created_by' => Auth::id(),
        ]);

        $bill->refresh()->syncPaidTotals()->save();

        if ($bill->lease) {
            $this->billing->syncLeaseUtilityBalance($bill->lease);
        }

        return redirect()->back()->with('success', 'Adjustment recorded. The original bill amount is unchanged.');
    }

    /**
     * Void a bill that should never have been issued.
     *
     * Voiding rather than deleting: a bill the tenant has already seen has to
     * stay visible, marked void with a reason, so a tenant who queries a charge
     * they remember is not told it never existed.
     */
    public function void(Request $request, $id)
    {
        $data = $request->validate([
            'void_reason' => 'required|string|max:500',
        ]);

        $bill = UtilityBillingProof::with('lease')->findOrFail($id);

        if ((float) $bill->amount_paid > 0) {
            return redirect()->back()->with('error',
                'That bill has PHP ' . number_format((float) $bill->amount_paid, 2)
                . ' paid against it. Reverse the payment first, or post a credit adjustment instead.');
        }

        $bill->update([
            'status'      => UtilityBillingProof::STATUS_VOID,
            'voided_at'   => Carbon::now(),
            'void_reason' => $data['void_reason'],
        ]);

        if ($bill->lease) {
            $this->billing->syncLeaseUtilityBalance($bill->lease);
        }

        return redirect()->route('manager.bills.index')->with('success', 'Bill voided.');
    }

    private function notifyTenant(Lease $lease, UtilityBillingProof $bill, ?UtilityBillBatch $batch = null): void
    {
        if (! $lease->user_id) {
            return;
        }

        $message = 'A ' . strtolower((string) $bill->billing_type) . ' bill of PHP '
            . number_format((float) $bill->amount, 2) . ' for ' . $bill->billing_month
            . ' has been issued for room ' . ($lease->room_no ?? 'N/A') . '.';

        if ($bill->due_date) {
            $message .= ' Due ' . Carbon::parse($bill->due_date)->format('M d, Y') . '.';
        }

        if ($bill->is_estimated) {
            $message .= ' This is an estimate — it will be corrected once the provider bill arrives.';
        }

        if ($batch) {
            $message .= ' ' . $batch->splitExplanation();
        }

        Notification::create([
            'user_id' => $lease->user_id,
            'title'   => 'New Utility Bill',
            'message' => $message,
        ]);
    }
}
