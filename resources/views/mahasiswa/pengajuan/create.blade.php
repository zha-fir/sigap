@extends('layouts.app')

@section('title', 'Ajukan Surat')

@section('content')
    {{-- BARU: tentukan tujuan tombol Kembali --}}
    @php
        $asal = request('dari') === 'dashboard' ? 'dashboard' : null;
        $kembaliUrl = $asal ? route('mahasiswa.dashboard') : route('mahasiswa.pengajuan.index');
    @endphp

        <div class="d-flex justify-content-between align-items-start mb-3">
        <h1 class="h4 mb-0">Ajukan Surat</h1>
        {{-- BARU: href memakai $kembaliUrl --}}
        <a href="{{ $kembaliUrl }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    @if (isset($infoLayanan))
        @include('mahasiswa.partials.info-layanan', [
            'infoLayanan' => $infoLayanan,
            'compact' => true,
            'tampilkanEstimasi' => true,
        ])
    @endif

    @if (! $template)
        <div class="alert alert-warning">
            Belum ada template surat yang aktif. Silakan hubungi admin jurusan.
        </div>
    @else

        @if ($templates->count() > 1)
            <form method="GET" action="{{ route('mahasiswa.pengajuan.create') }}" class="mb-3">
                {{-- BARU: dari tidak hilang saat ganti jenis surat --}}
                @if ($asal)<input type="hidden" name="dari" value="{{ $asal }}">@endif
                <label class="form-label">Jenis surat</label>
                <select name="template" class="form-select w-auto" onchange="this.form.submit()">
                    @foreach ($templates as $t)
                        <option value="{{ $t->id }}" @selected($t->id === $template->id)>{{ $t->nama }}</option>
                    @endforeach
                </select>
            </form>
        @else
            <p class="text-muted">{{ $template->jenisSurat->nama ?? $template->nama }}</p>
        @endif

        @include('mahasiswa.partials.form-pengajuan', [
            'action' => route('mahasiswa.pengajuan.store'),
        ])
    @endif
@endsection