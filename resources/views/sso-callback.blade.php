<!doctype html>
@php
    $cspNonceAttribute = isset($cspNonce) ? sprintf(' nonce="%s"', e($cspNonce)) : '';
@endphp
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SSO Callback | Koel</title>
    <script{!! $cspNonceAttribute !!}>
        window.opener.postMessage(@json($loginResponse), window.location.origin)
        window.close()
    </script>
</head>
</html>
