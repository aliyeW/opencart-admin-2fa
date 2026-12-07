<?php
// Admin 2FA (TOTP) - Azərbaycanca
// Copyright 2026 aliyeW (https://github.com/aliyeW), GPL-3.0-or-later
// Heading
$_['heading_title']        = 'Admin 2FA (TOTP)';

// Text
$_['text_extension']       = 'Genişləndirmələr';
$_['text_success']         = 'Uğurlu: Admin 2FA ayarları yadda saxlanıldı.';
$_['text_edit']            = 'Admin 2FA-nı redaktə et';
$_['text_intro']           = 'Admin paneli autentifikator tətbiqinin birdəfəlik kodları ilə qoruyun. Hər administrator onu öz hesabı üçün "İki faktorlu (2FA)" menyusundan aktiv edir.';
$_['text_my_2fa']          = 'Hesabım üçün 2FA quraşdır';
$_['text_policy_optional'] = 'Könüllü: hər administrator özü qərar verir';
$_['text_policy_required'] = 'Bütün administratorlar üçün məcburi';
$_['text_window_0']        = 'Yalnız cari 30 saniyəlik kod';
$_['text_window_1']        = '±30 saniyə (tövsiyə olunur)';
$_['text_window_2']        = '±60 saniyə (saatı dəqiq olmayan telefonlar üçün)';
$_['text_users']           = 'Administratorlar';
$_['text_log']             = 'Son 2FA fəaliyyəti';
$_['text_on']              = 'Aktiv';
$_['text_off']             = 'Deaktiv';
$_['text_locked']          = 'Bloklanıb';
$_['text_you']             = 'siz';
$_['text_reset_confirm']   = 'Bu administratorun 2FA-sı silinsin? O, yalnız parolla daxil olacaq, siyasət tələb edirsə 2FA-nı yenidən quraşdıracaq.';
$_['text_reset_done']      = 'Uğurlu: administratorun 2FA-sı silindi.';
$_['text_key_missing']     = 'Şifrələmə açarı faylı %s yoxdur. Uzantı yazıla bilən storage qovluğu ilə yenidən quraşdırılmayınca 2FA aktiv edilə bilməz.';

// Entry
$_['entry_status']         = 'Status';
$_['entry_policy']         = 'Siyasət';
$_['entry_issuer']         = 'Tətbiqdə görünən ad';
$_['entry_window']         = 'Saat fərqinə dözümlülük';
$_['entry_attempts']       = 'Bloklamadan əvvəl cəhd sayı';
$_['entry_lockout']        = 'Bloklama müddəti (dəqiqə)';

// Help
$_['help_policy']          = 'Məcburi: 2FA-sı olmayan administratorlar daxil olan kimi, admin paneldən istifadə etməzdən əvvəl onu quraşdırmalıdır.';
$_['help_issuer']          = 'Autentifikator tətbiqində hesab adının üstündə görünür. Standart olaraq mağazanın adıdır.';
$_['help_window']          = 'Telefonun saatı nə qədər fərqli ola bilər.';

// Column
$_['column_user']          = 'Administrator';
$_['column_status']        = '2FA';
$_['column_since']         = 'Aktiv edilib';
$_['column_codes']         = 'Qalan bərpa kodları';
$_['column_action']        = 'Əməliyyat';
$_['column_date']          = 'Tarix';
$_['column_event']         = 'Hadisə';
$_['column_ip']            = 'IP';

// Button
$_['button_reset']         = '2FA-nı sıfırla';

// Log events
$_['event_login_ok']          = 'Kodla daxil oldu';
$_['event_login_recovery']    = 'Bərpa kodu ilə daxil oldu';
$_['event_login_fail']        = 'Yanlış kod';
$_['event_locked']            = 'Uğursuz cəhdlərdən sonra bloklandı';
$_['event_enabled']           = '2FA aktiv edildi';
$_['event_disabled']          = '2FA deaktiv edildi';
$_['event_codes_regenerated'] = 'Yeni bərpa kodları';
$_['event_reset_by_admin']    = '2FA administrator tərəfindən sıfırlandı';
$_['event_moved']             = '2FA yeni cihaza köçürüldü';

// Menu
$_['menu_2fa']             = 'İki faktorlu (2FA)';
$_['menu_account']         = 'Mənim 2FA-m';
$_['menu_settings']        = 'Ayarlar';

// Error
$_['error_permission']     = 'Xəbərdarlıq: Admin 2FA-nı dəyişmək üçün icazəniz yoxdur!';
$_['error_form']           = 'Xəbərdarlıq: Formu diqqətlə yoxlayın!';
$_['error_issuer']         = 'Ad 64 simvoldan uzun olmamalıdır.';
$_['error_key_missing']    = 'Xəbərdarlıq: şifrələmə açarı faylı yoxdur, ona görə 2FA aktiv edilə bilməz. Uzantını yenidən quraşdırın; storage qovluğu yazıla bilən olmalıdır.';
$_['error_tables']         = 'Xəbərdarlıq: Admin 2FA cədvəlləri yoxdur. Uzantını yenidən quraşdırın.';

