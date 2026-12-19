@extends('layouts.app', ['title' => 'Create an account', 'bare' => true, 'bodyClass' => 'auth-body'])

@section('content')
    @include('auth._shell', ['heading' => 'Create your account', 'lede' => 'A free account lets you post, comment and save posts in the community.', 'form' => 'auth._register-form', 'art' => 'images/auth-art-large.jpg'])
@endsection
