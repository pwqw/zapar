<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <title>{{ __('app.authentication_successful') }}</title>
    <meta charset="utf-8">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
        }
    </style>
</head>
<body>
<h3>{{ __('app.lastfm_perfect') }}</h3>

<p>{{ __('app.lastfm_connected') }}</p>
<p>{{ __('app.lastfm_window_close') }}</p>

<script>
    window.opener.onbeforeunload = function () {
    }

    window.opener.location.reload(false)

    window.setTimeout(function () {
        window.close()
    }, 3000)
</script>

</body>
</html>