@extends('layouts.app')

@section('title', __('app.users.new').' · '.__('app.brand'))

@section('content')
    <div class="max-w-[1720px]">
        <h1 class="mb-6 text-2xl font-bold tracking-tight">{{ __('app.users.new') }}</h1>

        <form method="POST" action="{{ route('panel.users.store') }}" enctype="multipart/form-data">
            @csrf
            @include('panel.users._form')
        </form>
    </div>
@endsection
