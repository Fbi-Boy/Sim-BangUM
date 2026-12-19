{{-- Foto profil, atau inisial (isi slot) bila belum ada foto. Ukuran dan bentuk dari class pemanggil. --}}
@props(['user'])
<span {{ $attributes }} data-no-i18n>@if($user->photo_path)<img src="{{ $user->photoUrl() }}" alt="Foto {{ $user->name }}" style="width:100%; height:100%; object-fit:cover; border-radius:inherit; display:block;">@else{{ $slot }}@endif</span>
