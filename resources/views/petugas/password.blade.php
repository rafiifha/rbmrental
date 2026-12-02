@extends('layouts.app')

@section('title', 'Ganti password')
@section('heading', 'Ganti password')
@section('subheading', 'Gunakan minimal 8 karakter yang sulit ditebak.')
@section('back', route('dashboard'))

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="card max-w-lg space-y-5 p-6">
        @csrf @method('PUT')
        @foreach ([['password_lama', 'Password saat ini', 'current-password'], ['password', 'Password baru', 'new-password'], ['password_confirmation', 'Ulangi password baru', 'new-password']] as [$name, $label, $ac])
            <div>
                <label class="label" for="{{ $name }}">{{ $label }}</label>
                <input id="{{ $name }}" name="{{ $name }}" type="password" required autocomplete="{{ $ac }}"
                       class="input @error($name) input-invalid @enderror">
                @error($name)<p class="error">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <button class="btn btn-primary" data-loading="Menyimpan..."><i data-lucide="lock"></i> Simpan password</button>
    </form>
@endsection
