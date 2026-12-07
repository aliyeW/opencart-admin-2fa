<?php
// Admin 2FA (TOTP) - Türkçe
// Copyright 2026 aliyeW (https://github.com/aliyeW), GPL-3.0-or-later
// Heading
$_['heading_title']        = 'Admin 2FA (TOTP)';

// Text
$_['text_extension']       = 'Eklentiler';
$_['text_success']         = 'Başarılı: Admin 2FA ayarları kaydedildi.';
$_['text_edit']            = 'Admin 2FA Düzenle';
$_['text_intro']           = 'Yönetim panelini kimlik doğrulama uygulamasından gelen tek kullanımlık kodlarla koruyun. Her yönetici kendi hesabı için "İki adımlı (2FA)" menüsünden etkinleştirir.';
$_['text_my_2fa']          = 'Hesabım için 2FA kur';
$_['text_policy_optional'] = 'İsteğe bağlı: her yönetici kendisi karar verir';
$_['text_policy_required'] = 'Tüm yöneticiler için zorunlu';
$_['text_window_0']        = 'Yalnızca geçerli 30 saniyelik kod';
$_['text_window_1']        = '±30 saniye (önerilen)';
$_['text_window_2']        = '±60 saniye (saati tam doğru olmayan telefonlar için)';
$_['text_users']           = 'Yöneticiler';
$_['text_log']             = 'Son 2FA etkinlikleri';
$_['text_on']              = 'Açık';
$_['text_off']             = 'Kapalı';
$_['text_locked']          = 'Kilitli';
$_['text_you']             = 'siz';
$_['text_reset_confirm']   = 'Bu yöneticinin 2FA özelliği kaldırılsın mı? Yalnızca şifreyle giriş yapacak veya politika gerektiriyorsa 2FA kurulumunu yeniden yapacak.';
$_['text_reset_done']      = 'Başarılı: yöneticinin 2FA özelliği kaldırıldı.';
$_['text_key_missing']     = 'Şifreleme anahtarı dosyası %s bulunamadı. Eklenti yazılabilir bir storage klasörüyle yeniden kurulana kadar 2FA etkinleştirilemez.';

// Entry
$_['entry_status']         = 'Durum';
$_['entry_policy']         = 'Politika';
$_['entry_issuer']         = 'Uygulamadaki ad';
$_['entry_window']         = 'Saat toleransı';
$_['entry_attempts']       = 'Kilitlenmeden önceki deneme';
$_['entry_lockout']        = 'Kilit süresi (dakika)';

// Help
$_['help_policy']          = 'Zorunlu: 2FA kullanmayan yöneticiler giriş yaptıktan hemen sonra, paneli kullanmadan önce kurulum yapmalıdır.';
$_['help_issuer']          = 'Kimlik doğrulama uygulamasında hesap adının üzerinde görünür. Varsayılan olarak mağaza adıdır.';
$_['help_window']          = 'Telefon saatinin ne kadar farklı olabileceği.';

// Column
$_['column_user']          = 'Yönetici';
$_['column_status']        = '2FA';
$_['column_since']         = 'Etkinleştirildi';
$_['column_codes']         = 'Kalan kurtarma kodları';
$_['column_action']        = 'İşlem';
$_['column_date']          = 'Tarih';
$_['column_event']         = 'Olay';
$_['column_ip']            = 'IP';

// Button
$_['button_reset']         = '2FA Sıfırla';

// Log events
$_['event_login_ok']          = 'Kodla giriş yapıldı';
$_['event_login_recovery']    = 'Kurtarma koduyla giriş yapıldı';
$_['event_login_fail']        = 'Yanlış kod';
$_['event_locked']            = 'Başarısız denemelerden sonra kilitlendi';
$_['event_enabled']           = '2FA açıldı';
$_['event_disabled']          = '2FA kapatıldı';
$_['event_codes_regenerated'] = 'Yeni kurtarma kodları';
$_['event_reset_by_admin']    = '2FA bir yönetici tarafından sıfırlandı';
$_['event_moved']             = '2FA yeni cihaza taşındı';

// Menu
$_['menu_2fa']             = 'İki adımlı (2FA)';
$_['menu_account']         = '2FA Ayarım';
$_['menu_settings']        = 'Ayarlar';

