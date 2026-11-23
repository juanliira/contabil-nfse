@component('mail::message')
# Redefinição de senha

Olá, {{ $nomeUsuario }}!

Recebemos uma solicitação para redefinir sua senha no **{{ config('app.name') }}**.

@component('mail::button', ['url' => $link])
Redefinir minha senha
@endcomponent

Este link é válido por **60 minutos**. Se você não pediu a redefinição, ignore este e-mail.

Atenciosamente,<br>
Equipe {{ config('app.name') }}
@endcomponent
