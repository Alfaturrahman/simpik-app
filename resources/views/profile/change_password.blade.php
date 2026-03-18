@extends('layouts.app', ['userType' => Auth::guard('usermanual')->user()->user_type])

@section('title', 'Ubah Password')

@section('content')
<div class="container-fluid">

    <div class="row justify-content-center">
        <div class="col-md-6">

            <h2 class="mb-4">Ubah Password</h2>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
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

            <div class="card" style="border-radius:12px;">
                <div class="card-body p-4">

                    <form method="POST" action="{{ route('change_password') }}">
                        @csrf

                        <div class="form-group">
                            <label>Password Lama <span class="text-danger">*</span></label>
                            <input type="password" 
                                   name="current_password" 
                                   class="form-control @error('current_password') is-invalid @enderror" 
                                   required>
                            @error('current_password')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label>Password Baru <span class="text-danger">*</span></label>
                            <input type="password" 
                                   name="password" 
                                   class="form-control @error('password') is-invalid @enderror" 
                                   required
                                   minlength="8">
                            <small class="text-muted">Minimal 8 karakter</small>
                            @error('password')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label>Konfirmasi Password Baru <span class="text-danger">*</span></label>
                            <input type="password" 
                                   name="password_confirmation" 
                                   class="form-control" 
                                   required
                                   minlength="8">
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-between">
                            <button type="button" 
                                    class="btn btn-secondary"
                                    onclick="window.history.back()">
                                <i class="bi bi-arrow-left me-2"></i>Kembali
                            </button>

                            <button type="submit" 
                                    class="btn"
                                    style="background:#9B8CFF;color:white;">
                                <i class="bi bi-shield-check me-2"></i>Ubah Password
                            </button>
                        </div>

                    </form>

                </div>
            </div>

            <div class="alert alert-info mt-3">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Tips Keamanan:</strong>
                <ul class="mb-0 mt-2">
                    <li>Gunakan kombinasi huruf besar, huruf kecil, angka, dan simbol</li>
                    <li>Jangan gunakan password yang mudah ditebak</li>
                    <li>Ganti password secara berkala</li>
                </ul>
            </div>

        </div>
    </div>

</div>
@endsection
