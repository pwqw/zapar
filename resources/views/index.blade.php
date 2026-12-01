@extends('base')

@section('title', koel_branding('name'))

@push('scripts')
    @php
        $cspNonceAttribute = isset($cspNonce) ? sprintf(' nonce="%s"', e($cspNonce)) : '';
    @endphp
    <script{!! $cspNonceAttribute !!}>
        @php
            $ssoLoginResponse = session()->pull(\App\Services\Auth\SsoSessionStore::LOGIN_RESPONSE);
            $ssoError = request()->query('sso_error');
            $ssoNotice = request()->query('sso_notice');

            $koelExtraGlobals = [
                'mailer_configured' => mailer_configured(),
                'sso_providers' => collect_sso_providers(),
                'sso_oidc_label' => config('services.oidc.button_label'),
                'sso_error' => is_string($ssoError) ? $ssoError : null,
                'sso_notice' => is_string($ssoNotice) ? $ssoNotice : null,
                'sso_redirect' => session()->pull(\App\Services\Auth\SsoSessionStore::REDIRECT),
                'accepted_audio_extensions' => collect_accepted_audio_extensions(),
            ];
        @endphp
        Object.assign(window.KOEL, @json($koelExtraGlobals));

        @if (session()->has('demo_account'))
            window.KOEL.demo_account = @json(session('demo_account'));
        @elseif (isset($token))
            window.KOEL.auth_token = @json($token);
        @elseif (is_array($ssoLoginResponse) && isset($ssoLoginResponse['token']))
            window.KOEL.auth_token = @json($ssoLoginResponse);
        @elseif (isset($twoFactorLoginToken))
            window.KOEL.two_factor_login_token = @json($twoFactorLoginToken);
        @elseif (is_array($ssoLoginResponse) && isset($ssoLoginResponse['login_token']))
            window.KOEL.two_factor_login_token = @json($ssoLoginResponse['login_token']);
        @endif
    </script>
    @vite(['resources/assets/js/app.ts'])
@endpush
