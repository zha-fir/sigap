@extends('layouts.app')

@section('title', 'Pengaturan Layanan')

@section('content')

    <div class="mb-3">
        <h1 class="h4 mb-1">Pengaturan Layanan</h1>
        <p class="text-muted small mb-0">
            Atur kuota harian, pembukaan antrian, dan status kehadiran Operator (WITA).
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Kuota &amp; Antrian Layanan Hari Ini</span>
                    @if ($ringkasanLayanan['status_kehadiran'] === 'izin')
                        <span class="badge text-bg-warning">Izin (Tutup)</span>
                    @elseif($ringkasanLayanan['akhir_pekan'] || $ringkasanLayanan['hari_libur'])
                        <span class="badge text-bg-secondary">Hari Libur / Akhir Pekan</span>
                    @elseif($ringkasanLayanan['kuota'] > 0)
                        <span class="badge text-bg-success">Layanan Aktif</span>
                    @else
                        <span class="badge text-bg-secondary">Kuota Belum Dibuka</span>
                    @endif
                </div>

                <div class="card-body">
                    <div class="row g-2 text-center mb-3">
                        <div class="col-3">
                            <div class="border rounded p-2 bg-light">
                                <div class="small text-muted">Kuota</div>
                                <div class="h5 fw-bold mb-0">{{ $ringkasanLayanan['kuota'] }}</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border rounded p-2 bg-light">
                                <div class="small text-muted">Terpakai</div>
                                <div class="h5 fw-bold mb-0">{{ $ringkasanLayanan['sudah_dibuka'] }}</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border rounded p-2 bg-light">
                                <div class="small text-muted">Sisa Kuota</div>
                                <div class="h5 fw-bold mb-0">{{ $ringkasanLayanan['sisa_kuota'] }}</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border rounded p-2 bg-light">
                                <div class="small text-muted">Menunggu</div>
                                <div class="h5 fw-bold mb-0">{{ $ringkasanLayanan['menunggu_dibuka'] }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="small text-muted mb-3">
                        Tanggal:
                        <strong>{{ $ringkasanLayanan['tanggal']->locale('id')->translatedFormat('d F Y') }}</strong>
                        · Jam: <strong>{{ $ringkasanLayanan['jam_mulai'] }}–{{ $ringkasanLayanan['jam_selesai'] }}
                            WITA</strong>
                        @if ($ringkasanLayanan['sisa_kemarin'] > 0)
                            · Sisa kemarin: <strong
                                class="text-warning-emphasis">{{ $ringkasanLayanan['sisa_kemarin'] }}</strong>
                        @endif
                    </div>

                    <div class="small text-muted mb-3">
                        Kuota default: <strong>{{ $ringkasanLayanan['kuota_default'] }} pengajuan</strong>
                        @if ($ringkasanLayanan['kuota_dari_default'])
                            · hari ini memakai kuota default, belum diubah manual.
                        @else
                            · kuota hari ini sudah diatur manual, setingan default tidak berubah.
                        @endif
                    </div>

                    @if (!empty($ringkasanLayanan['catatan_pergeseran']))
                        <div class="alert alert-warning small py-2 mb-3">
                            <i class="bi bi-clock-history me-1"></i>
                            {{ $ringkasanLayanan['catatan_pergeseran'] }}
                        </div>
                    @elseif($ringkasanLayanan['gelombang_selesai'] && $ringkasanLayanan['menunggu_dibuka'] > 0)
                        <div class="alert alert-info small py-2 mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Gelombang yang dibuka sudah selesai diproses. Anda dapat menambah kuota untuk membuka gelombang
                            berikutnya hari ini.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('operator.layanan.kuota') }}"
                        class="d-flex align-items-end gap-2 mb-2">
                        @csrf
                        <div class="flex-grow-1">
                            <label for="kuota_layanan" class="form-label small fw-semibold mb-1">
                                Kuota Hari Ini
                            </label>
                            <input type="number" id="kuota_layanan" name="kuota" min="0" max="500"
                                value="{{ old('kuota', $ringkasanLayanan['kuota']) }}" class="form-control form-control-sm"
                                @disabled(!$ringkasanLayanan['bisa_buka_antrian']) required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" @disabled(!$ringkasanLayanan['bisa_buka_antrian'])>
                            Simpan Kuota
                        </button>
                    </form>

                    @if ($ringkasanLayanan['bisa_buka_antrian'] && $ringkasanLayanan['sisa_kuota'] > 0)
                        <form method="POST" action="{{ route('operator.layanan.kuota') }}" class="mt-2"
                            onsubmit="return confirm('Tutup kuota hari ini? Pengajuan yang belum dibuka menunggu hari layanan berikutnya. Setingan kuota default tidak berubah.')">
                            @csrf
                            <input type="hidden" name="kuota" value="0">
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-x-circle me-1"></i>Tutup Kuota Hari Ini
                            </button>
                        </form>
                    @endif

                    @if (
                        $ringkasanLayanan['bisa_buka_antrian'] &&
                            $ringkasanLayanan['sisa_kuota'] > 0 &&
                            $ringkasanLayanan['menunggu_dibuka'] > 0)
                        <form method="POST" action="{{ route('operator.layanan.buka') }}" class="mt-2">
                            @csrf
                            <button type="submit" class="btn btn-outline-success btn-sm">
                                <i class="bi bi-unlock me-1"></i>Buka Gelombang Berikutnya
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Kehadiran &amp; Izin Operator</span>
                    @if ($ringkasanLayanan['status_kehadiran'] === 'izin')
                        <span class="badge text-bg-warning">
                            Izin {{ $ringkasanLayanan['jumlah_hari_izin'] }} hari
                            @if ($ringkasanLayanan['izin_sampai'])
                                (s.d. {{ $ringkasanLayanan['izin_sampai']->format('d-m-Y') }})
                            @endif
                        </span>
                    @else
                        <span class="badge text-bg-success">Hadir di Jurusan</span>
                    @endif
                </div>

                <div class="card-body">
                    <form method="POST" action="{{ route('operator.layanan.kehadiran') }}" class="row g-2">
                        @csrf

                        <div class="col-md-5">
                            <label for="status_kehadiran" class="form-label small fw-semibold mb-1">Status</label>
                            <select name="status_kehadiran" id="status_kehadiran" class="form-select form-select-sm"
                                required>
                                <option value="hadir" @selected(old('status_kehadiran', $ringkasanLayanan['status_kehadiran']) === 'hadir')>Hadir</option>
                                <option value="izin" @selected(old('status_kehadiran', $ringkasanLayanan['status_kehadiran']) === 'izin')>Izin / Tidak Hadir</option>
                            </select>
                        </div>

                        <div class="col-md-7">
                            <label for="izin_sampai" class="form-label small fw-semibold mb-1">Izin Sampai Tanggal</label>
                            <input type="date" id="izin_sampai" name="izin_sampai"
                                min="{{ $ringkasanLayanan['tanggal']->toDateString() }}"
                                value="{{ old('izin_sampai', $ringkasanLayanan['izin_sampai']?->format('Y-m-d') ?? $ringkasanLayanan['tanggal']->toDateString()) }}"
                                class="form-control form-control-sm">
                        </div>

                        <div class="col-12">
                            <label for="catatan_izin" class="form-label small fw-semibold mb-1">
                                Catatan Izin <span class="text-muted fw-normal">(opsional)</span>
                            </label>
                            <input type="text" id="catatan_izin" name="catatan_izin" maxlength="500"
                                value="{{ old('catatan_izin', $ringkasanLayanan['catatan_izin'] ?? '') }}"
                                class="form-control form-control-sm" placeholder="Contoh: Sakit / Tugas luar">
                        </div>

                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-outline-primary btn-sm">
                                Simpan Status Kehadiran
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">
            Riwayat Layanan Harian
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Status Kehadiran</th>
                        <th>Kuota</th>
                        <th>Izin Sampai</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayatLayanan as $row)
                        <tr>
                            <td class="text-nowrap">{{ $row->tanggal?->format('d-m-Y') }}</td>
                            <td>
                                @if ($row->status_kehadiran === 'izin')
                                    <span class="badge text-bg-warning">Izin</span>
                                @else
                                    <span class="badge text-bg-success">Hadir</span>
                                @endif
                            </td>
                            <td>{{ $row->kuota }}</td>
                            <td class="text-nowrap">{{ $row->izin_sampai?->format('d-m-Y') ?? '-' }}</td>
                            <td class="small text-muted">{{ $row->catatan_izin ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Belum ada riwayat pengaturan layanan harian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
