<?php

# Prevent direct access
if (!defined('IN_GS')) { die('You cannot load this file directly!'); }

 

# Plugin info
$thisfile = basename(__FILE__, ".php");

# Define constants early
define('TC_PLUGIN_ID', $thisfile);
define('TC_PLUGIN_PATH', GSPLUGINPATH . $thisfile . '/');
define('TC_DATA_PATH', GSDATAOTHERPATH . $thisfile . '/');
define('TC_SETTINGS_FILE', TC_DATA_PATH . 'settings.xml');

# Load i18n
i18n_merge(TC_PLUGIN_ID) || i18n_merge(TC_PLUGIN_ID, 'en_US');

# Register plugin
register_plugin(
    $thisfile,
    i18n_r(TC_PLUGIN_ID . '/PLUGIN_NAME'),
    '3.0',
    'Multicolor',
    'https://ko-fi.com/multicolorplugins',
    i18n_r(TC_PLUGIN_ID . '/PLUGIN_DESC'),
    'theme',
    'tc_main_router'
);

# Add admin menus
add_action('theme-sidebar', 'createSideMenu', array(
    $thisfile,
    i18n_r(TC_PLUGIN_ID . '/MENU_CUSTOMIZER')
));
add_action('theme-sidebar', 'createSideMenu', array(
    $thisfile . '&help',
    i18n_r(TC_PLUGIN_ID . '/MENU_HELP')
));

# IMPORTANT: Intercept AJAX before generating HTML
add_action('admin-pre-header', 'tc_intercept_ajax');

# Create data directory
if (!file_exists(TC_DATA_PATH)) {
    mkdir(TC_DATA_PATH, 0755, true);
}

# Include main class
require_once(TC_PLUGIN_PATH . 'inc/class.customizer.php');

# Global variables for API
$tc_customizer_instance  = null;
$tc_preview_overrides    = null;


/**
 * FIX: Auto-override tc_get_option in preview mode — przez sesję zamiast GET
 */
add_action('index-pretemplate', 'tc_auto_preview_override', 1);

function tc_auto_preview_override() {
    if (!isset($_GET['tc_preview']) || $_GET['tc_preview'] != '1') return;

  if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

    if (!empty($_SESSION['tc_preview_data'])) {
        global $tc_preview_overrides;
        $tc_preview_overrides = $_SESSION['tc_preview_data'];
    }
}


/**
 * Restore original settings after template render
 */
add_action('index-posttemplate', 'tc_auto_preview_restore', 999);

function tc_auto_preview_restore() {
    global $tc_preview_original_settings;
    if (isset($tc_preview_original_settings)) {
        tc_get_customizer()->settings = $tc_preview_original_settings;
    }
}


/**
 * Intercept AJAX requests BEFORE any output
 */
function tc_intercept_ajax() {
    if (!isset($_GET['id']) || $_GET['id'] !== 'theme-customizer') return;

    // ── Media Browser ──────────────────────────────────────────────
    if (isset($_GET['tc_media_browser'])) {
        while (ob_get_level()) ob_end_clean();
        tc_handle_media_browser();
        exit;
    }

    // ── Image Upload ───────────────────────────────────────────────
    if (!empty($_FILES['tc_image']) && isset($_GET['upload'])) {
        while (ob_get_level()) ob_end_clean();
        tc_handle_image_upload();
        exit;
    }

    // ── FIX: Preview Store — zapis ustawień do sesji ───────────────
    if (isset($_POST['tc_preview_store'])) {
        while (ob_get_level()) ob_end_clean();
        tc_handle_preview_store();
        exit;
    }

    // ── Save / Preview AJAX ────────────────────────────────────────
    if (!empty($_POST['tc_ajax_action'])) {
        while (ob_get_level()) ob_end_clean();
        tc_ajax_handler();
        exit;
    }
}


/**
 * FIX: Store preview settings in PHP session (zamiast GET — brak limitu URL)
 */
function tc_handle_preview_store() {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');

    if (!cookie_check()) {
        echo json_encode(array('success' => false, 'message' => 'Not authorized'));
        exit;
    }

    if (session_status() === PHP_SESSION_NONE) session_start();

    $data = isset($_POST['settings']) ? $_POST['settings'] : array();
    $_SESSION['tc_preview_data'] = $data;

    echo json_encode(array('success' => true, 'count' => count($data)));
    exit;
}


