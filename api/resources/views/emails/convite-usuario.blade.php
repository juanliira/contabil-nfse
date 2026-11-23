@component('mail::message')
# Você foi convidado

Olá, {{ $nomeUsuario }}!

{{ $nomeQuemConvidou }} convidou você para fazer parte de **{{ $nomeConta }}** no {{ config('app.name') }}.

@component('mail::button', ['url' => $link])
Aceitar convite e criar senha
@endcomponent

O convite vale por **{{ $validadeHoras }} horas**.

Atenciosamente,<br>
Equipe {{ config('app.name') }}
@endcomponent
