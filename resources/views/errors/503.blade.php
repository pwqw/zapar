@extends('errors.template')

@section('title', __('app.service_unavailable'))
@section('details', __('app.will_be_right_back', ['brand' => koel_branding('name')]))