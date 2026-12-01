@extends('base')

@section('title', __('app.remote_controller_title', ['brand' => koel_branding('name')]))
@section('manifest', route('manifest.remote'))

@push('scripts')
    @vite(['resources/assets/js/remote/app.ts'])
@endpush
