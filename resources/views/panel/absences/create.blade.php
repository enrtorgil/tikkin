@extends('layouts.app')

@section('title', __('app.absences.new').' · '.__('app.brand'))

@section('content')
    <div class="max-w-[1720px]">
        <h1 class="mb-6 text-2xl font-bold tracking-tight">{{ __('app.absences.new') }}</h1>

        <form method="POST" action="{{ route('panel.absences.store') }}">
            @csrf
            @include('panel.absences._form')
        </form>
    </div>
@endsection
