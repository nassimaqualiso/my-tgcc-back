<!DOCTYPE html>
@extends('email')
@section('content')

<div style="margin: 0; padding: 0;  font-family: Montserrat, 'helvetica neue', helvetica, sans-serif; color: #183c6d;">
    <div style=" max-width: 600px; margin: auto; padding: 16px;">
        <h1 style="color: #183c6d;">
            Bonjour {{$user->name}},
        </h1>
        <p style="font-size: 16px; line-height: 1.5;">
            Nous avons le plaisir de vous informer que votre compte a été créé avec succès.
        </p>
        <p style="font-size: 16px; line-height: 1.5;">
            Pour accéder à votre compte, connectez-vous à l'application avec les identifiants suivants :
        </p>
        <ul style="list-style: none; padding: 0; font-size: 16px; line-height: 1.5; ">
            <li>Identifiant : {{ $user->email }}</li>
            <li>Mot de passe : {{ $password }}</li>
        </ul>
        <a href="{{ $url }}" target="_blank" style="display: inline-block; text-decoration: none; color: #FFFFFF; font-size: 18px; padding: 10px 20px; background: #19b3e9; border-radius: 30px; margin-top: 16px;">
            Connexion
        </a>
    </div>
</div>

@endsection
