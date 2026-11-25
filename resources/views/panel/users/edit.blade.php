@extends('layouts.app')

@section('title', __('app.users.edit_title', ['name' => $user->name]).' · '.__('app.brand'))

@section('content')
    <div class="max-w-[1720px]">
        <h1 class="mb-6 text-2xl font-bold tracking-tight">{{ __('app.users.edit_title', ['name' => $user->name]) }}</h1>

        <form method="POST" action="{{ route('panel.users.update', $user) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('panel.users._form')
        </form>
    </div>
@endsection
