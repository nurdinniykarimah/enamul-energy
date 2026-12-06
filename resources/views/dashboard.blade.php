@extends('layouts.guest')

@section('title', 'Dashboard')

@section('content')
<div class="card border-0 shadow">
    <div class="card-body p-4">
        <h1 class="h4">Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="text-secondary">Login berhasil.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-danger">Keluar</button>
        </form>
    </div>
</div>
@endsection