// Error
$_['error_permission']     = 'Uyarı: Admin 2FA ayarlarını değiştirme yetkiniz yok!';
$_['error_form']           = 'Uyarı: Lütfen formu dikkatlice kontrol edin!';
$_['error_issuer']         = 'Ad en fazla 64 karakter olmalıdır.';
$_['error_key_missing']    = 'Uyarı: şifreleme anahtarı dosyası bulunamadığı için 2FA etkinleştirilemez. Eklentiyi yeniden kurun; storage klasörü yazılabilir olmalıdır.';
$_['error_tables']         = 'Uyarı: Admin 2FA tabloları bulunamadı. Eklentiyi yeniden kurun.';

// Sign-in, setup and recovery pages
$_['heading_challenge']    = 'İki adımlı doğrulama';
$_['text_challenge']       = 'Kimlik doğrulama uygulamanızdaki 6 haneli kodu girin.';
$_['entry_code']           = 'Doğrulama kodu';
$_['button_verify']        = 'Doğrula';
$_['text_use_recovery']    = 'Telefonunuzu mu kaybettiniz? Kurtarma kodu kullanın';
$_['entry_recovery']       = 'Kurtarma kodu';
$_['button_use_recovery']  = 'Kurtarma koduyla giriş yap';
$_['text_signed_in_as']    = '%s olarak giriş yapıldı';
$_['text_logout']          = 'Çıkış yap';
$_['error_code']           = 'Kod geçersiz. Telefonunuzdaki saatin doğru olduğunu kontrol edip tekrar deneyin.';
$_['error_locked']         = 'Çok fazla başarısız deneme. %s dakika sonra tekrar deneyin.';
$_['error_session']        = 'Formun süresi doldu. Lütfen tekrar deneyin.';
$_['error_key']            = 'İki adımlı doğrulama bu sunucuda çalışamıyor: anahtar dosyası veya veritabanı tabloları eksik ya da bozuk. Eklenti belgelerindeki kurtarma kılavuzuna bakın.';
$_['heading_setup']        = 'İki adımlı doğrulamayı kurun';
$_['text_setup_required']  = 'Bu mağaza tüm yöneticiler için iki adımlı doğrulama gerektirir.';
$_['text_step_app']        = 'Bir kimlik doğrulama uygulaması kurun, örneğin Google Authenticator, Microsoft Authenticator, Authy, 1Password, Bitwarden veya Aegis.';
$_['text_step_scan']       = 'QR kodunu uygulamayla tarayın veya kurulum anahtarını elle girin.';
$_['text_step_confirm']    = 'Uygulamanın gösterdiği 6 haneli kodu girin.';
$_['text_setup_key']       = 'Kurulum anahtarı';
$_['text_open_app']        = 'Kimlik doğrulama uygulamasında aç';
$_['button_enable']        = '2FA Aç';
$_['heading_codes']        = 'Kurtarma kodlarınızı saklayın';
$_['text_codes']           = 'Her kod bir kez çalışır. Onları güvenli bir yerde saklayın: telefonunuzu kaybederseniz girişin tek yolu bunlardır. Bir daha gösterilmeyecekler.';
$_['button_copy']          = 'Kopyala';
$_['button_download']      = 'İndir';
$_['button_print']         = 'Yazdır';
$_['text_copied']          = 'Kopyalandı';
$_['button_continue']      = 'Kaydettim, devam et';
$_['heading_manage']       = 'İki adımlı doğrulama';
$_['text_status_on']       = 'Hesabınız için 2FA açık (%s UTC tarihinden beri).';
$_['text_codes_left']      = 'Kalan kurtarma kodları: %s';
$_['text_required_policy'] = 'Mağaza politikası 2FA gerektirdiği için kapatılamaz.';
$_['text_confirm_action']  = 'Uygulamanızdaki geçerli kodla onaylayın';
$_['button_regenerate']    = 'Yeni kurtarma kodları al';
$_['button_disable']       = '2FA Kapat';
$_['text_move']            = 'Yeni telefon mu? 2FA ayarını başka bir cihaza taşıyın';
$_['entry_move_code']      = 'Mevcut uygulamadan bir kod veya bir kurtarma kodu';
$_['button_move']          = 'Devam et';
$_['text_move_note']       = 'Yeni QR kodunu yeni telefonunuzdaki uygulamayla tarayın. Yeni uygulamadan bir kodu onaylayana kadar mevcut uygulamanız ve kurtarma kodlarınız çalışmaya devam eder.';
$_['text_disabled_ok']     = 'Hesabınız için iki adımlı doğrulama kapatıldı.';
$_['text_status_off']      = 'Hesabınız için iki adımlı doğrulama kurulmamış.';
$_['button_setup']         = '2FA Kur';
$_['text_back']            = 'Panele dön';
$_['error_required']       = 'İki adımlı doğrulama gerekli';
$_['codes_file_title']     = 'Kurtarma kodları';
