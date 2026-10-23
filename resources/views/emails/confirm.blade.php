<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Notification</title>
</head>
<body>
    <h2>{{ __('messages.bj') }} {{ $nom }},</h2>

    <p>{{ __('messages.texe') }} <strong>{{ number_format($montant, 0, ',', ' ') }} USD {{ __('messages.texe0') }} {{ $mode }} </strong>.</p>

	<p>{{ __('messages.texe1') }}  <strong> N°{{ $ref }}  </strong>{{ __('messages.texe2') }}</p>

    <p>{{ __('messages.texe3') }}</p>

    <p>{{ __('messages.texe4') }}</p>

    <p>{{ __('messages.texe5') }} <strong>{{ config('app.name') }} </strong></p>

</body>
</html>
