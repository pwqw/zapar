<?php

return [
    // API
    'invalid_credentials' => 'Credenciales inválidas',
    'invalid_code' => 'Código inválido.',
    'invalid_or_expired_token' => 'Token inválido o caducado.',
    'invalid_passkey_credential' => 'Credencial de passkey inválida.',

    'song_upload_failed' => 'No se pudo procesar el archivo.',
    'unknown_error_uploading_song' => 'Se produjo un error desconocido al subir la canción.',
    'duplicate_song_exists' => '":name" ya existe en tu biblioteca.',

    'album_name_conflict' => 'Ya existe un álbum con el mismo nombre para este artista.',
    'artist_name_conflict' => 'Ya existe un artista con el mismo nombre.',
    'playlist_both_songs_and_rules' => 'Una lista de reproducción no puede tener canciones y reglas a la vez.',
    'smart_playlist_content_auto_generated' => 'El contenido de la lista inteligente se genera automáticamente.',

    'invitation_token_invalid' => 'El token de invitación no es válido.',
    'cannot_update_user_prospect' => 'No se puede actualizar un usuario prospecto.',
    'too_many_pending_invitations' => 'Ya tienes :max invitaciones pendientes. Espera a que las acepten o revoca algunas.',

    'demo_action_disabled' => 'Esta acción está desactivada en el modo demo.',

    'anonymous_sessions_not_allowed' => 'No se permiten sesiones anónimas.',
    'invalid_google_id_token' => 'Token de Google no válido',

    'presigned_uploads_not_supported' => 'Este almacenamiento no admite subidas prefirmadas.',
    'upload_already_completed' => 'Esta subida ya se ha completado.',
    'uploaded_file_too_large' => 'El archivo subido es demasiado grande.',

    'already_subscribed_to_podcast' => 'Ya estás suscrito a este podcast.',
    'podcast_feed_not_found_on_apple' => 'No se encontró el feed de este podcast en Apple Podcasts.',

    'cannot_remove_self_from_own_playlist' => 'No puedes eliminarte de tu propia lista de reproducción.',
    'not_a_playlist_collaborator' => 'Este usuario no es colaborador de esta lista de reproducción.',

    // Passkeys
    'passkeys_cannot_be_used_from_this_address' => 'No se pueden usar passkeys desde esta dirección.',
    'unable_to_verify_passkey' => 'No se pudo verificar esta passkey.',
    'passkey_check_timed_out' => 'La verificación de la passkey ha caducado. Inténtalo de nuevo.',
    'passkey_setup_timed_out' => 'La configuración de la passkey ha caducado. Inténtalo de nuevo.',
    'passkeys_cannot_be_added_from_this_address' => 'No se pueden añadir passkeys desde esta dirección.',
    'unable_to_register_passkey' => 'No se pudo registrar esta passkey.',
    'wrong_password' => 'Contraseña incorrecta.',
    'wrong_two_factor_code' => 'Código de dos factores incorrecto.',

    // Roles
    'role_admin_label' => 'Administrador',
    'role_moderator_label' => 'Moderador',
    'role_manager_label' => 'Gestor',
    'role_user_label' => 'Usuario',
    'role_guest_label' => 'Invitado',
    'role_admin_description' => 'Los administradores pueden gestionarlo todo.',
    'role_moderator_description' => 'Los moderadores pueden gestionar usuarios de su organización y publicar contenido.',
    'role_manager_description' => 'Los gestores pueden gestionar usuarios y realizar otras tareas de gestión.',
    'role_user_description' => 'Los usuarios pueden reproducir música y gestionar su propio contenido (privado por defecto).',
    'role_guest_description' => 'Los invitados pueden reproducir música pública.',

    // Validation rules
    'unsupported_audio_file' => 'Archivo de audio no compatible',
    'invalid_image_for_attribute' => 'Imagen inválida para :attribute',
    'invalid_smart_playlist_rules' => 'Reglas de lista de reproducción inteligente inválidas',
    'not_all_playables_accessible' => 'No todas las canciones o episodios existen en la base de datos o son accesibles por el usuario.',
    'not_all_playlists_accessible' => 'No todas las listas de reproducción son accesibles por el usuario',
    'not_all_playlists_belong' => 'No todas las listas de reproducción pertenecen al usuario',
    'invalid_or_uncustomizable_preference' => 'Clave de preferencia de usuario inválida o no personalizable.',
    'invalid_listenbrainz_token' => 'Token de ListenBrainz inválido.',
    'attribute_must_point_to_public_url' => 'El :attribute debe apuntar a una URL pública.',
    'attribute_could_not_be_reached' => 'No se pudo acceder a :attribute.',
    'attribute_not_valid_url' => 'El :attribute no es una URL válida.',
    'attribute_must_use_http_or_https' => 'El :attribute debe usar HTTP o HTTPS.',
    'attribute_doesnt_look_like_radio_station' => 'El :attribute no parece una URL válida de emisora de radio.',
    'safe_url_invalid_characters' => 'El :attribute contiene caracteres no válidos para una ruta interna.',
    'safe_url_invalid' => 'El :attribute debe ser una URL válida o una ruta interna que empiece por /.',
    'safe_url_not_valid' => 'El :attribute no es una URL válida.',
    'safe_url_unsafe_scheme' => 'El campo :attribute contiene un esquema de URL no seguro.',

    // Consent and legal
    'consent_required' => 'Revisá y aceptá los términos del servicio y la política de privacidad para seguir usando tu cuenta.',
    'consent_accept_all_required' => 'Aceptá los términos del servicio y la política de privacidad para crear tu cuenta.',
    'consent_links_missing' => 'El registro no está disponible hasta que se configuren los enlaces legales.',
    'consent_terms_link_invalid' => 'El enlace de términos no es válido.',
    'consent_privacy_link_invalid' => 'El enlace de la política de privacidad no es válido.',
    'consent_google_title' => 'Termina de crear tu cuenta',
    'consent_google_context' => 'Aceptá los términos del servicio y la política de privacidad para terminar de crear tu cuenta.',
    'consent_legend' => 'Consentimientos',
    'consent_accept_all' => 'Acepto los términos del servicio y la política de privacidad',
    'consent_read_terms' => 'Leer términos',
    'consent_read_privacy' => 'Leer política de privacidad',
    'consent_opens_new_tab' => 'se abre en una pestaña nueva',
    'consent_accept' => 'Aceptar y continuar',
    'consent_cancel' => 'Volver',
    'legal_url_scheme' => 'Este enlace usa un esquema no admitido. Usá http o https.',
    'legal_url_credentials' => 'Quitá el usuario y la contraseña del enlace.',
    'legal_url_protocol_relative' => 'Los enlaces que empiezan con // no están permitidos. Usá https:// o una sola / para una ruta de este sitio.',
    'legal_url_invalid' => 'Ingresá una dirección http o https válida, o una ruta de este sitio.',

    // Shell / errors / callbacks
    'remote_controller_title' => ':brand Control remoto',
    'sso_callback_title' => 'Callback de SSO | :brand',
    'authentication_successful' => '¡Autenticación correcta!',
    'lastfm_perfect' => '¡Perfecto!',
    'lastfm_connected' => 'Koel se ha conectado correctamente a tu cuenta de Last.fm y se está reiniciando para ofrecerte las nuevas funciones.',
    'lastfm_window_close' => 'Esta ventana se cerrará automáticamente en 3 segundos.',
    'personal_audio_streaming_service' => 'Servicio personal de streaming de audio que funciona.',
    'tagline' => 'Solución de streaming de música que funciona.',
    'not_found' => 'No encontrado',
    'service_unavailable' => 'Servicio no disponible',
    'will_be_right_back' => ':brand volverá enseguida.',
    'all_rights_reserved' => 'Todos los derechos reservados.',
];
