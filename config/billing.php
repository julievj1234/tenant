<?php

/*
|--------------------------------------------------------------------------
| Billing rules
|--------------------------------------------------------------------------
| Every rule that decides "who owes what centavo" lives here, in one place,
| so it is consistent and testable. Nothing in app/ should hard-code these.
|
| Tests: tests/Feature/BillingTest.php
| Docs:  docs/BILLING-AND-COLLECTIONS.md
*/

return [

    /*
    | The smallest unit of currency we will ever charge. PHP centavo = 0.01.
    | Every per-tenant share is rounded to this before it is written to a bill.
    */
    'currency_precision' => 2,

    /*
    | How a shared bill (one meter, several tenants) is divided.
    | Used as the default when the manager does not pick one on the form.
    |
    |   equal      — every participating lease pays the same
    |   headcount  — proportional to occupants on the lease
    |   unit_size  — proportional to the unit's room_price (our stand-in for size)
    */
    'default_split_rule' => 'equal',

    'split_rules' => ['equal', 'headcount', 'unit_size'],

    /*
    | Rounding leaves a remainder. 1000.00 / 3 = 333.333... → 333.33 each,
    | leaving 0.01 unassigned. Somebody has to take it.
    |
    |   landlord          — the landlord absorbs it. The batch records the
    |                       shortfall in `rounding_absorbed`. Tenants are never
    |                       charged more than their rounded share. (default —
    |                       safest, no tenant can claim they were overcharged)
    |   designated_tenant — the remainder is added to one participant's share.
    |                       Which one is chosen deterministically: largest share
    |                       first, then lowest lease id. Never random, so the
    |                       same input always produces the same bills.
    |
    | Either way the remainder is recorded, never silently dropped.
    */
    'rounding_remainder' => 'landlord',

    /*
    | A tenant pays more than they owe. Never let the excess vanish.
    |
    |   credit — add it to users.user_credit, applied to the next bill
    |   refund — leave it on the payment flagged for manual refund
    */
    'overpayment' => 'credit',

    /*
    | Order in which a utility payment is applied across a tenant's open bills.
    | 'oldest_first' clears arrears before the current month, which is what
    | keeps a tenant from paying this month forever while an old bill ages.
    */
    'allocation_order' => 'oldest_first',

    /*
    | Days after issue that a utility bill is due, when the manager does not
    | set a due date explicitly.
    */
    'default_bill_due_days' => 15,

    /*
    | Monthly rent accrual.
    |
    | Rent used to be charged twice in a lease's whole life — once at approval
    | and again at each yearly renewal — so a tenant who paid their first month
    | owed nothing for the next eleven. The `rent:charge` command now raises
    | one month per lease per month.
    |
    |   auto_charge         master switch. Off means no rent is ever raised
    |                       automatically and the manager does it by hand.
    |   due_days_after_start
    |                       how long after a month begins its rent is due.
    |                       30 preserves the behaviour set at approval, where
    |                       due_date was start + 1 month.
    |   max_catchup_months  the most a single run will raise for one lease.
    |                       A server whose cron has been dead for six months
    |                       must not silently bill six months in one night —
    |                       it stops at the cap and says so in the log, so a
    |                       person decides what to do about the rest.
    |
    | penalty: the 10% late fee. It used to be applied inside
    | Tenant\PaymentController@index — a GET request — so a tenant who never
    | opened their payments page was never penalised and one who did was.
    | It is assessed by the same scheduled command now.
    |
    |   grace_days          days after the due date before a penalty applies.
    |                       0 matches the old behaviour.
    |   once_per_cycle      one missed due date, one penalty. Without this the
    |                       nightly cron would re-penalise the same overdue
    |                       month every night.
    */
    'rent' => [
        'auto_charge'          => true,
        'due_days_after_start' => 30,
        'max_catchup_months'   => 3,

        'penalty' => [
            'enabled'        => true,
            'rate'           => 0.10,
            'grace_days'     => 0,
            'once_per_cycle' => true,
        ],
    ],

    /*
    | Advance rent — paying next month's rent (or the next six) before it is
    | due. Held on the lease, ring-fenced to rent, never spent on utilities.
    |
    |   max_months        the most a tenant may pay forward in one go. A cap
    |                     exists because prepaid rent is the landlord holding
    |                     the tenant's money: if the lease ends early it has to
    |                     be given back, and an uncapped balance turns a small
    |                     dispute into a large one. 12 keeps it inside the
    |                     lease term.
    |   settle_arrears_first
    |                     an advance payment clears what is already owed before
    |                     any of it buys a future month. Paying March forward
    |                     while February is unpaid is not a thing — the tenant
    |                     would still be in arrears and still be accruing the
    |                     10% penalty, having just handed over the money.
    */
    'advance_rent' => [
        'enabled'              => true,
        'max_months'           => 12,
        'settle_arrears_first' => true,
    ],

    /*
    | Estimated bills. When the provider's bill has not arrived by the time
    | rent is due, the manager can issue an estimate and reconcile it later.
    | Reconciliation NEVER edits the original bill — it writes an adjustment
    | row (see bill_adjustments) so the history stays intact.
    */
    'estimates' => [
        'enabled' => true,
        // Warn on the collections screen if an estimate is this old and still
        // not reconciled against a real provider bill.
        'stale_after_days' => 45,
    ],
];
