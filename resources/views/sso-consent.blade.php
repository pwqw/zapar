<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('app.consent_google_title') }} | {{ koel_branding('name') }}</title>
    <style>
        :root {
            color-scheme: light dark;
            --surface: #ffffff;
            --surface-muted: #f4f4f5;
            --text: #18181b;
            --text-muted: #52525b;
            --border: #d4d4d8;
            --accent: #2563eb;
            --danger: #b91c1c;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --surface: #181818;
                --surface-muted: #232323;
                --text: #f4f4f5;
                --text-muted: #a1a1aa;
                --border: #3f3f46;
                --accent: #60a5fa;
                --danger: #fca5a5;
            }
        }

        * {
            box-sizing: border-box;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: var(--surface-muted);
            color: var(--text);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.5;
        }

        main {
            width: 100%;
            max-width: 480px;
            padding: 32px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 1.5rem;
            line-height: 1.25;
        }

        .context {
            margin: 0 0 4px;
            color: var(--text-muted);
        }

        .identity {
            margin: 0 0 24px;
            font-size: 0.875rem;
            color: var(--text-muted);
            overflow-wrap: anywhere;
        }

        fieldset {
            margin: 0;
            padding: 0;
            border: 0;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        legend {
            margin-bottom: 8px;
            font-weight: 600;
        }

        .option {
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        input[type="checkbox"] {
            margin-top: 4px;
            width: 16px;
            height: 16px;
            flex: none;
            accent-color: var(--accent);
        }

        label {
            cursor: pointer;
        }

        a {
            color: var(--accent);
        }

        .error {
            margin: 0 0 16px;
            padding: 12px 16px;
            border: 1px solid var(--danger);
            border-radius: 8px;
            color: var(--danger);
        }

        .actions {
            margin-top: 24px;
            display: flex;
            flex-direction: column-reverse;
            gap: 8px;
        }

        button {
            width: 100%;
            min-height: 44px;
            padding: 10px 16px;
            border: 1px solid transparent;
            border-radius: 8px;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }

        button[type="submit"] {
            background: var(--accent);
            color: #ffffff;
        }

        .cancel {
            background: transparent;
            border-color: var(--border);
            color: var(--text);
        }

        button:focus-visible,
        a:focus-visible,
        input:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        @media (min-width: 480px) {
            .actions {
                flex-direction: row;
                justify-content: flex-end;
            }

            button {
                width: auto;
            }
        }
    </style>
</head>
<body>
<main>
    <h1>{{ __('app.consent_google_title') }}</h1>
    <p class="context">{{ __('app.consent_google_context') }}</p>
    <p class="identity">{{ $ssoUser->name }} &middot; {{ $ssoUser->email }}</p>

    @if ($errors->any())
        <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="post" action="{{ url('/auth/google/consent') }}">
        @csrf
        <fieldset>
            <legend>{{ __('app.consent_legend') }}</legend>

            <div class="option">
                <input id="consent-accepted" name="accepted" type="checkbox" value="1" @checked(old('accepted'))>
                <label for="consent-accepted">
                    {{ __('app.consent_accept_all') }}
                    @if ($configuration['links']['terms']['state'] === 'ok')
                        &mdash;
                        <a href="{{ $configuration['links']['terms']['url'] }}" target="_blank" rel="noopener noreferrer">
                            {{ __('app.consent_read_terms') }}
                            <span class="sr-only">({{ __('app.consent_opens_new_tab') }})</span>
                        </a>
                    @endif
                    @if ($configuration['links']['privacy']['state'] === 'ok')
                        &mdash;
                        <a href="{{ $configuration['links']['privacy']['url'] }}" target="_blank" rel="noopener noreferrer">
                            {{ __('app.consent_read_privacy') }}
                            <span class="sr-only">({{ __('app.consent_opens_new_tab') }})</span>
                        </a>
                    @endif
                </label>
            </div>
        </fieldset>

        <div class="actions">
            <button class="cancel" form="cancel-form" type="submit">{{ __('app.consent_cancel') }}</button>
            <button type="submit">{{ __('app.consent_accept') }}</button>
        </div>
    </form>

    <form id="cancel-form" method="post" action="{{ url('/auth/google/consent/cancel') }}">
        @csrf
    </form>
</main>
</body>
</html>
