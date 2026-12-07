@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    @if (auth()->user()->must_change_password)
        <div class="alert alert-warning">Ganti password awal Anda sebelum memakai sistem.</div>
    @endif

    <div class="card border-0 shadow-sm login-card">
        <div class="card-body">
            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('PUT')
                @foreach (['current_password' => 'Password lama', 'password' => 'Password baru', 'password_confirmation' => 'Ulangi password baru'] as $field => $label)
                    <div class="mb-3">
                        <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                        <input type="password" class="form-control" id="{{ $field }}" name="{{ $field }}" required>
                    </div>
                @endforeach
                <button class="btn btn-primary">Simpan Password</button>
            </form>
        </div>
    </div>
@endsection
