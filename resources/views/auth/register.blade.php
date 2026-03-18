@extends('layouts.auth')

@section('title', 'Register')

@section('content')
<div class="container-fluid min-vh-100">
    <div class="row min-vh-100 no-gutters">

        {{-- KIRI : LOGO --}}
        <div class="col-md-6 d-flex align-items-center justify-content-center bg-white">
            <div class="rounded-circle border d-flex align-items-center justify-content-center"
                 style="width:220px;height:220px;">
                <h3 class="m-0">LOGO</h3>
            </div>
        </div>

        {{-- KANAN : FORM REGISTER --}}
        <div class="col-md-6 d-flex align-items-center justify-content-center"
             style="background:#B9B4FF;overflow-y:auto;">

            <div class="bg-white p-4 my-4"
                 style="width:400px; border-radius:12px;">

                <h4 class="text-center mb-4"><strong>Register</strong></h4>

                @if($errors->any())
                    <div class="alert alert-danger alert-sm">
                        <ul class="mb-0 pl-3">
                            @foreach($errors->all() as $error)
                                <li><small>{{ $error }}</small></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}" id="registerForm">
                    @csrf

                    <div class="form-group">
                        <label><small>Daftar Sebagai</small></label>
                        <select name="user_type" id="userType" class="form-control form-control-sm" required>
                            <option value="">Pilih Role</option>
                            <option value="penjual" {{ old('user_type') == 'penjual' ? 'selected' : '' }}>Penjual</option>
                            <option value="penitip" {{ old('user_type') == 'penitip' ? 'selected' : '' }}>Penitip</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><small>Email</small></label>
                        <input type="email"
                               name="email"
                               class="form-control form-control-sm"
                               value="{{ old('email') }}"
                               required>
                    </div>

                    <div class="form-group">
                        <label><small>Password</small></label>
                        <input type="password"
                               name="password"
                               class="form-control form-control-sm"
                               required>
                    </div>

                    <div class="form-group">
                        <label><small>Konfirmasi Password</small></label>
                        <input type="password"
                               name="password_confirmation"
                               class="form-control form-control-sm"
                               required>
                    </div>

                    {{-- PENITIP FIELDS --}}
                    <div id="penitipFields" style="display:none;">
                        <hr class="my-3">
                        <h6 class="mb-3"><small><strong>Data Penitip</strong></small></h6>

                        <div class="form-group">
                            <label><small>Nama Lengkap</small></label>
                            <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}">
                        </div>

                        <div class="form-group">
                            <label><small>Alamat</small></label>
                            <textarea name="alamat" class="form-control form-control-sm" rows="2">{{ old('alamat') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label><small>No HP</small></label>
                            <input type="text" name="no_hp" class="form-control form-control-sm" value="{{ old('no_hp') }}">
                        </div>
                    </div>

                    {{-- PENJUAL FIELDS --}}
                    <div id="penjualFields" style="display:none;">
                        <hr class="my-3">
                        <h6 class="mb-3"><small><strong>Data Toko</strong></small></h6>

                        <div class="form-group">
                            <label><small>Nama Toko</small></label>
                            <input type="text" name="nama_toko" class="form-control form-control-sm" value="{{ old('nama_toko') }}">
                        </div>

                        <div class="form-group">
                            <label><small>Nama Pemilik</small></label>
                            <input type="text" name="nama_pemilik" class="form-control form-control-sm" value="{{ old('nama_pemilik') }}">
                        </div>

                        <div class="form-group">
                            <label><small>Alamat Toko</small></label>
                            <textarea name="alamat_toko" class="form-control form-control-sm" rows="2">{{ old('alamat_toko') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label><small>No HP</small></label>
                            <input type="text" name="no_hp" class="form-control form-control-sm" value="{{ old('no_hp') }}">
                        </div>

                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label><small>Jam Buka</small></label>
                                    <input type="time" name="jam_buka" class="form-control form-control-sm" value="{{ old('jam_buka') }}">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label><small>Jam Tutup</small></label>
                                    <input type="time" name="jam_tutup" class="form-control form-control-sm" value="{{ old('jam_tutup') }}">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label><small>Deskripsi (Optional)</small></label>
                            <textarea name="deskripsi_toko" class="form-control form-control-sm" rows="2">{{ old('deskripsi_toko') }}</textarea>
                        </div>
                    </div>

                    <div class="text-right mt-3">
                        <button type="submit"
                                class="btn btn-sm"
                                style="background:#9B8CFF;color:white;padding:8px 24px;">
                            Register
                        </button>
                    </div>

                    <div class="text-center mt-3">
                        <small>Sudah punya akun? <a href="{{ route('login') }}">Login di sini</a></small>
                    </div>

                </form>

            </div>

        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    const userTypeSelect = $('#userType');
    const penitipFields = $('#penitipFields');
    const penjualFields = $('#penjualFields');

    // Function to toggle fields
    function toggleFields() {
        const selectedType = userTypeSelect.val();
        
        if (selectedType === 'penitip') {
            penitipFields.show();
            penjualFields.hide();
            
            // Set required on penitip fields
            penitipFields.find('input, textarea').prop('required', true);
            penjualFields.find('input, textarea').prop('required', false);
        } else if (selectedType === 'penjual') {
            penitipFields.hide();
            penjualFields.show();
            
            // Set required on penjual fields
            penjualFields.find('input, textarea').not('[name="deskripsi_toko"]').prop('required', true);
            penitipFields.find('input, textarea').prop('required', false);
        } else {
            penitipFields.hide();
            penjualFields.hide();
            
            // Remove required from all conditional fields
            penitipFields.find('input, textarea').prop('required', false);
            penjualFields.find('input, textarea').prop('required', false);
        }
    }

    // Initialize on page load
    toggleFields();

    // Toggle on change
    userTypeSelect.on('change', toggleFields);
});
</script>
@endpush

