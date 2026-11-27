@extends('layouts.app')
@section('title', 'Transaction Receipt')
@section('subtitle', 'Printable e-receipt')

{{-- Opened in a NEW TAB (target="_blank") from the transfer result and the transaction list. --}}
@section('content')
    <div class="card receipt" style="max-width:560px;margin:0 auto" data-testid="receipt">
        <div id="receipt-loading" data-testid="receipt-loading"><span class="loader"></span> Loading receipt…</div>
        <div id="receipt-error" class="alert alert-error hidden" data-testid="receipt-error"></div>
        <div id="receipt-body" class="hidden">
            <h2 style="margin:0" data-testid="receipt-title">Transaction receipt</h2>
            <div class="amount" data-testid="receipt-amount">—</div>
            <dl class="review-list">
                <dt>Reference no.</dt><dd class="mono" data-testid="receipt-reference"></dd>
                <dt>Type</dt><dd data-testid="receipt-type"></dd>
                <dt>Account</dt><dd class="mono" data-testid="receipt-account"></dd>
                <dt>Counterparty</dt><dd class="mono" data-testid="receipt-counterparty"></dd>
                <dt>Description</dt><dd data-testid="receipt-description"></dd>
                <dt>Date &amp; time</dt><dd data-testid="receipt-date"></dd>
                <dt>Balance after</dt><dd data-testid="receipt-balance"></dd>
                <dt>Customer</dt><dd data-testid="receipt-customer"></dd>
            </dl>
            <div class="btn-group" style="justify-content:center">
                <button type="button" class="btn btn-ghost" onclick="window.print()" data-testid="receipt-print"><svg class="ic"><use href="#i-printer"/></svg> Print</button>
                <button type="button" class="btn btn-primary" onclick="window.close()" data-testid="receipt-close">Close tab</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(async () => {
    const REF = @json($reference);
    const $ = (id) => document.querySelector(`[data-testid="${id}"]`);
    try {
        const { transaction: t } = await QN.api('GET', `/transactions/${encodeURIComponent(REF)}`);
        $('receipt-amount').textContent = (t.type === 'debit' ? '−' : '+') + QN.money(t.amount);
        $('receipt-reference').textContent = t.reference;
        $('receipt-type').textContent = `${t.type} · ${t.category.replace('_', ' ')}`;
        $('receipt-account').textContent = t.account_number;
        $('receipt-counterparty').textContent = t.counterparty_account || '—';
        $('receipt-description').textContent = t.description;
        $('receipt-date').textContent = QN.date(t.created_at);
        $('receipt-balance').textContent = QN.money(t.balance_after);
        $('receipt-customer').textContent = t.customer_name;
        document.title = `Receipt ${t.reference} · QA Nexus Bank`;
        document.getElementById('receipt-body').classList.remove('hidden');
    } catch (e) {
        $('receipt-error').textContent = e.message;
        $('receipt-error').classList.remove('hidden');
    } finally {
        document.getElementById('receipt-loading').classList.add('hidden');
    }
})();
</script>
@endpush
