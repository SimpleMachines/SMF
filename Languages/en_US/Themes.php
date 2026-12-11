<?php

// Version: 3.0 Alpha 5-dev; Themes

$txt['themeadmin_explain'] = 'Themes are the different looks and feels of your forum. These settings affect the selection of themes, and which themes guests and other members use.';

$txt['theme_allow'] = 'Allow members to select their own themes.';
$txt['theme_guests'] = 'Overall forum default';
$txt['theme_select'] = 'choose...';
$txt['theme_reset'] = 'Reset everyone to';
$txt['theme_nochange'] = 'No change';
$txt['theme_forum_default'] = 'Forum Default';

$txt['theme_remove'] = 'remove';
$txt['theme_enable'] = 'enable';
$txt['theme_disable'] = 'disable';
$txt['theme_remove_confirm'] = 'Are you sure you want to permanently remove this theme?';
$txt['theme_enable_confirm'] = 'Are you sure you want to enable this theme?';
$txt['theme_disable_confirm'] = 'Are you sure you want to disable this theme?';
$txt['theme_confirmed_disabling'] = 'The theme was successfully disabled.';
$txt['theme_confirmed_enabling'] = 'The theme was successfully enabled.';
$txt['theme_confirmed_removing'] = 'The theme was successfully removed.';

$txt['theme_install'] = 'Install a New Theme';
$txt['theme_install_file'] = 'From an archive (e.g. .zip, .tar.gz)';
$txt['theme_install_dir'] = 'From a directory on the server';
$txt['theme_install_error'] = 'That theme directory does not exist, or does not contain a theme.';
$txt['theme_install_write_error'] = 'The Themes directory must be writable to continue.';
$txt['theme_install_go'] = 'Install';
$txt['theme_install_new'] = 'Create a copy of Default named';
$txt['theme_install_inherit_assets'] = 'Inherit secondary stylesheets and scripts from the default theme (lightweight copy)';
$txt['theme_install_new_confirm'] = 'Are you sure you want to install this new theme?';
$txt['theme_install_writable'] = 'Warning - you cannot create or install a new theme as your themes directory is not currently writable.';
$txt['theme_installed'] = 'Installed successfully';
$txt['theme_installed_message'] = 'was installed successfully.';
$txt['theme_updated_message'] = 'was updated successfully.';
$txt['theme_install_no_action'] = 'This is not a valid install action.';
$txt['theme_install_error_title'] = 'An error occurred while installing the theme.';
$txt['theme_install_error_file_1'] = 'The uploaded file exceeds the upload_max_filesize directive in php.ini.';
$txt['theme_install_error_file_2'] = 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.';
$txt['theme_install_error_file_3'] = 'The uploaded file was only partially uploaded.';
$txt['theme_install_error_file_4'] = 'No file was uploaded.';
$txt['theme_install_error_file_6'] = 'Missing a temporary upload directory.';
$txt['theme_install_error_file_7'] = 'Failed to write file to disk.';
$txt['theme_install_invalid_dir'] = 'You did not add a path for your actual theme, you cannot re-add the default theme';
$txt['theme_install_already_dir'] = 'The name you specified is already been used by another theme, please try a different name.';
$txt['theme_install_invalid_id'] = 'This is not a valid theme ID.';

