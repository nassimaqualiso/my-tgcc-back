@extends('email')
@section('content')

<div style="margin: 0; padding: 0;  font-family: Montserrat, 'helvetica neue', helvetica, sans-serif; color: #183c6d;">
    <div style=" max-width: 600px; margin: auto; padding: 16px;">
        <h1 style="color: #183c6d;">
            Bonjour {{$user->name}},
        </h1>
        <p style="font-size: 16px; line-height: 1.5;">
            Votre code de vérification est : {{ $notifiable->two_factor_code }}
        </p>
        <p style="font-size: 16px; line-height: 1.5;">
            Votre code de vérification expirera dans 10 minutes
        </p>
        <a href="{{ $url }}" target="_blank" style="display: inline-block; text-decoration: none; color: #FFFFFF; font-size: 18px; padding: 10px 20px; background: #19b3e9; border-radius: 30px; margin-top: 16px;">
            Verifiez votre compte
        </a>
        <p style="font-size: 16px; line-height: 1.5;">
            Si vous n'avez pas demandé de code de vérification, veuillez ignorer cet e-mail.
        </p>
    </div>
</div>

@endsection
