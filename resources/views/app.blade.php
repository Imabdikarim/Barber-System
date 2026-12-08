<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barber Admin</title>

    @vite(['resources/css/app.css', 'resources/js/App.js'])
</head>
<body>
    @php
        $user = auth()->user();
        $canAccessAdmin = $user?->can('access-admin') === true;
    @endphp

    <div
        id="app"
        data-login-url="{{ route('login.store', [], false) }}"
        data-logout-url="{{ route('logout', [], false) }}"
        data-csrf-token="{{ csrf_token() }}"
        data-login-error="{{ $errors->first() }}"
        data-old-email="{{ old('email') }}"
        data-can-access-admin="{{ $canAccessAdmin ? '1' : '0' }}"
        data-admin-name="{{ $canAccessAdmin ? $user->name : '' }}"
        data-workspace-shops="{{ json_encode($workspaceShops ?? [], JSON_THROW_ON_ERROR) }}"
    ></div>
</body>
</html>