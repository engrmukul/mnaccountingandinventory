@if (app()->environment('local') || config('app.demo_login'))
    @php $demoStyle = 'background:#1f2937 !important;color:#fff !important;border:1px solid #1f2937 !important;'; @endphp
    <p class="text-center text-muted mt-3 mb-0">{{ __('Quick demo login') }}</p>
    <div class="row">
        @foreach (['company' => 'Company', 'accountant' => 'Accountant', 'customer' => 'Customer', 'vendor' => 'Vendor'] as $key => $label)
            <div class="col-6 d-grid">
                <a href="{{ route('demo.login', $key) }}" class="btn btn-block mt-2" style="{{ $demoStyle }}">{{ __($label) }}</a>
            </div>
        @endforeach
    </div>
@endif
