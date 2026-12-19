<x-guest-layout>
    <h1>Akun menunggu aktivasi</h1>
    <p>Akun <strong>{{ auth()->user()->email }}</strong> belum punya role aktif. Hubungi Super Admin untuk mengaktifkannya, lalu muat ulang halaman ini.</p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Keluar</button>
    </form>
</x-guest-layout>
