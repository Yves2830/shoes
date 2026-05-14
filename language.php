<?php
session_start();

// Available languages
$available_languages = [
    'en' => 'English',
    'rw' => 'Ikinyarwanda'
];

// Set language when user clicks the button
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    if (array_key_exists($lang, $available_languages)) {
        $_SESSION['language'] = $lang;
    }
    // Go back to the same page they were on
    $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'home.php';
    header("Location: $redirect");
    exit();
}

// Get current language (default is English)
$current_lang = isset($_SESSION['language']) ? $_SESSION['language'] : 'en';

// ALL TRANSLATIONS - English and Kinyarwanda
$translations = [
    // Navigation
    'nav_home' => ['en' => 'HOME', 'rw' => 'AHABANZA'],
    'nav_about' => ['en' => 'ABOUT', 'rw' => 'IBIRIMO'],
    'nav_checking' => ['en' => 'CHECKING', 'rw' => 'KUGENZURA'],
    'nav_reports' => ['en' => 'REPORTS', 'rw' => 'RAPORO'],
    'nav_logout' => ['en' => 'LOGOUT', 'rw' => 'SOHOKA'],
    'nav_login' => ['en' => 'LOGIN', 'rw' => 'INJIRA'],
    
    // Buttons
    'btn_update' => ['en' => 'UPDATE', 'rw' => 'IVUGURURA'],
    'btn_save' => ['en' => 'SAVE', 'rw' => 'BIKA'],
    'btn_delete' => ['en' => 'DELETE', 'rw' => 'SIBA'],
    'btn_back' => ['en' => 'BACK', 'rw' => 'SUBIRA INYUMA'],
    'btn_upload' => ['en' => 'UPLOAD', 'rw' => 'SHYIRAHO'],
    'btn_search' => ['en' => 'SEARCH', 'rw' => 'SHAKISHA'],
    'btn_submit' => ['en' => 'SUBMIT', 'rw' => 'SHYIRAHO'],
    'btn_save_links' => ['en' => 'SAVE LINKS', 'rw' => 'BIKA LINKS'],
    'btn_upload_photo' => ['en' => 'Upload Photo', 'rw' => 'Shyiraho Ifoto'],
    'btn_add_person' => ['en' => 'Add Person', 'rw' => 'Ongera Umuntu'],
    
    // Welcome & Home
    'welcome_title' => ['en' => 'Worship With Us', 'rw' => 'URUKUNDO YESU YADUKUNZE'],
    'welcome_church' => ['en' => 'Welcome to Our Church', 'rw' => 'Murakaza Neza mu Itorero Ryacu'],
    'welcome_text' => ['en' => 'We are a community of believers dedicated to worshiping God, growing in faith, and serving our community. Whether you\'re just beginning to explore faith or have been walking with Christ for years, you are welcome here.', 'rw' => 'Turikumwe mu kwizera Imana, gukura mu kwizera, no gukorera abaturage bacu. Uribe utangiye gukura mu kwizera cyangwa umaze imyaka ukurikira Kristo, urakaririwe hano.'],
    
    // Agape Choir
    'agape_choir' => ['en' => 'Agape Choir', 'rw' => 'Korari  AGAPE'],
    'agape_description' => ['en' => 'The Agape Choir is the heartbeat of our worship experience. Through powerful harmonies and spirit-filled songs, we lead the congregation into God\'s presence every Sunday and during special events.', 'rw' => 'Koro ya Agape ni umutima w\'isengwa ryacu. Binyuze mu ndirimbo zikomeye n\'inzitangiriro zuzuye umwuka, tuyobora itorero mu mwanya w\'Imana buri cyumweru no mu birori bidasanzwe.'],
    'agape_features1' => ['en' => 'Sunday Worship Service', 'rw' => 'Isengwa ry\'Ku Cyumweru'],
    'agape_features2' => ['en' => 'Weekly Rehearsals - Wednesdays at 6PM', 'rw' => 'Kwigana buri cyumweru - Ku wa Gatatu saa 12'],
    'agape_features3' => ['en' => 'Open to all voices - No experience needed', 'rw' => 'DUFITE amajwi yose - Nta buhanga bukenewe'],
    'agape_features4' => ['en' => 'Special Performances & Concerts', 'rw' => 'Ibitaramo Bidasanzwe n\'Ibitaramo'],
    
    // New Creation Worship
    'new_creation_worship' => ['en' => 'New Creation Worship', 'rw' => 'IBYAREMWE BISHYA'],
    'new_creation_description' => ['en' => 'New Creation Worship brings contemporary worship and modern praise to our services. We blend traditional hymns with current worship songs to create a dynamic and engaging worship experience.', 'rw' => 'Isengwa ry\'Irema Rishya rizana isengwa ry\'iki gihe n\'ishimwe rya kijyambere mu serivisi zacu. Duhuza indirimbo za gakondo n\'indirimbo z\'iki gihe kugirango dukureho ubuhamya bw\'isengwa bukomeye.'],
    'new_creation_features1' => ['en' => 'Contemporary Worship Band', 'rw' => 'Itsinda rigezweho'],
    'new_creation_features2' => ['en' => 'Youth & Young Adult Services', 'rw' => 'Serivisi kubemera yesu'],
    'new_creation_features3' => ['en' => 'Prayer & Worship Nights', 'rw' => 'Ijoro ry\'amasengesho'],
    'new_creation_features4' => ['en' => 'Online Live Streams', 'rw' => 'Imiyoboro ya Live'],
    
    'learn_more' => ['en' => 'Learn More', 'rw' => 'Menya Byinshi'],
    'weekly_services' => ['en' => 'Weekly Services', 'rw' => 'Serivisi z\'I Cyumweru'],
    'sunday_service' => ['en' => 'Sunday Service', 'rw' => 'Gusenga Ku Cyumweru'],
    'sunday_time' => ['en' => 'Sunday | 10:00 AM - 12:00 PM', 'rw' => 'Ku Cyumweru | saa 09:00 - 12:00'],
    'sunday_place' => ['en' => 'Main Sanctuary', 'rw' => 'Inzu Nkuru'],
    'bible_study' => ['en' => 'Bible Study', 'rw' => 'Ishuri rya Bibiliya'],
    'bible_study_time' => ['en' => 'Wednesday | 6:00 PM - 7:30 PM', 'rw' => 'Ku wa Gatatu | saa 12:00 - 17:00'],
    'bible_study_place' => ['en' => 'Fellowship Hall', 'rw' => 'Inzu y\'Umusangano'],
    'youth_service' => ['en' => 'Youth Service', 'rw' => 'Isengwa ry\'Urubyiruko'],
    'youth_time' => ['en' => 'Friday | 5:00 PM - 7:00 PM', 'rw' => 'Ku wa Gatanu | saa 11:00 - 13:00'],
    'youth_place' => ['en' => 'Youth Center', 'rw' => 'Ikigo cy\'Urubyiruko'],
    'prayer_meeting' => ['en' => 'Repetition', 'rw' => 'Gusubiramo indirimbo'],
    'prayer_time' => ['en' => 'Saturday | 8:00 AM - 9:00 AM', 'rw' => 'Ku wa Gatandatu | saa 02:00 - 05:00'],
    'prayer_place' => ['en' => 'We are praying in kigina', 'rw' => 'Dusengera kigina/nyakarambi'],
    
    // Footer
    'connect_with_us' => ['en' => 'OFFICIAL LINKS', 'rw' => 'DUHUZE NATWE'],
    'all_rights_reserved' => ['en' => 'All rights reserved', 'rw' => 'Uburenganzira bwose burahamijwe'],
    'designed_for_excellence' => ['en' => 'DESIGNED FOR EXCELLENCE IN MINISTRY', 'rw' => 'BYAKOREWE INDANGAMIRIMO'],
    'official_media_links' => ['en' => 'OFFICIAL MEDIA LINKS', 'rw' => 'LINK Z\'IMBUGA ZACU'],
    
    // About Page
    'about_title' => ['en' => 'About Us', 'rw' => 'Ibyacu'],
    'our_story' => ['en' => 'Our Story', 'rw' => 'Inkuru Yacu'],
    'story_text' => ['en' => 'Agape & New Creation Worship is more than a choir; it is a movement dedicated to spiritual revival and choral excellence. Rooted in faith, we strive to bring the message of hope and redemption through the power of music and worship. Our journey began with a small group of believers committed to "Worshiping in Spirit and in Truth." Today, we stand as a beacon of light, touching lives and transforming communities through the gift of worship.', 'rw' => 'Agape & New Creation Worship si kororo gusa; ni urugendo rwihariye ku by\'umwuka n\'indirimbo nziza. Dushingiye ku kwizera, duharanira gutuma ubutumwa bw\'ibyiringiro n\'agakiza binyuze mu mbaraga z\'umuziki n\'isengwa. Urugendo rwacu rwatangiye n\'itsinda rito ry\'abizera "Basenga mu Mwuka no mu Kuri." Uyu munsi, turi urumuri rukingirije, rukora ibitangaza mu mibereho no guhindura abaturage binyuze mu mpano y\'isengwa.'],
    'our_vision' => ['en' => 'Our Vision', 'rw' => 'Icyerekezo Cyacu'],
    'vision_text' => ['en' => 'To see a generation transformed by the presence of God through authentic worship and to reach the ends of the earth with the Gospel of Jesus Christ.', 'rw' => 'Kureba igisekuruza gihinduwe n\'ubwiza bw\'Imana binyuze mu isengwa ry\'ukuri no kugeza ubutumwa bwiza bwa Yesu Kristo ku isi yose.'],
    'our_mission' => ['en' => 'Our Mission', 'rw' => 'Inshingano Yacu'],
    'mission_text' => ['en' => 'To nurture spiritual growth within our members and community, using our voices as instruments of peace, love, and divine intervention, bringing glory to God in all we do.', 'rw' => 'Gukurura imibereho myiza mu by\'umwuka mu banyamuryango bacu n\'abaturage, dukoresha amajwi yacu nk\'ibikoresho by\'amahoro, urukundo, n\'ubushobozi bw\'Imana, duhesha Imana ikuzo mu byo dukora byose.'],
    'leadership' => ['en' => 'Leadership', 'rw' => 'Ubuyobozi'],
    'no_leaders' => ['en' => 'No leaders found. Please use the admin panel to add leadership information.', 'rw' => 'Nta buyobozi buboneka. Koresha urubuga rwa admini kugirango ushyireho amakuru y\'ubuyobozi.'],
    
    // Admin Panel (ab.php)
    'admin_panel' => ['en' => 'Admin Panel', 'rw' => 'Urubuga rwa Admini'],
    'media_gallery_title' => ['en' => 'MEDIA & GALLERY', 'rw' => 'AMAKURU '],
    'current_banner' => ['en' => 'Current Banner', 'rw' => 'IBANERI Y\'UBU'],
    'current_social_links' => ['en' => 'Current Social Links', 'rw' => 'LINKS Z\'IMBUGANOO'],
    'update_banner' => ['en' => 'Update Banner', 'rw' => 'VUZUHOZA IBANERI'],
    'update_social_links' => ['en' => 'Update Social Links', 'rw' => 'VUZUHOZA LINKS'],
    'upload_gallery' => ['en' => 'Upload to Gallery', 'rw' => 'SHYIRAHO MU ITANGAZA'],
    'gallery_images' => ['en' => 'Gallery Images', 'rw' => 'AMASHUSHANYI'],
    'no_banner' => ['en' => 'No banner uploaded yet', 'rw' => 'Nta baneri yashyizweho'],
    'no_images' => ['en' => 'No images in gallery yet', 'rw' => 'Nta mashushanyi mu itangaza'],
    'current_values' => ['en' => 'Current Values in Database', 'rw' => 'IBIRI MURI DATABASE'],
    'banner_path' => ['en' => 'Banner Path', 'rw' => 'Inzira y\'Ibaneri'],
    'instagram_not_set' => ['en' => 'Not set', 'rw' => 'Nta'],
    'facebook_not_set' => ['en' => 'Not set', 'rw' => 'Nta'],
    'youtube_not_set' => ['en' => 'Not set', 'rw' => 'Nta'],
    'manage_media' => ['en' => 'Manage banner, social links, and church gallery', 'rw' => 'Kuyobora ibaneri, links z\'imbugano, n\'itangaza ry\'itorero'],
    'current_banner_image' => ['en' => 'Current banner image', 'rw' => 'Ibaneri y\'ubu'],
    'success_social' => ['en' => '✅ Social links updated successfully!', 'rw' => '✅ Links z\'imbugano zavuzuhoje neza!'],
    'success_banner' => ['en' => '✅ Banner image updated successfully!', 'rw' => '✅ Ibaneri yavuzuhoje neza!'],
    'error_upload' => ['en' => '❌ Failed to upload image!', 'rw' => '❌ Kunshya ifoto byananiwe!'],
    'success_gallery' => ['en' => '✅ Image uploaded to gallery successfully!', 'rw' => '✅ Ifoto yashyizwe mu itangaza neza!'],
    'error_gallery' => ['en' => '❌ Failed to upload image to gallery!', 'rw' => '❌ Kunshya ifoto mu itangaza byananiwe!'],
    'success_delete' => ['en' => '🗑️ Image deleted successfully!', 'rw' => '🗑️ Ifoto yasibwe neza!'],
    'banner' => ['en' => 'BANNER', 'rw' => 'IBANERI'],
    'supported_formats' => ['en' => 'Supported: JPG, PNG, GIF, WEBP', 'rw' => 'Bikorwa: JPG, PNG, GIF, WEBP'],
    'example_url' => ['en' => 'Example: https://instagram.com/yourchurch', 'rw' => 'Urugero: https://instagram.com/itorero'],
    'supported_formats_gallery' => ['en' => 'Supported formats: JPG, PNG, GIF, WEBP', 'rw' => 'Ibikorwa: JPG, PNG, GIF, WEBP'],
    'upload_first_image' => ['en' => 'Upload your first image using the form above.', 'rw' => 'Shyiraho ifoto ya mbere ukoresheje fomu iri hejuru.'],
    'not_set' => ['en' => 'Not set', 'rw' => 'Ntabwo yashyizwe'],
    'to_attendance' => ['en' => 'to Attendance', 'rw' => 'mu Iteganye'],
    
    // Attendance Page
    'dashboard_title' => ['en' => 'Dashboard', 'rw' => 'Urubuga'],
    'take_attendance' => ['en' => 'Take Attendance', 'rw' => 'KUGENZURA ITEGANYE'],
    'session_observations' => ['en' => 'SESSION OBSERVATIONS', 'rw' => 'IBYABAYE'],
    'describe_session' => ['en' => 'Describe what happened today...', 'rw' => 'Sobanura ibyabaye uyu munsi...'],
    'submit_attendance' => ['en' => 'SUBMIT ATTENDANCE', 'rw' => 'SHYIRAHO ITEGANYE'],
    'share_list' => ['en' => 'Share List', 'rw' => 'Ohereza Urutonde'],
    'action' => ['en' => 'Action', 'rw' => 'Igikorwa'],
    'register_member' => ['en' => 'Register Member', 'rw' => 'ANDIKA UMUNYAMURYANGO'],
    'add_person' => ['en' => 'Add Person', 'rw' => 'Ongera Umuntu'],
    'update_member' => ['en' => 'Update Member', 'rw' => 'VUZUHOZA UMUNYAMURYANGO'],
    'update_details' => ['en' => 'Update Details', 'rw' => 'Vuzuhoza Ibisobanuro'],
    'member_updated' => ['en' => 'Member updated successfully!', 'rw' => 'Umunyamuryango yavuzuhoje neza!'],
    'member_deleted' => ['en' => 'Member and all their attendance records have been successfully deleted!', 'rw' => 'Umunyamuryango na raporo zose z\'iteganye zasibwe neza!'],
    'member_not_found' => ['en' => 'Member not found in database.', 'rw' => 'Umunyamuryango ntibonetse muri database.'],
    'unknown_error' => ['en' => 'Unknown error', 'rw' => 'Ikibazo kitamenyekanye'],
    'total_members' => ['en' => 'Total Members', 'rw' => 'Abanyamuryango Bose'],
    'present_today' => ['en' => 'Present Today', 'rw' => 'Abahari Uyu Munsi'],
    'present' => ['en' => 'Present', 'rw' => 'Ahari'],
    'absent' => ['en' => 'Absent', 'rw' => 'Ntahari'],
    'first_name' => ['en' => 'First Name', 'rw' => 'Izina ryambere'],
    'second_name' => ['en' => 'Second Name', 'rw' => 'Izina rya kabiri'],
    'location' => ['en' => 'Location', 'rw' => 'Aho aturaga'],
    'phone' => ['en' => 'Phone', 'rw' => 'Telefone'],
    'delete_snapshots' => ['en' => 'Delete Snapshots', 'rw' => 'Siba Amashusho'],
    'manage_users' => ['en' => 'Manage Users', 'rw' => 'Kuyobora Abakoresha'],
    'update_media' => ['en' => 'Update Media', 'rw' => 'Vuzuhoza Amakuru'],
    'select_member_to_update' => ['en' => 'SELECT MEMBER TO UPDATE', 'rw' => 'HITAMO UMUNYAMURYANGO'],
    'no_members_found' => ['en' => 'No members found. Please add a member first.', 'rw' => 'Nta munyamuryango uboneka. Ongera umunyamuryango mbere.'],
    'members_available' => ['en' => 'member(s) available! Click the dropdown above to see them.', 'rw' => 'abanyamuryango bahari! Kanda ku ipakururu ryo hejuru urebe.'],
    'no_members_in_db' => ['en' => 'No members in database! Please register a member first.', 'rw' => 'Nta munyamuryango muri database! Andika umunyamuryango mbere.'],
    'first_name_placeholder' => ['en' => 'First Name', 'rw' => 'Izina ryambere'],
    'second_name_placeholder' => ['en' => 'Second Name', 'rw' => 'Izina rya kabiri'],
    'location_placeholder' => ['en' => 'Location', 'rw' => 'Aho aturaga'],
    'phone_placeholder' => ['en' => 'Phone Number', 'rw' => 'Numero ya telefone'],
    'new_first_name' => ['en' => 'New First Name', 'rw' => 'Izina rishya ryambere'],
    'new_second_name' => ['en' => 'New Second Name', 'rw' => 'Izina rishya rya kabiri'],
    'new_location' => ['en' => 'New Location', 'rw' => 'Aho atuye hashya'],
    'new_phone' => ['en' => 'New Phone', 'rw' => 'Telefone nshya'],
    'warning_delete_member' => ['en' => 'WARNING: Deleting this member will also remove ALL their attendance records!', 'rw' => 'IRINDI: Gusiba uyu munyamuryango bizanakuraho raporo zose zakozwe'],
    'confirm_delete' => ['en' => 'Are you ABSOLUTELY sure you want to delete this member?', 'rw' => 'Uri gushaka gusiba uyu munyamuryango by\'ukuri?'],
    'error' => ['en' => 'Error', 'rw' => 'Ikibazo'],
    // Additional translations for Bhome.php
'all_pictures' => ['en' => 'ALL PICTURES', 'rw' => 'AMAFOTO YOSE'],
'add_picture' => ['en' => 'ADD PICTURE', 'rw' => 'ONGERA IFOTO'],
'all_videos' => ['en' => 'ALL VIDEOS', 'rw' => 'VIDEO ZOSE'],
'add_video' => ['en' => 'ADD VIDEO', 'rw' => 'ONGERA VIDEO'],
'ministry' => ['en' => 'Ministry', 'rw' => 'Ubutumwa'],
'church_chat' => ['en' => 'CHURCH CHAT', 'rw' => 'URUGANIRIRO,'],
'welcome_chat' => ['en' => 'Welcome', 'rw' => 'Murakaza neza'],
'type_message' => ['en' => 'Type a message...', 'rw' => 'Andika ubutumwa...'],
'send' => ['en' => 'Send', 'rw' => 'Ohereza'],
'new_message' => ['en' => 'New Message in Church Chat! Click to view.', 'rw' => 'Ubutumwa bushya mu biganiro by\'itorero! Kanda urebe.'],
'not_set' => ['en' => 'Not Set', 'rw' => 'Ntabwo yashyizwe'],
// Delete.php translations
'delete_records' => ['en' => 'Delete Attendance Records', 'rw' => 'Siba Raporu z\'Iteganye'],
'auto_deleted' => ['en' => '🗑️ Auto-delete: Removed', 'rw' => '🗑️ Kwihanagura: Byakuweho'],
'records' => ['en' => 'record(s)', 'rw' => 'raporu(nga)'],
'older_than' => ['en' => 'older than', 'rw' => 'ishaje kurusha'],
'auto_delete_error' => ['en' => '⚠️ Auto-delete error:', 'rw' => '⚠️ Ikibazo cyo kwihanagura:'],
'record_deleted' => ['en' => '✅ Record deleted successfully!', 'rw' => '✅ Raporu yasibwe neza!'],
'error_deleting_record' => ['en' => '❌ Error deleting record:', 'rw' => '❌ Ikibazo mu gusiba raporu:'],
'invalid_record' => ['en' => '⚠️ Invalid record reference.', 'rw' => '⚠️ Indangamuntu ya raporu si yo.'],
'snapshot_deleted' => ['en' => '✅ Entire snapshot at', 'rw' => '✅ Amashusho yose ya'],
'records_removed' => ['en' => 'records removed', 'rw' => 'raporu zakuweho'],
'error_deleting_snapshot' => ['en' => '❌ Error deleting snapshot:', 'rw' => '❌ Ikibazo mu gusiba amashusho:'],
'invalid_snapshot' => ['en' => '⚠️ Invalid snapshot reference.', 'rw' => '⚠️ Indangamuntu ya snapshot si yo.'],
'total_snapshots' => ['en' => 'Total Snapshots', 'rw' => 'Amashusho Yose'],
'delete_snapshot_confirm' => ['en' => '⚠️ Delete ENTIRE snapshot? This removes all', 'rw' => '⚠️ Gusiba AMASHUSHO YOSE? Bikuraho'],
'delete_record_confirm' => ['en' => 'Delete this attendance record?', 'rw' => 'Gusiba iyi raporo y umuntu umwe koko'],
'delete_single_desc' => ['en' => 'Remove one person\'s attendance', 'rw' => 'Gukuraho umuntu umwe'],
'delete_all_desc' => ['en' => 'Remove entire snapshot', 'rw' => 'Gukuraho amashusho yose'],
'no_records_found' => ['en' => 'No attendance records found.', 'rw' => 'Nta raporu y\'iteganye iboneka.'],
'clear_search' => ['en' => 'Clear search', 'rw' => 'Hanagura gushakisha'],
'empty_table' => ['en' => 'The attendance table is empty or all records have been auto-deleted.', 'rw' => 'Ibisobanuro by\'iteganye nta cyangwa raporu zose zahisemo.'],
'auto_delete_note' => ['en' => 'Auto-Delete: Records older than', 'rw' => 'Kwihanagura: Raporu ishaje kurusha'],
'search_by' => ['en' => 'Search by date, name, or notes', 'rw' => 'Shakisha ukurikije itariki, izina, cyangwa inyandiko'],
'search_placeholder' => ['en' => 'e.g., John, 2024-03-15, or notes...', 'rw' => 'urugero: Yohana, 2024-03-15, cyangwa inyandiko...'],
'notes' => ['en' => 'Notes', 'rw' => 'Inyandiko'],
'status' => ['en' => 'Status', 'rw' => 'Ihame'],
// Delete.php translations
'delete_attendance' => ['en' => 'Delete Attendance Records', 'rw' => 'Siba Raporo '],
'auto_delete_text' => ['en' => 'Auto-delete: Removed', 'rw' => 'Kwihanagura: Byakuweho'],
'record_s' => ['en' => 'record(s)', 'rw' => 'raporu(nga)'],
'older_than' => ['en' => 'older than', 'rw' => 'ishaje kurusha'],
'auto_delete_error' => ['en' => 'Auto-delete error:', 'rw' => 'Ikibazo cyo kwihanagura:'],
'record_deleted' => ['en' => 'Record deleted successfully!', 'rw' => 'Raporu yasibwe neza!'],
'error_deleting_record' => ['en' => 'Error deleting record:', 'rw' => 'Ikibazo mu gusiba raporu:'],
'invalid_record' => ['en' => 'Invalid record reference.', 'rw' => 'Indangamuntu ya raporu si yo.'],
'snapshot_deleted' => ['en' => 'Entire snapshot at', 'rw' => 'Amashusho yose ya'],
'deleted' => ['en' => 'deleted', 'rw' => 'yasibwe'],
'records_removed' => ['en' => 'records removed', 'rw' => 'raporu zakuweho'],
'error_deleting_snapshot' => ['en' => 'Error deleting snapshot:', 'rw' => 'Ikibazo mu gusiba amashusho:'],
'invalid_snapshot' => ['en' => 'Invalid snapshot reference.', 'rw' => 'Indangamuntu ya snapshot si yo.'],
'back_to_attendance' => ['en' => 'Back to Attendance', 'rw' => 'Garuka mu Iteganye'],
'manage_records' => ['en' => 'Manage Attendance Records', 'rw' => 'Kuyobora Raporo '],
'view_delete' => ['en' => 'View and delete attendance records | Delete individual records or entire snapshots', 'rw' => 'Reba kandi usibe raporu z\'iteganye | Siba raporu imwe cyangwa amafoto yose'],
'auto_delete_prefix' => ['en' => 'Auto-delete: Removes records older than', 'rw' => 'Kwihanagura: Gukuraho raporu ishaje kurusha'],
'hours' => ['en' => 'hours', 'rw' => 'amasaha'],
'search_by' => ['en' => 'Search by date, name, or notes', 'rw' => 'Shakisha ukurikije itariki, izina, cyangwa inyandiko'],
'search_placeholder' => ['en' => 'e.g., John, 2024-03-15, or notes...', 'rw' => 'urugero: Yohana, 2024-03-15, cyangwa inyandiko...'],
'total_snapshots' => ['en' => 'Total Snapshots', 'rw' => 'Amashusho Yose'],
'total' => ['en' => 'total', 'rw' => 'byose'],
'expired' => ['en' => 'EXPIRED', 'rw' => 'YARARANGIYE'],
'delete_snapshot_confirm' => ['en' => '⚠️ Delete ENTIRE snapshot? This removes all', 'rw' => '⚠️ Gusiba AMASHUSHO YOSE? Bikuraho'],
'delete_all' => ['en' => 'Delete All', 'rw' => 'Siba Byose'],
'notes' => ['en' => 'Notes', 'rw' => 'Inyandiko'],
'click_expand' => ['en' => 'Click on any snapshot header to expand/collapse', 'rw' => 'Kanda ku mutwe wa snapshot kugirango ugure/ugabanye'],
'no_records' => ['en' => 'No attendance records found.', 'rw' => 'Nta raporo iheruka pe.'],
'clear_search' => ['en' => 'Clear search', 'rw' => 'Hanagura gushakisha'],
'empty_table' => ['en' => 'The attendance table is empty or all records have been auto-deleted.', 'rw' => 'Ibisobanuro by\'iteganye nta cyangwa raporo zose zahisemo.'],
'auto_delete_note' => ['en' => 'Auto-Delete: Records older than', 'rw' => 'Kwihanagura: Raporu ishaje kurusha'],
// gallery.php translations
'explore_gallery' => ['en' => 'Explore Gallery', 'rw' => 'Shakisha mu Itangaza'],
'worship_moments' => ['en' => 'Worship Moments - Our journey through faith and music', 'rw' => 'Amasaha y\'Isengwa - Urugendo rwacu binyuze mu kwizera n\'umuziki'],
'back_to_home' => ['en' => 'BACK TO HOME', 'rw' => 'GARUKA AHABANZA'],
'worship_gallery' => ['en' => 'Worship Gallery', 'rw' => 'Amafoto ya worship'],
'gallery_empty' => ['en' => 'Our gallery is being updated. Check back soon!', 'rw' => 'Itangaza ryacu rirakunoza. Garuka hanyuma!'],
// login_yves.php translations
'master_admin_login' => ['en' => 'Master Admin Login', 'rw' => 'Injira nka Master Admin'],
'master_admin_desc' => ['en' => 'Enter your credentials to access the leader management panel', 'rw' => 'Andika amakuru yawe yo kwinjira kugirango ujye guhindura ubuyobozi'],
'access_denied' => ['en' => 'Access Denied: Invalid Owner Credentials', 'rw' => 'Injira byanze: Amakuru ushyizemo siyo pe'],
'master_password' => ['en' => 'MASTER PASSWORD', 'rw' => 'IJAMBO RYIBANGA RYANYIRI SITE'],
'unlock_access' => ['en' => 'UNLOCK & ACCESS', 'rw' => 'FUNGURA & INJIRA'],
'authorized_access' => ['en' => 'Authorized access only | Master Admin Panel', 'rw' => 'Uruhushya rwemewe gusa | Urubuga rwa Master Admin'],
'nav_admin' => ['en' => 'ADMIN', 'rw' => 'ADMINI'],
// login.php translations
'member_login' => ['en' => 'MEMBER LOGIN', 'rw' => 'INJIRA NK\'UMUNYAMURYANGO'],
'access_account' => ['en' => 'Access your account to view reports and chat', 'rw' => 'Injira muri konti yawe kugira urebe raporo kandi uganire'],
'id_number' => ['en' => 'ID NUMBER', 'rw' => 'NOMERO IKURANGA'],
'full_name' => ['en' => 'FULL NAME', 'rw' => 'IZINA RYA MBERE'],
'enter_id' => ['en' => 'Enter your ID (e.g., 1, 2, 3...)', 'rw' => 'Andika nomero yawe (urugero: 1, 2, 3...)'],
'enter_full_name' => ['en' => 'Enter your first name in capital letter', 'rw' => 'Andika izina ryawe mu nyuguti nkuru'],
'login_to_chat' => ['en' => 'LOGIN TO CHAT', 'rw' => 'INJIRA KUGANIRA'],
'only_registered' => ['en' => 'Only registered members can access reports and chat.', 'rw' => 'Abanyamuryango banditswe gusa ni bo bashobora kureba raporo no kuganira.'],
'name_mismatch' => ['en' => 'Name does not match this ID.', 'rw' => 'Izina ntirihura na nomero.'],
'id_not_found' => ['en' => 'User ID not found.', 'rw' => 'Nomero yawe ntihura niyacu pe'],
// report.php translations
'attendance_reports' => ['en' => 'Attendance Reports', 'rw' => 'Raporu z\'Iteganye'],
'attendance_saved' => ['en' => 'Attendance saved successfully!', 'rw' => 'Iteganye ryabitswe neza!'],
'search_placeholder_report' => ['en' => 'Search by date (DD/MM/YYYY) or description...', 'rw' => 'Shakisha ukurikije itariki (DD/MM/YYYY) cyangwa ibisobanuro...'],
'see_all' => ['en' => 'SEE ALL', 'rw' => 'REBA BYOSE'],
'search_mode' => ['en' => 'Search Mode:', 'rw' => 'Uburyo bwo gushakisha:'],
'showing_results' => ['en' => 'Showing results matching', 'rw' => 'Bireba ibisasobanura'],
'all_records_mode' => ['en' => 'All Records Mode:', 'rw' => 'Uburyo bwa raporo zose:'],
'showing_all_reports' => ['en' => 'Showing ALL attendance reports (each table contains ALL members)', 'rw' => 'Bireba raporo zose z\'iteganye (buri meza ikubiyemo abanyamuryango BOSE)'],
'latest_record_mode' => ['en' => 'Latest Record Mode:', 'rw' => 'Uburyo bwa raporo iheruka:'],
'showing_latest' => ['en' => 'Showing the most recent attendance report with ALL members', 'rw' => 'Bireba raporo iheruka y\'iteganye ikubiyemo abanyamuryango BOSE'],
'click_see_all' => ['en' => 'Click here to see ALL reports', 'rw' => 'Kanda hano urebe raporo zose'],
'no_description' => ['en' => 'No description provided for this session.', 'rw' => 'Nta bisobanuro byatanzwe kuri iki gihe.'],
'session_notes' => ['en' => 'Session Notes:', 'rw' => 'Inyandiko z\'icyo gihe:'],
'attendance_rate' => ['en' => 'Attendance Rate:', 'rw' => 'Raporo igihe yakorewe'],
'no_records' => ['en' => 'No attendance records found', 'rw' => 'Nta raporo y\'iteganye iboneka'],
'take_attendance_first' => ['en' => 'Please take attendance first.', 'rw' => 'Fata iteganye mbere.'],
'take_attendance_now' => ['en' => 'Take Attendance Now', 'rw' => 'Fata Iteganye Ubu'],
'share_report' => ['en' => 'Share Report', 'rw' => 'Sangira Raporo'],
'print_report' => ['en' => 'Print Report', 'rw' => 'Cahara Raporo'],
'attendance_report' => ['en' => 'Attendance Report', 'rw' => 'Raporo yakozwe'],
'attendance_report_upper' => ['en' => 'ATTENDANCE REPORT', 'rw' => 'RAPORO Y\'ITEGANYE'],
'attendance_list' => ['en' => 'ATTENDANCE LIST', 'rw' => 'URUTONDE RW\'ITEGANYE'],
'ministry_attendance_report' => ['en' => 'Ministry Attendance Report', 'rw' => 'Raporo y\'Iteganye ry\'Ubutumwa'],
'report_copied' => ['en' => 'Report copied to clipboard!', 'rw' => 'Raporo yandukuwe!'],
'status' => ['en' => 'STATUS', 'rw' => 'IHAME'],
// update_gallery.php translations
'update_gallery_title' => ['en' => 'Update Gallery & Links', 'rw' => 'Vuzuhoza Itangaza na Links'],
'management_panel' => ['en' => 'MANAGEMENT PANEL', 'rw' => 'URUBUGA RW\'UBUYOBORZI'],
'manage_panel_desc' => ['en' => 'Manage church gallery images and social media links', 'rw' => 'Kuyobora amashushyanyo y\'itorero na links z\'imbugano'],
'image_uploaded' => ['en' => '✅ Image uploaded successfully!', 'rw' => '✅ Ifoto yashyizweho neza!'],
'image_upload_failed' => ['en' => '❌ Failed to upload image!', 'rw' => '❌ Kunshya ifoto byananiwe!'],
'image_deleted' => ['en' => '🗑️ Image deleted successfully!', 'rw' => '🗑️ Ifoto yasibwe neza!'],
'social_links_updated' => ['en' => '✅ Social links updated successfully!', 'rw' => '✅ Links z\'imbugano zavuzuhoje neza!'],
'upload_to_gallery' => ['en' => 'Upload to Gallery', 'rw' => 'Shyiraho mu Itangaza'],
'upload_photo_btn' => ['en' => 'Upload Photo', 'rw' => 'Shyiraho Ifoto'],
'supported_formats_msg' => ['en' => 'Supported formats: JPG, PNG, GIF, WEBP', 'rw' => 'Ibikorwa: JPG, PNG, GIF, WEBP'],
'current_gallery_images' => ['en' => 'Current Gallery Images', 'rw' => 'Amashushanyo y\'Itangaza'],
'no_images_uploaded' => ['en' => 'No images uploaded yet. Start by uploading some beautiful church photos!', 'rw' => 'Nta mashushanyo yashyizweho. Tangira ushyiraho amafoto meza y\'itorero!'],
// upload_video.php translations
'upload_video_title' => ['en' => 'Upload Video', 'rw' => 'Shyiraho Video'],
'videos' => ['en' => 'VIDEOS', 'rw' => 'VIDEO'],
'gallery' => ['en' => 'GALLERY', 'rw' => 'ITANGAZA'],
'upload' => ['en' => 'UPLOAD', 'rw' => 'SHYIRAHO'],
'share_worship_content' => ['en' => 'Share Worship Content', 'rw' => 'Sangira iby\'Isengwa'],
'upload_videos_up_to' => ['en' => 'Upload videos up to', 'rw' => 'Shyiraho video zigera kuri'],
'using_chunked_upload' => ['en' => 'using chunked upload', 'rw' => 'ukoresheje chunked upload'],
'redirecting' => ['en' => 'Redirecting', 'rw' => 'Iruhande'],
'video_title_asterisk' => ['en' => 'Video Title *', 'rw' => 'Umutwe wa Video *'],
'video_title_placeholder' => ['en' => 'e.g., Sunday Worship Service', 'rw' => 'urugero: Isengwa ry\'Ku Cyumweru'],
'description' => ['en' => 'Description', 'rw' => 'Ibisobanuro'],
'describe_video' => ['en' => 'Describe this video...', 'rw' => 'Sobanura iyi video...'],
'category' => ['en' => 'Category', 'rw' => 'Icyiciro'],
'worship_service' => ['en' => 'Worship Service', 'rw' => 'Isengwa'],
'sermon_teaching' => ['en' => 'Sermon / Teaching', 'rw' => 'Inyigisho'],
'choir_performance' => ['en' => 'Choir Performance', 'rw' => 'Indirimbo'],
'church_event' => ['en' => 'Church Event', 'rw' => 'Ibyabereye mu Itorero'],
'testimony' => ['en' => 'Testimony', 'rw' => 'Ubuhamya'],
'other' => ['en' => 'Other', 'rw' => 'Ibindi'],
'select_video_file' => ['en' => 'Select Video File *', 'rw' => 'Hitamo Dosieri ya Video *'],
'max_size' => ['en' => 'Maximum size:', 'rw' => 'Ubunini bukabije:'],
'supported_formats_video' => ['en' => 'Supported', 'rw' => 'Bikorwa'],
'preview' => ['en' => 'Preview', 'rw' => 'Reba mbere'],
'upload_video_btn' => ['en' => 'Upload Video', 'rw' => 'Shyiraho Video'],
'back' => ['en' => 'Back', 'rw' => 'Garuka'],
'uploading' => ['en' => 'Uploading', 'rw' => 'Birimo bishyirwa'],
'uploading_chunk' => ['en' => 'Uploading chunk', 'rw' => 'Bishyirwa chunk'],
'of' => ['en' => 'of', 'rw' => 'muri'],
'assembling_video' => ['en' => 'Assembling video', 'rw' => 'Video irakusanyirizwa'],
'assembling' => ['en' => 'Assembling', 'rw' => 'Irakusanyirizwa'],
'retry_upload' => ['en' => 'Retry Upload', 'rw' => 'Ongera Ugereko'],
'chunk_save_failed' => ['en' => 'Failed to save chunk', 'rw' => 'Kubika chunk byananiwe'],
'no_chunk_received' => ['en' => 'No chunk received', 'rw' => 'Nta chunk yakiriwe'],
'enter_video_title' => ['en' => 'Please enter a video title', 'rw' => 'Andika umutwe wa video'],
'invalid_file_type' => ['en' => 'Invalid file type. Allowed:', 'rw' => 'Ubwoko bwa dosieri si bwo. Byemewe:'],
'video_uploaded_success' => ['en' => 'Video uploaded successfully!', 'rw' => 'Video yashyizweho neza!'],
'database_error' => ['en' => 'Database error:', 'rw' => 'Ikibazo muri database:'],
'upload_failed_permission' => ['en' => 'Failed to upload video file. Check folder permissions.', 'rw' => 'Kunshya video byananiwe. Reba amabwiriza ya folder.'],
'error_exceeds_limit' => ['en' => 'File exceeds upload limit. Current limit:', 'rw' => 'Dosieri irenga imipaka. Imipaka iriho:'],
'error_exceeds_directive' => ['en' => 'File exceeds MAX_FILE_SIZE directive', 'rw' => 'Dosieri irenga itegeko rya MAX_FILE_SIZE'],
'error_partial_upload' => ['en' => 'File was only partially uploaded', 'rw' => 'Dosieri yashyizweho igice gusa'],
'error_no_file' => ['en' => 'No file was selected', 'rw' => 'Nta dosieri yahiswemo'],
'error_missing_temp' => ['en' => 'Missing temporary folder', 'rw' => 'Folder y\'igihe gito ibuze'],
'error_write_failed' => ['en' => 'Failed to write file to disk', 'rw' => 'Kwandika dosieri kuri disiki byananiwe'],
'error_php_stopped' => ['en' => 'PHP extension stopped the upload', 'rw' => 'PHP extension yahagaritse kunshya'],
'error_unknown' => ['en' => 'Unknown upload error', 'rw' => 'Ikibazo kitamenyekanye'],
'enter_video_title_alert' => ['en' => 'Please enter a video title', 'rw' => 'Andika umutwe wa video'],
'select_video_file_alert' => ['en' => 'Please select a video file', 'rw' => 'Hitamo dosieri ya video'],
'chunk_upload_failed' => ['en' => 'Chunk upload failed', 'rw' => 'Kunshya chunk byananiwe'],
'upload_failed' => ['en' => 'Upload failed', 'rw' => 'Kunshya byananiwe'],
'assembly_failed' => ['en' => 'Assembly failed', 'rw' => 'Kukusanya byananiwe'],
// videos.php translations
'videos_gallery_title' => ['en' => 'Videos Gallery', 'rw' => 'Amashusho Yemezwa'],
'watch_videos_desc' => ['en' => 'Watch and listen to worship videos, sermons, and testimonies', 'rw' => 'Reba kandi umve amashusho y\'isengwa, inyigisho n\'ubuhamya'],
'our_videos' => ['en' => 'Our Videos', 'rw' => 'Video Zacu'],
'total_videos' => ['en' => 'Total Videos', 'rw' => 'Video zose'],
'total_storage' => ['en' => 'Total Storage', 'rw' => 'Ubunini bwose'],
'last_updated' => ['en' => 'Last Updated', 'rw' => 'Iheruka guhindurwa'],
'all_videos' => ['en' => 'All Videos', 'rw' => 'Video zose'],
'worship' => ['en' => 'Worship', 'rw' => 'Isengwa'],
'sermons' => ['en' => 'Sermons', 'rw' => 'Inyigisho'],
'choir' => ['en' => 'Choir', 'rw' => 'Koro'],
'events' => ['en' => 'Events', 'rw' => 'Ibibera'],
'testimonies' => ['en' => 'Testimonies', 'rw' => 'Ubuhamya'],
'search_videos_placeholder' => ['en' => 'Search videos...', 'rw' => 'Shakisha video...'],
'refresh' => ['en' => 'Refresh', 'rw' => 'Vuzuhoza'],
'showing' => ['en' => 'Showing', 'rw' => 'Bireba'],
'videos' => ['en' => 'videos', 'rw' => 'video'],
'of' => ['en' => 'of', 'rw' => 'muri'],
'delete' => ['en' => 'Delete', 'rw' => 'Siba'],
'prev' => ['en' => 'Prev', 'rw' => 'Mbere'],
'next' => ['en' => 'Next', 'rw' => 'Nyuma'],
'no_videos_found' => ['en' => 'No Videos Found', 'rw' => 'Nta Video iboneka'],
'no_videos_match' => ['en' => 'No videos match your search criteria.', 'rw' => 'Nta Video ihuje n\'ibyo ushakisha.'],
'be_first_upload' => ['en' => 'Be the first to upload a worship video!', 'rw' => 'Ube uwambere mu gushyiraho video y\'isengwa!'],
'upload_first_video' => ['en' => 'Upload Your First Video', 'rw' => 'Shyiraho Video Ya Mbere'],
'browser_not_support' => ['en' => 'Your browser does not support the video tag.', 'rw' => 'Isekuruza ryawe ntirishyigikira tag ya video.'],
'new_video_uploaded' => ['en' => 'New video uploaded! Refreshing...', 'rw' => 'Video nshya yashyizweho! Irahaguruka...'],
'refreshing_videos' => ['en' => 'Refreshing videos...', 'rw' => 'Video zirahaguruka...'],
'delete_video_confirm' => ['en' => '⚠️ Are you sure you want to delete this video permanently? This action cannot be undone.', 'rw' => '⚠️ Uri gushaka gusiba iyi video burundu? Iki gikorwa ntigishobora gusubirwaho.'],
'deleting' => ['en' => 'Deleting', 'rw' => 'Birisiba'],
'video_deleted_success' => ['en' => 'Video deleted successfully!', 'rw' => 'Video yasibwe neza!'],
'error_deleting_video' => ['en' => 'Error deleting video', 'rw' => 'Ikibazo mu gusiba video'],
'video_uploaded_success_notif' => ['en' => 'Video uploaded successfully!', 'rw' => 'Video yashyizweho neza!'],
'new_videos_available' => ['en' => 'New videos available! Refreshing...', 'rw' => 'Video nshya zihari! Zirahaguruka...'],
];