/**
 * Handle media browser - returns list of images from data/uploads/
 */
function tc_handle_media_browser() {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');

    if (!cookie_check()) {
        echo json_encode(array('success' => false, 'message' => 'Not authorized'));
        exit;
    }

    global $SITEURL;

    $upload_path = GSDATAUPLOADPATH;
    $upload_url  = $SITEURL . 'data/uploads/';

    $allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg');
    $files   = array();

    if (is_dir($upload_path)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $upload_path,
                RecursiveDirectoryIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) continue;

            $ext = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) continue;

            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($upload_path)));
            $relative = ltrim($relative, '/');

            $files[] = array(
                'name' => $file->getFilename(),
                'url'  => $upload_url . $relative,
                'path' => $relative,
                'size' => $file->getSize(),
                'ext'  => $ext,
            );
        }

        usort($files, function($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        });
    }

    echo json_encode(array(
        'success' => true,
        'files'   => $files,
        'count'   => count($files),
        'path'    => $upload_path
    ));
    exit;
}


/**
 * Handle image upload
 */
function tc_handle_image_upload() {
    header('Content-Type: application/json');

    if (!cookie_check()) {
        echo json_encode(array('success' => false, 'message' => i18n_r(TC_PLUGIN_ID . '/MSG_NOT_AUTHORIZED')));
        exit;
    }

    if (!isset($_FILES['tc_image'])) {
        echo json_encode(array('success' => false, 'message' => i18n_r(TC_PLUGIN_ID . '/ERROR_NO_FILE')));
        exit;
    }

    $file     = $_FILES['tc_image'];
    $allowed  = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg');
    $filename = $file['name'];
    $ext      = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        echo json_encode(array(
            'success' => false,
            'message' => i18n_r(TC_PLUGIN_ID . '/MSG_INVALID_FILE') . '. Allowed: ' . implode(', ', array_map('strtoupper', $allowed))
        ));
        exit;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        echo json_encode(array('success' => false, 'message' => i18n_r(TC_PLUGIN_ID . '/MSG_FILE_TOO_LARGE')));
        exit;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(array('success' => false, 'message' => i18n_r(TC_PLUGIN_ID . '/ERROR_UPLOAD') . ': ' . $file['error']));
        exit;
    }

    $new_filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
    $upload_path  = GSDATAUPLOADPATH . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        echo json_encode(array(
            'success'  => true,
            'filename' => $new_filename,
            'url'      => '../data/uploads/' . $new_filename,
            'message'  => i18n_r(TC_PLUGIN_ID . '/MSG_UPLOAD_SUCCESS')
        ));
    } else {
        echo json_encode(array(
            'success' => false,
            'message' => i18n_r(TC_PLUGIN_ID . '/ERROR_SAVE_PATH') . ' ' . GSDATAUPLOADPATH
        ));
    }
    exit;
}


/**
 * Main Router - handles subpages
 */
function tc_main_router() {
    if (isset($_GET['help'])) {
        include(TC_PLUGIN_PATH . 'help.inc.php');
        return;
    }
    include(TC_PLUGIN_PATH . 'customizer.inc.php');
}


/**
 * Helper Functions for Templates
 */
function tc_get_customizer() {
    global $tc_customizer_instance;
    if ($tc_customizer_instance === null) {
        $tc_customizer_instance = TemplateCustomizer::getInstance();
    }
    return $tc_customizer_instance;
}

/**
 * FIX: tc_get_option — czyta z session overrides w trybie preview
 */
function tc_get_option($id, $default = '') {
    global $tc_preview_overrides;
    if (isset($tc_preview_overrides[$id])) {
        return $tc_preview_overrides[$id];
    }
    return tc_get_customizer()->getSetting($id, $default);
}

function tc_set_option($id, $value)           { return tc_get_customizer()->setSetting($id, $value); }
function tc_add_panel($id, $args = array())    { return tc_get_customizer()->addPanel($id, $args); }
function tc_add_section($id, $args = array())  { return tc_get_customizer()->addSection($id, $args); }
function tc_add_setting($id, $args = array())  { return tc_get_customizer()->addSetting($id, $args); }
function tc_add_control($id, $args = array())  { return tc_get_customizer()->addControl($id, $args); }
function tc_remove($type, $id)                 { return tc_get_customizer()->remove($type, $id); }


