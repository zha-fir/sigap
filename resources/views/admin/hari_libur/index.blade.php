@extends('layouts.app')

@section('title', 'Hari Libur')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Hari Libur</h1>
        <a href="{{ route('admin.hari-libur.create') }}" class="btn btn-primary">Tambah Hari Libur</a>
    </div>

    <p class="text-muted">
        Tanggal pada daftar ini bukan hari layanan. Antrian pengajuan yang belum selesai
        akan bergeser melewati tanggal ini ke hari layanan berikutnya.
    </p>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hariLiburs as $hariLibur)
                        <tr>
                            <td>{{ $hariLiburs->firstItem() + $loop->index }}</td>
                            <td>{{ $hariLibur->tanggal->format('d/m/Y') }}</td>
                            <td>{{ $hariLibur->keterangan }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.hari-libur.edit', $hariLibur) }}"
                                   class="btn btn-sm btn-outline-primary">Ubah</a>

                                <form method="POST" action="{{ route('admin.hari-libur.destroy', $hariLibur) }}"
                                      class="d-inline"
                                      onsubmit="return confirm('Hapus hari libur ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Belum ada hari libur.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $hariLiburs->links() }}</div>
@endsection