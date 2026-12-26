@php($googleClientId = config('services.google.client_id'))
@if ($googleClientId)
    <form id="google-auth-form" method="POST" action="{{ route('auth.google') }}" style="display:none">
        @csrf
        <input type="hidden" name="credential" id="google-credential-input">
    </form>

    <div id="g_id_onload"
         data-client_id="{{ $googleClientId }}"
         data-context="{{ $context ?? 'signin' }}"
         data-ux_mode="popup"
         data-callback="handleGoogleCredentialResponse"
         data-auto_prompt="false">
    </div>

    <div style="display:flex;justify-content:center">
        <div class="g_id_signin"
             data-type="standard"
             data-shape="rectangular"
             data-theme="outline"
             data-text="{{ $text ?? 'signin_with' }}"
             data-size="large"
             data-logo_alignment="left"
             data-locale="id">
        </div>
    </div>

    <script>
        function handleGoogleCredentialResponse(response) {
            if (!response || !response.credential) return;
            document.getElementById('google-credential-input').value = response.credential;
            document.getElementById('google-auth-form').submit();
        }
    </script>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
@else
    <button class="btn secondary" type="button" disabled title="Belum diaktifkan">
        {{ $fallback ?? 'Masuk dengan Google (belum aktif)' }}
    </button>
@endif
