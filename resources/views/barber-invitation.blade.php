<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>Barber invitation</title>
    @vite('resources/css/app.css')
</head>
<body class="ma-auth" style="display: block">
    <main class="ma-auth-side" style="min-height: 100vh">
        <section class="ma-auth-content">
            @if ($accepted)
                <h1>Invitation accepted</h1>
                <p>You can now sign in to Barber Staff with your email and password.</p>
            @else
                <h1>Join {{ $shop->name }}</h1>
                <p>Barber invitation for {{ $email }}</p>

                <form method="POST" action="{{ request()->getPathInfo() }}" class="ma-login-form">
                    @csrf

                    @if ($existingUser)
                        <label class="ma-field">
                            Current password
                            <input type="password" name="password" autocomplete="current-password" required>
                        </label>
                    @else
                        <label class="ma-field">
                            Name
                            <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
                        </label>
                        <label class="ma-field">
                            Password
                            <input type="password" name="password" autocomplete="new-password" minlength="12" required>
                        </label>
                        <label class="ma-field">
                            Confirm password
                            <input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
                        </label>
                    @endif

                    @if ($errors->any())
                        <p class="ma-form-error" role="alert">{{ $errors->first() }}</p>
                    @endif

                    <button class="ma-primary-button" type="submit">Accept invitation</button>
                </form>
            @endif
        </section>
    </main>
</body>
</html>