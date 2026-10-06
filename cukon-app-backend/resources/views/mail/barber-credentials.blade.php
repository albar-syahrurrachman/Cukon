<x-mail::message>
# Selamat Bergabung di CUKON!

Halo **{{ $barberName }}**,

Akun barber Anda telah dibuat oleh Admin CUKON. Berikut adalah kredensial untuk login pertama kali:

<x-mail::panel>
**Email:** {{ $email }}<br>
**Password Sementara:** {{ $tempPassword }}
</x-mail::panel>

<x-mail::button url="{{ url('/') }}">
Login ke CUKON
</x-mail::button>

**Penting:** Saat pertama kali login, Anda akan diminta untuk mengganti password demi keamanan akun Anda.

Jika Anda memiliki pertanyaan, silakan hubungi Admin CUKON.

Terima kasih,<br>
Tim CUKON
</x-mail::message>
