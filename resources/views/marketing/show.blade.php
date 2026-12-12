@extends('layouts.admin')
@section('page-title')
    {{ $campaign->name }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('Branding') }}</li>
    <li class="breadcrumb-item"><a href="{{ route('marketing.index', $campaign->type) }}">{{ __($title) }}</a></li>
    <li class="breadcrumb-item">{{ $campaign->name }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5>{{ __('Details') }}</h5></div>
                <div class="card-body">
                    <p><strong>{{ __('Type') }}:</strong> {{ __($title) }}</p>
                    <p><strong>{{ __('Status') }}:</strong> {{ ucfirst($campaign->status) }}</p>
                    <p><strong>{{ __('Recipients') }}:</strong> {{ $campaign->total_recipients }}
                        ({{ $campaign->invalid_count }} {{ __('skipped') }})</p>
                    @if ($campaign->subject)
                        <p><strong>{{ __('Subject') }}:</strong> {{ $campaign->subject }}</p>
                    @endif
                    @if ($campaign->message)
                        <p><strong>{{ __('Message') }}:</strong></p>
                        <div class="border rounded p-2 mb-3" style="white-space:pre-wrap">{{ $campaign->message }}</div>
                    @endif
                    @if ($campaign->voice_file)
                        <p><strong>{{ __('Voice File') }}:</strong></p>
                        <audio controls class="w-100 mb-2" src="{{ route('marketing.file', [$campaign->id, 'voice']) }}"></audio>
                    @endif
                    <a href="{{ route('marketing.file', [$campaign->id, 'contacts']) }}" class="btn btn-sm btn-secondary" target="_blank">{{ __('Original contact file') }}</a>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h5>{{ __('Recipients') }}</h5></div>
                <div class="card-body table-border-style">
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>#</th><th>{{ __('Contact') }}</th><th>{{ __('Status') }}</th></tr></thead>
                            <tbody>
                                @foreach ($recipients as $r)
                                    <tr>
                                        <td>{{ $recipients->firstItem() + $loop->index }}</td>
                                        <td>{{ $r->contact }}</td>
                                        <td>{{ ucfirst($r->status) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $recipients->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
