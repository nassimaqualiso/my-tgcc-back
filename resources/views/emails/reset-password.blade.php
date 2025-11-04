@extends('email')
@section('content')

<div style="margin: 0; padding: 0;  font-family: Montserrat, 'helvetica neue', helvetica, sans-serif; color: #183c6d;">
    <div style=" max-width: 600px; margin: auto; padding: 16px;">
        <h1 style="color: #183c6d;">
            Bonjour {{$user->name}},
        </h1>
        <p style="font-size: 16px; line-height: 1.5;">
            vous recevez cet e-mail car nous avons reçu une demande de réinitialisation de mot de passe pour votre compte.
        </p>
        <a href="{{ $url }}" target="_blank" style="display: inline-block; text-decoration: none; color: #FFFFFF; font-size: 18px; padding: 10px 20px; background: #19b3e9; border-radius: 30px; margin-top: 16px;">
            Réinitialiser le mot de passe
        </a>
        <p style="font-size: 16px; line-height: 1.5;">
            Ce lien de réinitialisation de mot de passe expirera dans 60 minutes.
        </p>
        <p style="font-size: 16px; line-height: 1.5;">
            Si vous n'avez pas demandé de rénitialisation de mot de passe, veuillez ignorer cet e-mail.
        </p>
        <!-- make a divider & under it put the raw url -->
        <div style="border-top: 1px solid #183c6d; margin-top: 16px; padding-top: 16px;">
            <p style="font-size: 16px; line-height: 1.5;">
                Si vous avez des problèmes pour cliquer sur le bouton "Réinitialiser le mot de passe", copiez et collez l'URL ci-dessous dans votre navigateur Web:
            </p>
            <a href="{{ $url }}" target="_blank" style="color: #19b3e9; font-size: 16px; line-height: 1.5;">
                {{ $url }}
            </a>
        </div>
    </div>
</div>

@endsection
