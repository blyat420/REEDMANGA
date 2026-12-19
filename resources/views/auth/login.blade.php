@extends('layouts.app', ['title' => 'Sign in', 'bare' => true, 'bodyClass' => 'auth-body'])

@section('content')
    @include('auth._shell', ['heading' => 'Welcome back', 'lede' => 'Sign in to post in the community and manage your profile.', 'form' => 'auth._login-form'])
@endsection
