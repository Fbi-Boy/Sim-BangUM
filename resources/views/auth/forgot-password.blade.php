<x-guest-layout>
    <h1>Lupa password</h1>
    <p>Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat password baru.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        <button type="submit">Kirim tautan</button>
    </form>
    <a href="{{ route('login') }}" class="guest-link">Kembali ke halaman masuk</a>
</x-guest-layout>
