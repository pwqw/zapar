<?php

return [
    // API
    'invalid_credentials' => 'Invalid credentials',
    'invalid_code' => 'Invalid code.',
    'invalid_or_expired_token' => 'Invalid or expired token.',
    'invalid_passkey_credential' => 'Invalid passkey credential.',

    'song_upload_failed' => 'The file could not be processed.',
    'unknown_error_uploading_song' => 'An unknown error occurred while uploading the song.',
    'duplicate_song_exists' => '":name" already exists in your library.',

    'album_name_conflict' => 'An album with the same name already exists for this artist.',
    'artist_name_conflict' => 'An artist with the same name already exists.',
    'playlist_both_songs_and_rules' => 'A playlist cannot have both songs and rules.',
    'smart_playlist_content_auto_generated' => 'Smart playlist content is automatically generated.',

    'invitation_token_invalid' => 'The invitation token is invalid.',
    'cannot_update_user_prospect' => 'Cannot update a user prospect.',
    'too_many_pending_invitations' => 'You already have :max pending invitations. Wait for them to be accepted or revoke some.',

    'demo_action_disabled' => 'This action is disabled in demo mode.',

    'anonymous_sessions_not_allowed' => 'Anonymous sessions are not allowed.',
    'invalid_google_id_token' => 'Invalid Google ID token',

    'presigned_uploads_not_supported' => 'This storage does not support presigned uploads.',
    'upload_already_completed' => 'This upload has already been completed.',
    'uploaded_file_too_large' => 'The uploaded file is too large.',

    'already_subscribed_to_podcast' => 'You have already subscribed to this podcast.',
    'podcast_feed_not_found_on_apple' => "Couldn't find this podcast's feed on Apple Podcasts.",

    'cannot_remove_self_from_own_playlist' => 'You cannot remove yourself from your own playlist.',
    'not_a_playlist_collaborator' => 'This user is not a collaborator of this playlist.',

    // Passkeys
    'passkeys_cannot_be_used_from_this_address' => "Passkeys can't be used from this address.",
    'unable_to_verify_passkey' => 'Unable to verify this passkey.',
    'passkey_check_timed_out' => 'Passkey check timed out. Please try again.',
    'passkey_setup_timed_out' => 'Passkey setup timed out. Please try again.',
    'passkeys_cannot_be_added_from_this_address' => "Passkeys can't be added from this address.",
    'unable_to_register_passkey' => 'Unable to register this passkey.',
    'wrong_password' => 'Wrong password.',
    'wrong_two_factor_code' => 'Wrong two-factor code.',

    // Roles
    'role_admin_label' => 'Admin',
    'role_moderator_label' => 'Moderator',
    'role_manager_label' => 'Manager',
    'role_user_label' => 'User',
    'role_guest_label' => 'Guest',
    'role_admin_description' => 'Admins can manage everything.',
    'role_moderator_description' => 'Moderators can manage users in their organization and publish content.',
    'role_manager_description' => 'Managers can manage users and perform other management tasks.',
    'role_user_description' => 'Users can play music, upload and manage their own content (private by default).',
    'role_guest_description' => 'Guests can play public music.',

    // Validation rules
    'unsupported_audio_file' => 'Unsupported audio file',
    'invalid_image_for_attribute' => 'Invalid image for :attribute',
    'invalid_smart_playlist_rules' => 'Invalid smart playlist rules',
    'not_all_playables_accessible' => 'Not all songs or episodes exist in the database or are accessible by the user.',
    'not_all_playlists_accessible' => 'Not all playlists are accessible by the user',
    'not_all_playlists_belong' => 'Not all playlists belong to the user',
    'invalid_or_uncustomizable_preference' => 'Invalid or uncustomizable user preference key.',
    'invalid_listenbrainz_token' => 'Invalid ListenBrainz token.',
    'attribute_must_point_to_public_url' => 'The :attribute must point to a public URL.',
    'attribute_could_not_be_reached' => "The :attribute couldn't be reached.",
    'attribute_not_valid_url' => 'The :attribute is not a valid URL.',
    'attribute_must_use_http_or_https' => 'The :attribute must use HTTP or HTTPS.',
    'attribute_doesnt_look_like_radio_station' => "The :attribute doesn't look like a valid radio station URL.",
    'safe_url_invalid_characters' => 'The :attribute contains invalid characters for an internal route.',
    'safe_url_invalid' => 'The :attribute must be a valid URL or an internal route starting with /.',
    'safe_url_not_valid' => 'The :attribute is not a valid URL.',
    'safe_url_unsafe_scheme' => 'The :attribute field contains an unsafe URL scheme.',

    // Consent and legal
    'consent_required' => 'Review and accept the terms of service and the privacy policy to keep using your account.',
    'consent_accept_all_required' => 'Accept the terms of service and the privacy policy to create your account.',
    'consent_links_missing' => 'Registration is unavailable until the legal links are configured.',
    'consent_terms_link_invalid' => 'The terms link is not valid.',
    'consent_privacy_link_invalid' => 'The privacy policy link is not valid.',
    'consent_google_title' => 'Finish creating your account',
    'consent_google_context' => 'Accept the terms of service and the privacy policy to finish creating your account.',
    'consent_legend' => 'Consents',
    'consent_accept_all' => 'I accept the terms of service and the privacy policy',
    'consent_read_terms' => 'Read terms',
    'consent_read_privacy' => 'Read privacy policy',
    'consent_opens_new_tab' => 'opens in a new tab',
    'consent_accept' => 'Accept and continue',
    'consent_cancel' => 'Back',
    'legal_url_scheme' => 'This link uses an unsupported scheme. Use http or https.',
    'legal_url_credentials' => 'Remove the username and password from the link.',
    'legal_url_protocol_relative' => 'Links that start with // are not allowed. Use https:// or a single / for a path on this site.',
    'legal_url_invalid' => 'Enter a valid http or https address, or a path on this site.',

    // Shell / errors / callbacks
    'remote_controller_title' => ':brand Remote Controller',
    'sso_callback_title' => 'SSO Callback | :brand',
    'authentication_successful' => 'Authentication successful!',
    'lastfm_perfect' => 'Perfecto!',
    'lastfm_connected' => 'Koel has successfully connected to your Last.fm account and is now restarting for the exciting features.',
    'lastfm_window_close' => 'This window will automatically close in 3 seconds.',
    'personal_audio_streaming_service' => 'Personal audio streaming service that works.',
    'tagline' => 'Music streaming solution that works.',
    'not_found' => 'Not Found',
    'service_unavailable' => 'Service Unavailable',
    'will_be_right_back' => ':brand will be right back.',
    'all_rights_reserved' => 'All rights reserved.',
];