/**
 * Get active template name
 */
function tc_get_active_template() {
    global $TEMPLATE;

    if (isset($TEMPLATE) && !empty($TEMPLATE)) return $TEMPLATE;

    $settings_file = GSDATAOTHERPATH . 'website.xml';
    if (file_exists($settings_file)) {
        $data = getXML($settings_file);
        if (isset($data->TEMPLATE)) return (string)$data->TEMPLATE;
    }

    return 'Innovation';
}


/**
 * AJAX handler for saving settings
 */
function tc_ajax_handler() {
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: 0');

    if (!isset($_POST['tc_ajax_action'])) {
        echo json_encode(array('success' => false, 'message' => i18n_r(TC_PLUGIN_ID . '/ERROR_NO_ACTION')));
        exit;
    }

    if (!isset($_POST['nonce']) || !check_nonce($_POST['nonce'], 'tc_live_preview')) {
        echo json_encode(array('success' => false, 'message' => i18n_r(TC_PLUGIN_ID . '/ERROR_INVALID_TOKEN')));
        exit;
    }

    try {
        $customizer = tc_get_customizer();
        $settings   = isset($_POST['settings']) ? $_POST['settings'] : array();

        foreach ($settings as $key => $value) {
            $customizer->setSetting($key, $value);
        }

        if ($_POST['tc_ajax_action'] === 'save_final') {
            // FIX: wyczyść sesję po zapisaniu
            if (session_status() === PHP_SESSION_NONE) session_start();
            unset($_SESSION['tc_preview_data']);

            if ($customizer->save()) {
                echo json_encode(array(
                    'success' => true,
                    'message' => i18n_r(TC_PLUGIN_ID . '/MSG_SAVE_SUCCESS'),
                    'count'   => count($settings)
                ));
            } else {
                echo json_encode(array('success' => false, 'message' => i18n_r(TC_PLUGIN_ID . '/ERROR_SAVE_FILE')));
            }
        } else {
            echo json_encode(array(
                'success' => true,
                'message' => i18n_r(TC_PLUGIN_ID . '/PREVIEW_REFRESH'),
                'count'   => count($settings)
            ));
        }

    } catch (Exception $e) {
        echo json_encode(array('success' => false, 'message' => i18n_r(TC_PLUGIN_ID . '/ERROR_EXCEPTION') . ': ' . $e->getMessage()));
    }
    exit;
}


/**
 * Render control for live preview
 */
