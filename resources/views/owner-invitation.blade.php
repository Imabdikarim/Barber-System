<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>Shop owner invitation</title>
    @vite('resources/css/app.css')
</head>
<body class="ma-auth" style="display: block">
    <main class="ma-auth-side" style="min-height: 100vh">
        <section class="ma-auth-content">
            @if ($accepted)
                <h1>Invitation accepted</h1>
                <p>Your account is now linked to the shop as its owner.</p>
            @else
                <h1>Join {{ $shop->name }}</h1>
                <p>Owner invitation for {{ $invite->email }}</p>

                <form method="POST" action="{{ request()->url() }}" class="ma-login-form">
                    @csrf

                    @unless ($existingUser)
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
                    @endunless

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