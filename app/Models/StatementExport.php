<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An asynchronous statement export. It stays "processing" until ready_at, then becomes
 * "ready" (or "failed" when the filters match no transactions). No queue worker is
 * needed: the status is resolved whenever the export is read.
 */
class StatementExport extends Model
{
    protected $fillable = [
        'reference', 'user_id', 'account_id', 'filters', 'status', 'row_count', 'failure_code', 'ready_at', 'downloaded_at',
    ];

    protected $casts = [
        'filters' => 'array',
        'ready_at' => 'datetime',
        'downloaded_at' => 'datetime',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** 0–95 while processing (based on elapsed time), 100 once finished. */
    public function progress(): int
    {
        if ($this->status !== 'processing') {
            return 100;
        }
        $total = max(1, $this->ready_at->getTimestamp() - $this->created_at->getTimestamp());
        $done = now()->getTimestamp() - $this->created_at->getTimestamp();

        return (int) max(0, min(95, floor($done / $total * 100)));
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'progress' => $this->progress(),
            'account_id' => $this->account_id,
            'account_number' => $this->account?->account_number,
            'filters' => $this->filters ?: (object) [],
            'row_count' => $this->row_count,
            'failure_code' => $this->failure_code,
            'failure_message' => $this->failure_code === 'NO_TRANSACTIONS' ? 'No transactions match the selected filters.' : null,
            'ready_at' => $this->ready_at?->toIso8601String(),
            'download_url' => $this->status === 'ready' ? "/api/v1/statement-exports/{$this->id}/download" : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
