@extends('layouts.app')

@section('title', 'USSD Simulator')
@section('workspace', true)
@section('description', 'A web-based USSD Simulator by Speso, built with Laravel and Livewire to test, debug, and preview USSD applications seamlessly.')

@section('content')
    <livewire:simulator />
@endsection