$txt['theme_pick'] = 'Choose a theme...';
$txt['theme_preview'] = 'Preview theme';
$txt['theme_set'] = 'Use this theme';
$txt['theme_num_users'] = '{0, plural,
	one {# person is using this theme.}
	other {# people are using this theme.}
}';
$txt['theme_pick_variant'] = 'Select Variant';

$txt['theme_edit'] = 'Edit Theme';
$txt['theme_edit_file'] = 'Edit File {filename}';
$txt['theme_edit_style'] = 'Modify the stylesheets. (colors, fonts, etc.)';
$txt['theme_edit_index'] = 'Modify the index template. (the main template)';
$txt['theme_edit_no_save'] = 'The file "{filename}" cannot be saved because it is not writable. Please adjust the file permissions to make it writable, then try again.';
$txt['theme_edit_save'] = 'Save Changes';

$txt['theme_global_description'] = 'This is the default theme, which means your theme will change along with the administrators’ settings and the board you are viewing.';

$txt['theme_url_config'] = 'Theme URLs and Configuration';
$txt['theme_variants'] = 'Theme Variants';
$txt['theme_colormodes'] = 'Theme Color Modes';
$txt['theme_options'] = 'Theme Options and Preferences';
$txt['actual_theme_name'] = 'This theme’s name: ';
$txt['actual_theme_dir'] = 'This theme’s directory: ';
$txt['actual_theme_url'] = 'This theme’s URL: ';
$txt['actual_images_url'] = 'This theme’s images URL: ';
$txt['current_theme_style'] = 'This theme’s style: ';

$txt['theme_variants_default'] = 'Default theme variant';
$txt['variant_default'] = 'Default';
$txt['theme_variants_user_disable'] = 'Disable user variant selection';

$txt['site_slogan'] = 'Site slogan';
$txt['site_slogan_desc'] = 'Add your own text for a slogan here. It will replace the SMF logo.';

$txt['enable_random_news'] = 'Enable random news line in the forum header';
$txt['show_group_key'] = 'Show group key on board index';
$txt['allow_no_censored'] = 'Allow users to turn off word censoring';
$txt['who_display_viewing'] = 'Show who is viewing boards and topics';
$txt['who_display_viewing_off'] = 'Do not show';
$txt['who_display_viewing_numbers'] = 'Show only numbers';
$txt['who_display_viewing_names'] = 'Show member names';
$txt['enable_single_post'] = 'Enable single post';
$txt['enable_multiple_posts'] = 'Enable multiple posts';
$txt['show_stats_index'] = 'Show statistics on board index';
$txt['latest_members'] = 'Show latest member on board index';
$txt['news_fader'] = 'Show news fader on board index';
$txt['member_list_bar'] = 'Show members list bar on board index';
$txt['header_logo_url'] = 'Logo image URL';
$txt['header_logo_url_desc'] = 'Leave blank to show forum name or default logo.';
$txt['number_recent_posts'] = 'Number of recent posts to display on board index';

$txt['theme_adding_title'] = 'Obtaining Themes';
$txt['theme_adding'] = 'You can always find new themes for your forum from the SMF themes area - <strong><a href="https://custom.simplemachines.org/themes/" target="_blank" rel="noopener">https://custom.simplemachines.org/themes/</a></strong>. You can browse them on the website, read the comments, and download them to your computer and then upload them to your forum from there.<br><br>If you run into any questions with themes, each theme published on simplemachines.org has a dedicated topic about it where support and comments should be directed to.';

$txt['theme_options_defaults'] = 'These are the default values for some member specific settings. Changing these will only affect new members and guests.';
$txt['theme_options_title'] = 'Change or reset default options for {theme}';

$txt['theme_settings_for'] = 'Theme Settings for {theme}';

$txt['themeadmin_title'] = 'Themes and Layout settings';
$txt['themeadmin_description'] = 'Here you can modify the settings for your themes, update theme selections, reset member options, and the like.';
$txt['themeadmin_admin_desc'] = 'This page allows you to change the default theme, reset members to all use a certain theme, and choose other settings related to theme selection. You are also able to install themes from here.<br><br>Do not forget to look at the theme settings for your themes for layout options.';
$txt['themeadmin_list_desc'] = 'From here, you can view the list of themes you currently have installed, change their paths and settings, and uninstall them.';
$txt['themeadmin_reset_desc'] = 'Below you will see an interface to change the current theme-specific options for all your members. You will only see those themes that have their own set of settings.';
$txt['themeadmin_edit_desc'] = 'Modify the stylesheet and source code of your installed themes. Please consult the documentation for more information.';
$txt['themeadmin_install_title'] = 'Manage and Install themes';

$txt['themeadmin_list_heading'] = 'Theme Settings overview';
$txt['themeadmin_list_tip'] = 'Remember, the layout settings may be different between one theme and another. Click on the settings icon for a theme below to set their options, change their directory or URL settings, or to find other options.';
$txt['themeadmin_list_theme_dir'] = 'Theme directory (templates)';
$txt['themeadmin_list_invalid'] = '(Warning! This path is incorrect.)';
$txt['themeadmin_list_theme_url'] = 'URL to above directory';
$txt['themeadmin_list_images_url'] = 'URL to images directory';
$txt['themeadmin_list_reset'] = 'Reset Theme URLs and Directories';
$txt['themeadmin_list_reset_dir'] = 'Base path to Themes directory';
$txt['themeadmin_list_reset_url'] = 'Base URL to the same directory';
$txt['themeadmin_list_reset_go'] = 'Attempt to reset all themes';

$txt['themeadmin_reset_tip'] = 'Each theme may have its own custom options for selection by your members. These include things like avatars, signatures, layout options and other similar options. Here you can change the defaults or reset everyone’s options.<br><br>Please note that some themes may use the default options, in which case they will not have their own options.';
$txt['themeadmin_reset_defaults'] = 'Configure guest and new user options for this theme';
$txt['themeadmin_reset_defaults_current'] = '({0, plural,
	one {# option currently set.}
	other {# options currently set.}
})';
$txt['themeadmin_reset_members'] = 'Change current options for all members using this theme';
$txt['themeadmin_reset_remove'] = 'Remove all members’ options and use the defaults';
$txt['themeadmin_reset_remove_current'] = '({0, plural,
	one {# member currently using their own options.}
	other {# members currently using their own options.}
})';
// Don't use entities in the below string.
$txt['themeadmin_reset_remove_confirm'] = 'Are you sure you want to remove all theme options?-n-This may reset some custom profile fields as well.';
$txt['themeadmin_reset_options_info'] = 'The options below will reset options for <em>everyone</em>. To change an option, select &quot;change&quot; in the box next to it, and then select a value for it. To use the default, select &quot;default&quot;. Otherwise, use &quot;do not change&quot; to keep it as-is.';
$txt['themeadmin_reset_options_change'] = 'Change';
$txt['themeadmin_reset_options_none'] = 'Do not change';
$txt['themeadmin_reset_options_default'] = 'Default';
$txt['themeadmin_reset_options_title'] = 'Change or reset user options for {theme}';

$txt['themeadmin_edit_browse'] = 'Browse the templates and files in this theme.';
$txt['themeadmin_edit_style'] = 'Edit this theme’s stylesheets.';
$txt['themeadmin_edit_copy_template'] = 'Copy a template from the theme this is based on.';
$txt['themeadmin_edit_exists'] = 'already exists';
$txt['themeadmin_edit_do_copy'] = 'copy';
$txt['themeadmin_edit_copy_warning'] = 'When SMF needs a template or language file which is not in the current theme, it looks in the theme it is based on, or the default theme.<br>Unless you need to modify a template, it is better not to copy it.';
$txt['themeadmin_edit_copy_confirm'] = 'Are you sure you want to copy this template?';
$txt['themeadmin_edit_overwrite_confirm'] = 'Are you sure you want to copy this template over the one that already exists?\nThis will OVERWRITE any changes you’ve made';
$txt['themeadmin_edit_no_copy'] = '<em>(can’t copy)</em>';
$txt['themeadmin_browsing_theme'] = 'Browsing files in theme: {name}';
$txt['themeadmin_edit_filename'] = 'Filename';
$txt['themeadmin_edit_modified'] = 'Last Modified';
$txt['themeadmin_edit_size'] = 'Size';
$txt['themeadmin_edit_error'] = 'The file you tried to save generated the following error:';
$txt['themeadmin_edit_on_line'] = 'Beginning on line {line, number, integer}';
$txt['themeadmin_edit_preview'] = 'Preview';
$txt['themeadmin_selectable'] = 'Themes that the user is able to select';
$txt['themeadmin_themelist_link'] = 'Show the list of themes';

// Open Graph
$txt['og_image'] = 'Open Graph image';
$txt['og_image_desc'] = 'Suggested size: 175x175px. <a href="https://ogp.me/" target="_blank" class="bbc_link">Open Graph</a> is used for social media sharing.';

// Theme Mode (dark, light, system, etc)
$txt['theme_pick_colormode'] = 'Select Color Mode';
$txt['theme_colormode_default'] = 'Default color mode';
$txt['theme_colormode_user_disable'] = 'Disable user color mode selection';
$txt['colormode_light'] = 'Light';
$txt['colormode_dark'] = 'Dark';
$txt['colormode_system'] = 'System Default';
