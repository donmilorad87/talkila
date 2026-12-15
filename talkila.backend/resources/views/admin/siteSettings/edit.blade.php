@extends('layout.mainlayout')
@section('content')
<div class="row">
    <div class="col-xl-12">
        <div class="card mb-30">
            <div class="card-body">
                <div class="card-header">
                    <h5 class="card-title">Site settings</h5>
                </div>

                @if(session('message'))
                    <div class="alert alert-success" role="status">{{ session('message') }}</div>
                @endif

                <form method="POST" action="{{ route('admin.site-settings.update') }}">
                    @method('PUT')
                    @csrf
                    <div class="form-group">
                        <label for="google_analytics_id">Google Analytics measurement ID</label>
                        <input class="form-control {{ $errors->has('google_analytics_id') ? 'is-invalid' : '' }}" type="text" name="google_analytics_id" id="google_analytics_id" placeholder="G-XXXXXXXXXX" value="{{ old('google_analytics_id', $googleAnalyticsId) }}">
                        @if($errors->has('google_analytics_id'))
                            <div class="invalid-feedback">{{ $errors->first('google_analytics_id') }}</div>
                        @endif
                        <small class="form-text text-muted">Google Analytics → Admin → Data streams → your web stream. Empty = Google Analytics off. Loaded only for visitors who allow "Google Analytics" in the cookie banner.</small>
                    </div>
                    <div class="form-group">
                        <label for="google_tag_manager_id">Google Tag Manager container ID</label>
                        <input class="form-control {{ $errors->has('google_tag_manager_id') ? 'is-invalid' : '' }}" type="text" name="google_tag_manager_id" id="google_tag_manager_id" placeholder="GTM-XXXXXXX" value="{{ old('google_tag_manager_id', $googleTagManagerId) }}">
                        @if($errors->has('google_tag_manager_id'))
                            <div class="invalid-feedback">{{ $errors->first('google_tag_manager_id') }}</div>
                        @endif
                        <small class="form-text text-muted">Optional. Empty = Tag Manager off. Loaded only for visitors who allow "Google Tag Manager" in the cookie banner. Don't also add the same Analytics tag inside Tag Manager, or visits are counted twice.</small>
                    </div>
                    <div class="form-group">
                        <button class="btn btn-danger" type="submit">{{ trans('global.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