function tc_render_control_live($id, $control) {
    $customizer    = tc_get_customizer();
    $value         = $customizer->getSetting($id, $control['settings'] ?? '');
    $type          = $control['type'] ?? 'text';
    $label         = $control['label'] ?? '';
    $description   = $control['description'] ?? '';
    $choices       = $control['choices'] ?? array();
    $input_attrs   = $control['input_attrs'] ?? array();

    $settings      = $customizer->getSettings();
    $default_value = isset($settings[$id]['default']) ? $settings[$id]['default'] : '';

    echo '<div class="tc-control-item tc-control-' . $type . '" data-control-id="' . $id . '" data-default-value="' . htmlspecialchars($default_value) . '">';

    if (!empty($label)) {
        echo '<div class="tc-control-header">';
        echo '<label class="tc-control-label">' . htmlspecialchars($label) . '</label>';
        if ($value !== $default_value && $default_value !== '') {
            echo '<button type="button" class="tc-reset-btn" data-setting-id="' . $id . '" title="' . i18n_r(TC_PLUGIN_ID . '/CONTROL_RESET_TO_DEFAULT') . '">';
            echo '<i class="fa fa-undo"></i>';
            echo '</button>';
        }
        echo '</div>';
    }

    if (!empty($description)) {
        echo '<p class="tc-control-description">' . htmlspecialchars($description) . '</p>';
    }

    $attrs_string = 'data-setting-id="' . $id . '" class="tc-input"';
    foreach ($input_attrs as $attr => $attr_value) {
        $attrs_string .= ' ' . $attr . '="' . htmlspecialchars($attr_value) . '"';
    }

    echo '<div class="tc-control-input">';

    switch ($type) {

        case 'text':
        case 'email':
        case 'url':
        case 'number':
            echo '<input type="' . $type . '" value="' . htmlspecialchars($value) . '" ' . $attrs_string . '>';
            break;

        case 'textarea':
            echo '<textarea rows="4" ' . $attrs_string . '>' . htmlspecialchars($value) . '</textarea>';
            break;

        case 'tinymce':
        case 'wysiwyg':
        case 'editor':
            $editor_id = 'cke_field_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $id);
            echo '<div class="tc-quill-wrapper">';
            echo '<textarea id="' . $editor_id . '" class="tc-cke-editor" data-setting-id="' . $id . '">'
                 . $value
                 . '</textarea>';
            echo '</div>';
            break;

        case 'checkbox':
            echo '<label class="tc-checkbox-wrapper">';
            echo '<input type="checkbox" value="1" ' . ($value ? 'checked' : '') . ' ' . $attrs_string . '>';
            echo '<span class="tc-checkbox-slider"></span>';
            echo '</label>';
            break;

        case 'radio':
            foreach ($choices as $choice_value => $choice_label) {
                echo '<label class="tc-radio-wrapper">';
                echo '<input type="radio" value="' . htmlspecialchars($choice_value) . '" ' . ($value == $choice_value ? 'checked' : '') . ' ' . $attrs_string . '>';
                echo '<span class="tc-radio-label">' . htmlspecialchars($choice_label) . '</span>';
                echo '</label>';
            }
            break;

        case 'select':
        case 'dropdown':
            echo '<select ' . $attrs_string . '>';
            foreach ($choices as $choice_value => $choice_label) {
                echo '<option value="' . htmlspecialchars($choice_value) . '" ' . ($value == $choice_value ? 'selected' : '') . '>' . htmlspecialchars($choice_label) . '</option>';
            }
            echo '</select>';
            break;

        case 'color':
            echo '<div class="tc-color-picker">';
            echo '<input type="color" value="' . htmlspecialchars($value) . '" ' . $attrs_string . '>';
            echo '<input type="text" value="' . htmlspecialchars($value) . '" class="tc-color-input" readonly>';
            echo '</div>';
            break;

        case 'page':
            $pages = array();
            if (function_exists('get_available_pages')) {
                global $pagesArray;
                if (empty($pagesArray)) get_available_pages();
                foreach ($pagesArray as $page) {
                    $pages[$page['url']] = $page['title'] . ' (' . $page['url'] . ')';
                }
            }
            echo '<select class="tc-input" data-setting-id="' . $id . '">';
            echo '<option value="">' . i18n_r(TC_PLUGIN_ID . '/CONTROL_SELECT_PAGE') . '</option>';
            foreach ($pages as $slug => $title) {
                echo '<option value="' . htmlspecialchars($slug) . '" ' . ($value === $slug ? 'selected' : '') . '>' . htmlspecialchars($title) . '</option>';
            }
            echo '</select>';
            break;

        case 'range':
            $min  = $input_attrs['min']  ?? 0;
            $max  = $input_attrs['max']  ?? 100;
            $step = $input_attrs['step'] ?? 1;
            echo '<div class="tc-range-wrapper">';
            echo '<input type="range" value="' . htmlspecialchars($value) . '" min="' . $min . '" max="' . $max . '" step="' . $step . '" ' . $attrs_string . '>';
            echo '<span class="tc-range-value">' . htmlspecialchars($value) . '</span>';
            echo '</div>';
            break;

        case 'image':
        case 'media':
            $current_value = htmlspecialchars($value);
            echo '<div class="tc-image-control">';
            echo '<input type="text" id="' . $id . '" class="tc-input tc-image-input" ';
            echo 'data-setting-id="' . $id . '" ';
            echo 'value="' . $current_value . '" ';
            echo 'placeholder="https://...">';
            echo '<div class="tc-image-buttons">';
            echo '<button type="button" class="tc-media-browse-btn" data-target="' . $id . '" title="Browse uploaded files">';
            echo '<i class="fa fa-folder-open"></i> Browse</button>';
            echo '<button type="button" class="tc-image-btn" data-target="' . $id . '" title="Upload new image">';
            echo '<i class="fa fa-upload"></i> Upload</button>';
            echo '</div>';
            if (!empty($value)) {
                echo '<div class="tc-image-thumb">';
                echo '<img src="' . $current_value . '" alt="Preview">';
                echo '<button type="button" class="tc-remove-image" title="' . i18n_r(TC_PLUGIN_ID . '/CONTROL_REMOVE_IMAGE') . '">';
                echo '<i class="fa fa-times"></i></button>';
                echo '</div>';
            }
            echo '</div>';
            break;
    }

    echo '</div>'; // .tc-control-input
    echo '</div>'; // .tc-control-item
}


