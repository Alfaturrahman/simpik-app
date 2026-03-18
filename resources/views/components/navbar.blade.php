<nav class="w-full px-4 py-2 d-flex align-items-center justify-content-between border"
     style="background-color:#CFC7FF;">

    {{-- KIRI --}}
    <div class="d-flex align-items-center gap-4">
        <button id="btnSidebar" type="button" class="btn btn-link p-0 text-dark" style="line-height:1">
            <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <strong class="ms-3">SIMPIK</strong>
    </div>

    {{-- KANAN --}}
<div class="d-flex align-items-center gap-3">

    @auth('usermanual')
    {{-- Notifikasi --}}
    <div class="dropdown">
        <button type="button" class="btn btn-link p-0 text-dark position-relative" data-toggle="dropdown" id="notifBtn">
            <i class="bi bi-bell" style="font-size:18px;"></i>
            <span class="badge badge-danger badge-pill position-absolute" 
                  id="notifCount" 
                  style="top:-5px;right:-10px;font-size:10px;display:none;">0</span>
        </button>
        <div class="dropdown-menu dropdown-menu-right" style="width:350px;max-height:400px;overflow-y:auto;" id="notifDropdown">
            <div class="dropdown-header d-flex justify-content-between align-items-center">
                <strong>Notifikasi</strong>
                <button type="button" class="btn btn-link btn-sm p-0" id="markAllRead" style="font-size:12px;">
                    Tandai sudah dibaca
                </button>
            </div>
            <div class="dropdown-divider"></div>
            <div id="notifList">
                <span class="dropdown-item-text text-center">Memuat...</span>
            </div>
        </div>
    </div>

    {{-- PROFILE DROPDOWN --}}
    <div class="dropdown">
        <button class="btn btn-link p-0 d-flex align-items-center gap-2 text-dark"
                type="button"
                data-toggle="dropdown"
                aria-haspopup="true"
                aria-expanded="false">

            <img src="{{ asset('profile.jpg') }}"
                 class="rounded-circle border"
                 width="32"
                 height="32"
                 alt="Profile">

            <span class="small font-weight-medium">
                {{ Auth::guard('usermanual')->user()->email }}
            </span>
            <i class="bi bi-chevron-down small"></i>
        </button>

        <div class="dropdown-menu dropdown-menu-right">

            @if($role === 'penjual')
                <a class="dropdown-item" href="{{ route('penjual.register_toko') }}">
                    <i class="bi bi-shop me-2"></i> Data Toko
                </a>
            @else
                <a class="dropdown-item" href="{{ route('penitip.data_diri') }}">
                    <i class="bi bi-person me-2"></i> Data Diri
                </a>
            @endif


            <div class="dropdown-divider"></div>

            <a class="dropdown-item" href="{{ route('change_password') }}">
                <i class="bi bi-key me-2"></i> Ubah Password
            </a>

            <form action="{{ route('logout') }}" method="POST" id="logoutForm">
                @csrf
                <button type="submit" class="dropdown-item text-danger" style="cursor:pointer;">
                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                </button>
            </form>
        </div>
    </div>
    @else
    {{-- Not logged in --}}
    <a href="{{ route('login') }}" class="btn btn-sm btn-primary">Login</a>
    @endauth

</div>

</nav>
