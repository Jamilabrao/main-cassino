<x-layouts.mail :configs="$configs">
    <x-slot name="title">Redefinir senha</x-slot>
    <x-slot name="content">
        <p>Olá {{ $user->username ?? $user->email }}.</p>
        <p>Recebemos uma mensagem informando que você esqueceu sua senha. Você pode utilizar o link baixo para recuperar o acesso à sua conta ou redefinir a senha agora.</p>
        <p><a href="{{ $url }}">Redefinir senha</a></p>
        <p>Se você não solicitou um link de login ou uma redefinição de senha, ignore esta mensagem.</p>
    </x-slot>
</x-layouts.mail>