/**
 * Initialize default sections for themes
 */
add_action('index-pretemplate', 'tc_initialize_defaults');
add_action('theme-customizer-init', 'tc_initialize_defaults');

function tc_initialize_defaults() {
    static $loaded = false;
    if ($loaded) return;
    $loaded = true;

    $template = tc_get_active_template();
    if (!$template) return;

    $theme_customizer_file = GSTHEMESPATH . $template . '/customizer.php';
    if (file_exists($theme_customizer_file)) {
        include_once($theme_customizer_file);
    }
}


/**
 * Add floating "Edit Template" button on frontend for logged-in users
 */
add_action('theme-header', 'tc_add_floating_edit_button');

function tc_add_floating_edit_button() {
    if (!cookie_check()) return;
    if (defined('IN_GS_ADMIN') || strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) return;
    if (isset($_GET['tc_preview']) && $_GET['tc_preview'] == '1') return;

    global $SITEURL;
    $customizer_url = $SITEURL . 'admin/load.php?id=' . TC_PLUGIN_ID;
    ?>
    <style>
    @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');
    .tc-floating-edit-btn {
        position: fixed; left: 0; top: 50%; transform: translateY(-50%);
        z-index: 99999; background: #1d2327; color: #f0f0f1 !important;
        border: none; border-radius: 0 4px 4px 0; padding: 12px 10px;
        box-shadow: 2px 0 8px rgba(0,0,0,0.3); cursor: pointer;
        font-size: 12px; font-weight: 500; text-decoration: none !important;
        display: flex; align-items: center; gap: 8px;
        transition: background 0.15s, padding-left 0.15s;
        writing-mode: vertical-rl; text-orientation: mixed;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        line-height: 1; letter-spacing: 0.02em;
    }
    .tc-floating-edit-btn:hover {
        background: #2271b1; padding-left: 14px;
        box-shadow: 2px 0 12px rgba(34,113,177,0.4);
        transform: translateY(-50%);
    }
    .tc-floating-edit-btn i { font-size: 13px; line-height: 1; }
    @media (max-width: 768px) {
        .tc-floating-edit-btn { font-size: 11px; padding: 10px 8px; }
    }
    </style>
    <a href="<?php echo $customizer_url; ?>" class="tc-floating-edit-btn" title="<?php i18n(TC_PLUGIN_ID . '/BTN_EDIT_TEMPLATE'); ?>">
        <i class="fa fa-paint-brush"></i>
        <span><?php i18n(TC_PLUGIN_ID . '/BTN_EDIT_TEMPLATE'); ?></span>
    </a>
    <?php
}


/**
 * FIX: Restore scroll position — usunięto GET params, zostawiono tylko scroll
 */
add_action('content-top', 'tc_restore_scroll_position');

function tc_restore_scroll_position() {
    if (isset($_GET['tc_preview']) && $_GET['tc_preview'] == '1') {
        $scroll_pos = isset($_GET['tc_scroll']) ? intval($_GET['tc_scroll']) : 0;
        ?>
        <script>
        (function() {
            var scrollPos = <?php echo $scroll_pos; ?>;
            function doScroll() {
                if (scrollPos > 0) {
                    window.scrollTo(0, scrollPos);
                    document.documentElement.scrollTop = scrollPos;
                    document.body.scrollTop = scrollPos;
                }
            }
            doScroll();
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', doScroll);
            }
            window.addEventListener('load', function() { setTimeout(doScroll, 100); });
        })();
        </script>
        <?php
    }
}
