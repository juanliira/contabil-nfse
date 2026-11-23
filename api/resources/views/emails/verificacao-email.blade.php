@component('mail::message')
# {{ $boasVindas ? 'Bem-vindo!' : 'Confirme seu e-mail' }}

Olá, {{ $nomeUsuario }}!

@if ($boasVindas)
Sua conta no **{{ config('app.name') }}** foi criada. Para começar, confirme seu e-mail.
@else
Clique no botão abaixo para confirmar seu e-mail.
@endif

@component('mail::button', ['url' => $link])
Confirmar meu e-mail
@endcomponent

Se você não criou esta conta, ignore este e-mail.

Atenciosamente,<br>
Equipe {{ config('app.name') }}
@endcomponent