function t($key) {
    global $translations, $current_lang;
    if (isset($translations[$key][$current_lang])) {
        return $translations[$key][$current_lang];
    }
    if (isset($translations[$key]['en'])) {
        return $translations[$key]['en'];
    }
    return $key;
}

function get_current_lang() {
    global $current_lang;
    return $current_lang;
}

function get_html_lang() {
    global $current_lang;
    return $current_lang == 'en' ? 'en' : 'rw';
}

// COMPLETE language switcher function - FULL HTML INCLUDED
function language_switcher() {
    global $current_lang;
    $button_text = ($current_lang == 'en') ? '🌐 English' : '🌐 Ikinyarwanda';
    $active_en_class = ($current_lang == 'en') ? 'active-lang' : '';
    $active_rw_class = ($current_lang == 'rw') ? 'active-lang' : '';
    
    $html = '<div class="language-switcher">';
    $html .= '<div class="dropdown">';
    $html .= '<button class="dropbtn"><i class="fas fa-globe"></i> ' . $button_text . ' <i class="fas fa-chevron-down"></i></button>';
    $html .= '<div class="dropdown-content">';
    $html .= '<a href="?lang=en" class="' . $active_en_class . '">IN English</a>';
    $html .= '<a href="?lang=rw" class="' . $active_rw_class . '">MU Ikinyarwanda</a>';
    $html .= '</div></div></div>';
    
    return $html;
}

