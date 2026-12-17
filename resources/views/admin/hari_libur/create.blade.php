@extends('layouts.app')

@section('title', 'Tambah Hari Libur')

@section('content')
    <h1 class="h4 mb-3">Tambah Hari Libur</h1>

    <div class="card" style="max-width: 600px;">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.hari-libur.store') }}">
                @include('admin.hari_libur._form')
            </form>
        </div>
    </div>
@endsection