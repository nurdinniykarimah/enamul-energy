@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Nama</dt><dd class="col-sm-9">{{ auth()->user()->name }}</dd>
                <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ auth()->user()->email }}</dd>
                <dt class="col-sm-3">Peran</dt><dd class="col-sm-9">{{ auth()->user()->role->label() }}</dd>
                @if ($employee = auth()->user()->employee)
                    <dt class="col-sm-3">ID Karyawan</dt><dd class="col-sm-9">{{ $employee->employee_code }}</dd>
                    <dt class="col-sm-3">Nama kepegawaian</dt><dd class="col-sm-9">{{ auth()->user()->name }}</dd>
                    <dt class="col-sm-3">Jabatan</dt><dd class="col-sm-9">{{ $employee->position }}</dd>
                    <dt class="col-sm-3">Bergabung</dt><dd class="col-sm-9">{{ $employee->join_date->translatedFormat('d F Y') }}</dd>
                    <dt class="col-sm-3">No. HP</dt><dd class="col-sm-9">{{ $employee->phone ?: '-' }}</dd>
                    <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $employee->address ?: '-' }}</dd>
                @else
                    <dt class="col-sm-3">Data kepegawaian</dt><dd class="col-sm-9 text-secondary mb-0">Belum ditautkan.</dd>
                @endif
            </dl>
        </div>
    </div>
@endsection
