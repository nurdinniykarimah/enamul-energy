@extends('layouts.app')

@section('title', $rec ? 'Ubah '.$page['title'] : 'Tambah '.$page['title'])

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">{{ $rec ? 'Ubah' : $module->createLabel() }} - {{ $page['title'] }}</div>
        <div class="card-body">
            <form method="POST" action="{{ $rec ? route('form.update', [$slug, $rec->id]) : route('form.store', $slug) }}" @if ($module->multipart()) enctype="multipart/form-data" @endif>
                @csrf
                @if ($rec) @method('PUT') @endif

                <div class="row g-3">
                    @foreach ($fields as $f)
                        @php
                            $name = $f['name'];
                            $type = $f['type'] ?? 'text';
                            $value = old($name, $f['value'] ?? ($rec->$name ?? null));
                            if (in_array($type, ['time']) && is_string($value)) { $value = substr($value, 0, 5); }
                        @endphp
                        <div class="col-md-{{ $f['col'] ?? 6 }}">
                            <label class="form-label" for="f_{{ $name }}">{{ $f['label'] }} @if ($f['required'] ?? false)<span class="text-danger">*</span>@endif</label>

                            @if ($type === 'textarea')
                                <textarea id="f_{{ $name }}" name="{{ $name }}" rows="3" class="form-control @error($name) is-invalid @enderror" @required($f['required'] ?? false)>{{ $value }}</textarea>
                            @elseif ($type === 'select')
                                <select id="f_{{ $name }}" name="{{ $name }}" class="form-select @error($name) is-invalid @enderror" @required($f['required'] ?? false)>
                                    <option value="">{{ $f['placeholder'] ?? 'Pilih...' }}</option>
                                    @foreach ($f['options'] as $optValue => $optLabel)
                                        <option value="{{ $optValue }}" @selected((string) $value === (string) $optValue)>{{ $optLabel }}</option>
                                    @endforeach
                                </select>
                            @elseif ($type === 'file')
                                <input id="f_{{ $name }}" type="file" name="{{ $name }}" accept=".pdf,.jpg,.jpeg,.png" class="form-control @error($name) is-invalid @enderror">
                            @else
                                <input id="f_{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" @if (isset($f['step'])) step="{{ $f['step'] }}" @endif
                                       class="form-control @error($name) is-invalid @enderror" @required($f['required'] ?? false) autocomplete="off">
                            @endif

                            @error($name) <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @isset($f['help']) <div class="form-text">{{ $f['help'] }}</div> @endisset
                        </div>
                    @endforeach
                </div>

                @if ($module->partial())
                    @include($module->partial())
                @endif

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route($slug) }}" class="btn btn-light">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
