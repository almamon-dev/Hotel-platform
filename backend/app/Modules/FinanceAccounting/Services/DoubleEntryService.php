<?php

namespace App\Modules\FinanceAccounting\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class DoubleEntryService
{
    /**
     * Post a balanced double-entry journal within an atomic DB transaction.
     * Enforces:
     * - Period & business_date lock check
     * - Debit >= 0, Credit >= 0, never both > 0 on same line
     * - SUM(debit_cents) === SUM(credit_cents) && > 0
     *
     * @param  array{
     *     business_date: string,
     *     entry_date?: string,
     *     source_module?: string,
     *     source_ref?: string|null,
     *     description: string,
     *     attachment_url?: string|null,
     *     currency?: string,
     *     exchange_rate?: float,
     *     lines: list<array{account_id: int, cost_center_id?: int|null, debit_cents: int, credit_cents: int, memo?: string|null}>
     * }  $data
     */
    public function postJournal(int $tenantId, array $data, object $actor): object
    {
        $businessDate = (string) $data['business_date'];
        $entryDate = (string) ($data['entry_date'] ?? $businessDate);
        $lines = $data['lines'] ?? [];

        if (count($lines) < 2) {
            throw new RuntimeException('A double-entry journal requires at least 2 lines.');
        }

        $isLocked = DB::table('period_locks')
            ->where('tenant_id', $tenantId)
            ->where('business_date', $businessDate)
            ->where('is_locked', true)
            ->exists();

        if ($isLocked) {
            throw new RuntimeException("Business date {$businessDate} is locked after Night Audit. Post an adjustment on an open date.");
        }

        $period = DB::table('fiscal_periods')
            ->where('tenant_id', $tenantId)
            ->whereDate('start_date', '<=', $businessDate)
            ->whereDate('end_date', '>=', $businessDate)
            ->first();

        if ($period && $period->status !== 'open') {
            throw new RuntimeException("Fiscal period {$period->code} is {$period->status}. Cannot post new entries.");
        }

        $totalDebit = 0;
        $totalCredit = 0;
        $rate = (float) ($data['exchange_rate'] ?? 1.0);

        foreach ($lines as $idx => $line) {
            $debit = (int) ($line['debit_cents'] ?? 0);
            $credit = (int) ($line['credit_cents'] ?? 0);

            if ($debit < 0 || $credit < 0) {
                throw new RuntimeException("Line #{$idx}: Debit and credit amounts must be non-negative.");
            }
            if ($debit > 0 && $credit > 0) {
                throw new RuntimeException("Line #{$idx}: A single journal line cannot have both debit and credit.");
            }
            if ($debit === 0 && $credit === 0) {
                throw new RuntimeException("Line #{$idx}: Either debit or credit must be greater than zero.");
            }

            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        if ($totalDebit <= 0 || $totalDebit !== $totalCredit) {
            throw new RuntimeException("Unbalanced journal: Debit ({$totalDebit}) must equal Credit ({$totalCredit}).");
        }

        return DB::transaction(function () use ($tenantId, $data, $lines, $businessDate, $entryDate, $period, $totalDebit, $totalCredit, $rate, $actor) {
            $seq = DB::table('journal_entries')->where('tenant_id', $tenantId)->count() + 1;
            $entryNo = sprintf('JE-%s-%04d', date('Ym', strtotime($businessDate)), $seq);
            $now = now();

            $entryId = DB::table('journal_entries')->insertGetId([
                'tenant_id' => $tenantId,
                'entry_no' => $entryNo,
                'entry_date' => $entryDate,
                'business_date' => $businessDate,
                'fiscal_period_id' => $period?->id,
                'source_module' => (string) ($data['source_module'] ?? 'manual'),
                'source_ref' => $data['source_ref'] ?? null,
                'description' => (string) $data['description'],
                'attachment_url' => $data['attachment_url'] ?? null,
                'status' => 'posted',
                'total_debit_cents' => $totalDebit,
                'total_credit_cents' => $totalCredit,
                'currency' => strtoupper((string) ($data['currency'] ?? 'BDT')),
                'exchange_rate' => $rate,
                'created_by' => $actor->id ?? null,
                'created_by_name' => $actor->name ?? 'System',
                'approved_by' => $actor->id ?? null,
                'approved_by_name' => $actor->name ?? 'System',
                'posted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($lines as $line) {
                $debit = (int) ($line['debit_cents'] ?? 0);
                $credit = (int) ($line['credit_cents'] ?? 0);

                DB::table('journal_lines')->insert([
                    'tenant_id' => $tenantId,
                    'journal_entry_id' => $entryId,
                    'account_id' => (int) $line['account_id'],
                    'cost_center_id' => isset($line['cost_center_id']) ? (int) $line['cost_center_id'] : null,
                    'debit_cents' => $debit,
                    'credit_cents' => $credit,
                    'base_debit_cents' => (int) round($debit * $rate),
                    'base_credit_cents' => (int) round($credit * $rate),
                    'memo' => $line['memo'] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $this->logAudit($tenantId, $actor, 'journal.posted', 'journal_entry', $entryNo, "Posted {$entryNo}: {$data['description']} (DR/CR {$totalDebit})");

            return DB::table('journal_entries')->where('id', $entryId)->first();
        });
    }

    /**
     * Reverse a posted journal entry (posted entries cannot be deleted or edited directly).
     */
    public function reverseJournal(int $tenantId, int $journalId, string $reason, object $actor): object
    {
        $original = DB::table('journal_entries')
            ->where('tenant_id', $tenantId)
            ->where('id', $journalId)
            ->first();

        if (! $original) {
            throw new RuntimeException('Journal entry not found.');
        }

        if ($original->status !== 'posted') {
            throw new RuntimeException("Only posted journals can be reversed (current status: {$original->status}).");
        }

        $origLines = DB::table('journal_lines')
            ->where('tenant_id', $tenantId)
            ->where('journal_entry_id', $journalId)
            ->get();

        $reversedLines = [];
        foreach ($origLines as $line) {
            $reversedLines[] = [
                'account_id' => $line->account_id,
                'cost_center_id' => $line->cost_center_id,
                'debit_cents' => (int) $line->credit_cents,
                'credit_cents' => (int) $line->debit_cents,
                'memo' => 'Reversal: '.($line->memo ?? $original->entry_no),
            ];
        }

        $openDate = date('Y-m-d');
        $reversing = $this->postJournal($tenantId, [
            'business_date' => $openDate,
            'entry_date' => $openDate,
            'source_module' => 'reversal',
            'source_ref' => $original->entry_no,
            'description' => "Reversal of {$original->entry_no}: {$reason}",
            'currency' => $original->currency,
            'exchange_rate' => (float) $original->exchange_rate,
            'lines' => $reversedLines,
        ], $actor);

        DB::table('journal_entries')
            ->where('id', $original->id)
            ->update([
                'status' => 'reversed',
                'reversing_entry_id' => $reversing->id,
                'updated_at' => now(),
            ]);

        $this->logAudit($tenantId, $actor, 'journal.reversed', 'journal_entry', $original->entry_no, "Reversed {$original->entry_no} via {$reversing->entry_no}: {$reason}");

        return $reversing;
    }

    public function logAudit(int $tenantId, object $actor, string $action, string $entityType, ?string $entityRef, string $summary): void
    {
        DB::table('finance_audit_logs')->insert([
            'tenant_id' => $tenantId,
            'user_id' => $actor->id ?? null,
            'actor_name' => $actor->name ?? 'System',
            'actor_role' => $actor->role ?? 'finance',
            'action' => $action,
            'entity_type' => $entityType,
            'entity_ref' => $entityRef,
            'summary' => $summary,
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'created_at' => now(),
        ]);
    }
}

