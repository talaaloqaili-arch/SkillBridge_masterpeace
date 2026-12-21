@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Payments')
@section('subtitle', 'Review Stripe payments and exchange requests.')

@section('content')
  <div class="stats payment-stats">
    <x-stat icon="fa-coins" label="Total Payments" :value="$stats['total']" />
    <x-stat icon="fa-circle-check" label="Successful" :value="$stats['paid']" />
    <x-stat icon="fa-clock" label="Pending Review" :value="$stats['pending_review']" />
    <x-stat icon="fa-thumbs-up" label="Approved" :value="$stats['approved']" />
    <x-stat icon="fa-ban" label="Rejected" :value="$stats['rejected']" />
    <x-stat icon="fa-money-bill-transfer" label="Refunded" :value="$stats['refunded_amount']" />
  </div>

  <form class="toolbar" method="GET" action="{{ route('admin.payments.index') }}" role="search">
    <input class="inp" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name or payment ID">
    <select class="inp" name="admin_review_status">
      <option value="">All review statuses</option>
      @foreach(['pending' => 'Pending Review', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label)
        <option value="{{ $value }}" @selected(($filters['admin_review_status'] ?? '') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <select class="inp" name="status">
      <option value="">All payment statuses</option>
      @foreach(\App\Models\Payment::STATUSES as $status)
        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
      @endforeach
    </select>
    <input class="inp" type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="From date">
    <input class="inp" type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="To date">
    <button class="b by" type="submit">Filter</button>
  </form>

  <section class="panel mt">
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Payment ID</th><th>User</th><th>Partner</th><th>Amount</th><th>Payment date</th><th>Payment</th><th>Review</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($payments as $payment)
          <tr>
            <td>#{{ $payment->id }}</td>
            <td>{{ $payment->payer->name }}</td>
            <td>{{ $payment->receiver->name }}</td>
            <td>{{ \App\Support\CurrencyAmount::format($payment->amount, $payment->currency) }} {{ $payment->currency }}</td>
            <td>{{ $payment->paid_at?->format('M j, Y H:i') ?? $payment->created_at->format('M j, Y') }}</td>
            <td><x-badge :status="$payment->status" /></td>
            <td><x-badge :status="$payment->admin_review_status" /></td>
            <td><a class="b sm" href="{{ route('admin.payments.show', $payment) }}">View</a></td>
          </tr>
        @empty
          <tr><td colspan="8" class="mu">No payments found.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    <div class="mt">{{ $payments->links() }}</div>
  </section>
@endsection
