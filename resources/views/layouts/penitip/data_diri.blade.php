@extends('layouts.app', ['userType' => 'penitip'])

@section('title', 'Data Diri Penitip')

@section('content')
<div class="container-fluid">

    <h2 class="mb-4">Data Diri Penitip</h2>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <form method="POST" action="{{ route('penitip.data_diri') }}" enctype="multipart/form-data">
        @csrf

        {{-- =========================
            FOTO PROFIL (OPSIONAL)
        ========================== --}}
        <div class="card mb-4" style="border-radius:12px;">
            <div class="card-body">
                <h5 class="mb-3">Foto Profil</h5>

                @if($penitip && $penitip->foto_profile && $penitip->foto_profile !== 'default.png')
                    <div class="mb-2">
                        <img src="{{ asset('storage/profiles/' . $penitip->foto_profile) }}" 
                             alt="Profile" 
                             class="img-thumbnail" 
                             style="max-width: 150px;">
                    </div>
                @endif

                <input type="file" class="form-control" name="foto_profile">
                <small class="text-muted">
                    Format JPG / PNG, maksimal 2MB
                </small>
            </div>
        </div>

        {{-- =========================
            INFORMASI PRIBADI
        ========================== --}}
        <div class="card mb-4" style="border-radius:12px;">
            <div class="card-body">
                <h5 class="mb-3">Informasi Pribadi</h5>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" 
                                   name="name" 
                                   class="form-control" 
                                   value="{{ old('name', $penitip->name ?? '') }}" 
                                   required>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Email <span class="text-danger">*</span></label>
                            <input type="email" 
                                   class="form-control" 
                                   value="{{ $user->email }}" 
                                   disabled>
                            <small class="text-muted">Email tidak dapat diubah</small>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>No. HP <span class="text-danger">*</span></label>
                            <input type="text" 
                                   name="no_hp" 
                                   class="form-control" 
                                   value="{{ old('no_hp', $penitip->no_hp ?? '') }}" 
                                   required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Alamat <span class="text-danger">*</span></label>
                    <textarea name="alamat" 
                              class="form-control" 
                              rows="3" 
                              required>{{ old('alamat', $penitip->alamat ?? '') }}</textarea>
                </div>
            </div>
        </div>

        {{-- =========================
            ACTION
        ========================== --}}
        <div class="text-right">
            <button type="submit"
                    class="btn px-5"
                    style="background:#9B8CFF;color:white;">
                <i class="bi bi-save me-2"></i> Simpan Data Diri
            </button>
        </div>

    </form>

</div>
@endsection