// COMPLETE CSS function
function language_switcher_css() {
    return '<style>
    .language-switcher {
        position: relative;
        display: inline-block;
        margin-left: 15px;
    }
    .dropbtn {
        background: rgba(255,235,59,0.2);
        color: #ffeb3b;
        padding: 8px 16px;
        font-size: 14px;
        font-weight: bold;
        border: 1px solid #ffeb3b;
        border-radius: 30px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .dropbtn:hover {
        background: #ffeb3b;
        color: #000;
        transform: translateY(-2px);
    }
    .dropdown {
        position: relative;
        display: inline-block;
    }
    .dropdown-content {
        display: none;
        position: absolute;
        right: 0;
        background: linear-gradient(135deg, #0d47a1, #051937);
        min-width: 160px;
        box-shadow: 0 8px 16px rgba(0,0,0,0.3);
        border-radius: 12px;
        z-index: 1001;
        border: 1px solid #ffeb3b;
        backdrop-filter: blur(10px);
    }
    .dropdown-content a {
        color: white;
        padding: 12px 16px;
        text-decoration: none;
        display: block;
        transition: all 0.3s ease;
        border-radius: 8px;
        margin: 4px;
    }
    .dropdown-content a:hover {
        background: rgba(255,235,59,0.2);
        color: #ffeb3b;
    }
    .dropdown-content a.active-lang {
        background: #ffeb3b;
        color: #000;
    }
    .dropdown:hover .dropdown-content {
        display: block;
    }
    @media (max-width: 768px) {
        .language-switcher {
            margin-left: 5px;
        }
        .dropbtn {
            padding: 6px 10px;
            font-size: 12px;
        }
        .dropbtn span {
            display: none;
        }
    }
    </style>';
}
?>