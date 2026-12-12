@extends('layouts.admin')
@section('page-title')
    {{ __($title) }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('Branding') }}</li>
    <li class="breadcrumb-item">{{ __($title) }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-5">
            <div class="card">
                <div class="card-header"><h5>{{ __('New Campaign') }}</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('marketing.store', $type) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group mb-3">
                            <label class="form-label" for="name">{{ __('Campaign Name') }}</label>
                            <input class="form-control" type="text" name="name" id="name" value="{{ old('name') }}" required>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label" for="contacts_file">
                                {{ $type === 'email' ? __('Email List File') : __('Phone Number List File') }}
                            </label>
                            <input class="form-control" type="file" name="contacts_file" id="contacts_file"
                                accept=".csv,.txt,.xlsx,.xls" required>
                            <small class="text-muted">
                                {{ __('CSV, TXT or Excel (max 5 MB). One') }}
                                {{ $type === 'email' ? __('email address') : __('number') }}
                                {{ __('per line, or separated by commas. Duplicates and invalid entries are skipped.') }}
                            </small>
                        </div>

                        @if ($type === 'email')
                            <div class="form-group mb-3">
                                <label class="form-label" for="subject">{{ __('Subject') }}</label>
                                <input class="form-control" type="text" name="subject" id="subject" value="{{ old('subject') }}" required>
                            </div>
                        @endif

                        @if ($type === 'call')
                            <div class="form-group mb-3">
                                <label class="form-label" for="voice_file">{{ __('Voice File') }}</label>
                                <input class="form-control" type="file" name="voice_file" id="voice_file"
                                    accept=".mp3,.wav,.ogg,.m4a,.aac" required>
                                <small class="text-muted">{{ __('MP3, WAV, OGG, M4A or AAC (max 10 MB).') }}</small>
                            </div>
                        @endif

                        <div class="form-group mb-3">
                            <label class="form-label" for="message">
                                {{ $type === 'call' ? __('Note (optional)') : __('Message') }}
                            </label>
                            <textarea class="form-control" name="message" id="message" rows="{{ $type === 'email' ? 8 : 4 }}"
                                {{ $type === 'call' ? '' : 'required' }}>{{ old('message') }}</textarea>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">{{ __('Upload & Save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-7">
            <div class="card">
                <div class="card-header"><h5>{{ __('Campaigns') }}</h5></div>
                <div class="card-body table-border-style">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Recipients') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Created') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($campaigns as $c)
                                    <tr>
                                        <td>{{ $c->name }}</td>
                                        <td>{{ $c->total_recipients }}
                                            @if ($c->invalid_count)
                                                <small class="text-muted">({{ $c->invalid_count }} {{ __('skipped') }})</small>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-warning">{{ ucfirst($c->status) }}</span></td>
                                        <td>{{ $c->created_at->format('Y-m-d H:i') }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('marketing.show', $c->id) }}" class="btn btn-sm btn-info">{{ __('View') }}</a>
                                            <form method="POST" action="{{ route('marketing.destroy', $c->id) }}" class="d-inline"
                                                onsubmit="return confirm('{{ __('Delete this campaign?') }}')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-danger">{{ __('Delete') }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">{{ __('No campaigns yet.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
