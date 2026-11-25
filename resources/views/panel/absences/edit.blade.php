@extends('layouts.app')

@section('title', __('app.absences.edit').' · '.__('app.brand'))

@section('content')
    <div class="max-w-[1720px]">
        <h1 class="mb-6 text-2xl font-bold tracking-tight">{{ __('app.absences.edit') }}</h1>

        <form method="POST" action="{{ route('panel.absences.update', $absence) }}">
            @csrf
            @method('PUT')
            @include('panel.absences._form')
        </form>
    </div>
@endsection