// Sign-in, setup and recovery pages
$_['heading_challenge']    = 'İki faktorlu autentifikasiya';
$_['text_challenge']       = 'Autentifikator tətbiqindəki 6 rəqəmli kodu daxil edin.';
$_['entry_code']           = 'Təsdiq kodu';
$_['button_verify']        = 'Təsdiqlə';
$_['text_use_recovery']    = 'Telefonunuzu itirmisiniz? Bərpa kodundan istifadə edin';
$_['entry_recovery']       = 'Bərpa kodu';
$_['button_use_recovery']  = 'Bərpa kodu ilə daxil ol';
$_['text_signed_in_as']    = '%s kimi daxil olmusunuz';
$_['text_logout']          = 'Çıxış';
$_['error_code']           = 'Kod yanlışdır. Telefonunuzdakı vaxtın düzgün olduğunu yoxlayıb yenidən cəhd edin.';
$_['error_locked']         = 'Həddindən çox uğursuz cəhd. %s dəqiqə sonra yenidən cəhd edin.';
$_['error_session']        = 'Formun vaxtı bitib. Yenidən cəhd edin.';
$_['error_key']            = 'İki faktorlu autentifikasiya bu serverdə işləyə bilmir: açar faylı və ya verilənlər bazası cədvəlləri yoxdur və ya zədələnib. Uzantının sənədlərindəki bərpa təlimatına baxın.';
$_['heading_setup']        = 'İki faktorlu autentifikasiyanı quraşdırın';
$_['text_setup_required']  = 'Bu mağaza bütün administratorlardan iki faktorlu autentifikasiya tələb edir.';
$_['text_step_app']        = 'Autentifikator tətbiqi quraşdırın, məsələn Google Authenticator, Microsoft Authenticator, Authy, 1Password, Bitwarden və ya Aegis.';
$_['text_step_scan']       = 'QR kodu tətbiqlə skan edin və ya quraşdırma açarını əl ilə daxil edin.';
$_['text_step_confirm']    = 'Tətbiqin göstərdiyi 6 rəqəmli kodu daxil edin.';
$_['text_setup_key']       = 'Quraşdırma açarı';
$_['text_open_app']        = 'Autentifikator tətbiqində aç';
$_['button_enable']        = '2FA-nı aktiv et';
$_['heading_codes']        = 'Bərpa kodlarını saxlayın';
$_['text_codes']           = 'Hər kod bir dəfə işləyir. Onları təhlükəsiz yerdə saxlayın: telefonunuzu itirsəniz, daxil olmağın yeganə yolu bunlardır. Kodlar bir daha göstərilməyəcək.';
$_['button_copy']          = 'Kopyala';
$_['button_download']      = 'Yüklə';
$_['button_print']         = 'Çap et';
$_['text_copied']          = 'Kopyalandı';
$_['button_continue']      = 'Saxladım, davam et';
$_['heading_manage']       = 'İki faktorlu autentifikasiya';
$_['text_status_on']       = 'Hesabınız üçün 2FA aktivdir (%s UTC-dən).';
$_['text_codes_left']      = 'Qalan bərpa kodları: %s';
$_['text_required_policy'] = 'Mağaza siyasəti 2FA-nı tələb edir, ona görə onu söndürmək olmaz.';
$_['text_confirm_action']  = 'Tətbiqdəki cari kodla təsdiqləyin';
$_['button_regenerate']    = 'Yeni bərpa kodları al';
$_['button_disable']       = '2FA-nı söndür';
$_['text_move']            = 'Telefonu dəyişmisiniz? 2FA-nı başqa cihaza köçürün';
$_['entry_move_code']      = 'Hazırkı tətbiqdən kod və ya bərpa kodu';
$_['button_move']          = 'Davam et';
$_['text_move_note']       = 'Yeni QR kodu yeni telefondakı tətbiqlə skan edin. Yeni tətbiqdən kodu təsdiqləyənə qədər hazırkı tətbiq və bərpa kodları işləməyə davam edir.';
$_['text_disabled_ok']     = 'Hesabınız üçün iki faktorlu autentifikasiya söndürüldü.';
$_['text_status_off']      = 'Hesabınız üçün iki faktorlu autentifikasiya quraşdırılmayıb.';
$_['button_setup']         = '2FA-nı quraşdır';
$_['text_back']            = 'İdarə panelinə qayıt';
$_['error_required']       = 'İki faktorlu autentifikasiya tələb olunur';
$_['codes_file_title']     = 'Bərpa kodları';
