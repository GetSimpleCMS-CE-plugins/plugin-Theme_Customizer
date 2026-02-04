<?php
/**
 * Theme Customizer AJAX Endpoint
 */

// Load GetSimple
define('IN_GS', true);

// Get path to GS root
$gs_path = realpath(dirname(__FILE__) . '/../../..');
require_once($gs_path . '/admin/inc/common.php');

// Load customizer class
require_once(dirname(__FILE__) . '/inc/class.customizer.php');

// Check if it's AJAX request
if (empty($_POST['tc_ajax_action'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(array('success' => false, 'message' => 'Not an AJAX request'));
    exit;
}

// Clear any output
while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');

// Verify nonce
if (!isset($_POST['nonce']) || !check_nonce($_POST['nonce'], 'tc_live_preview')) {
    echo json_encode(array('success' => false, 'message' => 'Invalid security token'));
    exit;
}

try {
    // Get customizer instance
    $customizer = TemplateCustomizer::getInstance();
    $settings = isset($_POST['settings']) ? $_POST['settings'] : array();
    
    // Process settings
    foreach ($settings as $key => $value) {
        $customizer->setSetting($key, $value);
    }
    
    // Save or just preview
    if ($_POST['tc_ajax_action'] === 'save_final') {
        if ($customizer->save()) {
            $response = array(
                'success' => true, 
                'message' => 'Settings saved successfully',
                'count' => count($settings)
            );
        } else {
            $response = array(
                'success' => false, 
                'message' => 'Error saving settings to file'
            );
        }
    } else {
        // Just preview, don't save to file
        $response = array(
            'success' => true, 
            'message' => 'Preview updated',
            'count' => count($settings)
        );
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode(array(
        'success' => false, 
        'message' => 'Exception: ' . $e->getMessage()
    ));
}

exit;

