<?php
/**
 * Theme Customizer AJAX Endpoint
 */

define('IN_GS', true);

$gs_path = realpath(dirname(__FILE__) . '/../../..');
require_once($gs_path . '/admin/inc/common.php');
require_once(dirname(__FILE__) . '/inc/class.customizer.php');

// Wyczyść output
while (ob_get_level()) ob_end_clean();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

// Autoryzacja
if (!cookie_check()) {
    echo json_encode(array('success' => false, 'message' => 'Not authorized'));
    exit;
}

// FIX: obsługa preview store przez sesję
if (isset($_POST['tc_preview_store'])) {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start();
    }
    $data = isset($_POST['settings']) ? $_POST['settings'] : array();
    $_SESSION['tc_preview_data'] = $data;
    echo json_encode(array('success' => true, 'count' => count($data)));
    exit;
}

// Wymaga akcji
if (empty($_POST['tc_ajax_action'])) {
    http_response_code(400);
    echo json_encode(array('success' => false, 'message' => 'Not an AJAX request'));
    exit;
}

// Weryfikacja nonce
if (!isset($_POST['nonce']) || !check_nonce($_POST['nonce'], 'tc_live_preview')) {
    echo json_encode(array('success' => false, 'message' => 'Invalid security token'));
    exit;
}

try {
    $customizer = TemplateCustomizer::getInstance();
    $settings   = isset($_POST['settings']) ? $_POST['settings'] : array();

    foreach ($settings as $key => $value) {
        $customizer->setSetting($key, $value);
    }

    if ($_POST['tc_ajax_action'] === 'save_final') {
        // FIX: wyczyść sesję po zapisaniu
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        unset($_SESSION['tc_preview_data']);

        if ($customizer->save()) {
            echo json_encode(array(
                'success' => true,
                'message' => 'Settings saved successfully',
                'count'   => count($settings)
            ));
        } else {
            echo json_encode(array(
                'success' => false,
                'message' => 'Error saving settings to file'
            ));
        }
    } else {
        echo json_encode(array(
            'success' => true,
            'message' => 'Preview updated',
            'count'   => count($settings)
        ));
    }

} catch (Exception $e) {
    echo json_encode(array(
        'success' => false,
        'message' => 'Exception: ' . $e->getMessage()
    ));
}

exit;