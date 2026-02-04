<?php
/**
 * Template Customizer Main Class
 */


if (!defined('IN_GS')) { die('You cannot load this file directly!'); }


class TemplateCustomizer {
    
    private static $instance = null;
    private $sections = array();
    private $settings = array();
    private $controls = array();
    private $panels = array();
    private $data = array();
    
    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor - Private for Singleton
     */
    private function __construct() {
        $this->loadSettings();
    }
    
    /**
     * Add Panel (group of sections)
     */
    public function addPanel($id, $args = array()) {
        $defaults = array(
            'title' => '',
            'description' => '',
            'priority' => 10,
            'capability' => 'edit_theme_options'
        );
        
        $this->panels[$id] = array_merge($defaults, $args);
        return $this;
    }
    
    /**
     * Add Section
     */
    public function addSection($id, $args = array()) {
        $defaults = array(
            'title' => '',
            'description' => '',
            'panel' => '',
            'priority' => 10,
            'capability' => 'edit_theme_options'
        );
        
        $this->sections[$id] = array_merge($defaults, $args);
        return $this;
    }
    
    /**
     * Add Setting
     */
    public function addSetting($id, $args = array()) {
        $defaults = array(
            'type' => 'theme_mod',
            'default' => '',
            'transport' => 'refresh',
            'sanitize_callback' => null,
            'capability' => 'edit_theme_options'
        );
        
        $this->settings[$id] = array_merge($defaults, $args);
        
        // Only set default if not already loaded from file
        if (!isset($this->data[$id])) {
            $this->data[$id] = $defaults['default'];
        }
        
        return $this;
    }
    
    /**
     * Add Control
     */
    public function addControl($id, $args = array()) {
        $defaults = array(
            'label' => '',
            'description' => '',
            'section' => '',
            'settings' => $id,
            'type' => 'text',
            'priority' => 10,
            'input_attrs' => array(),
            'choices' => array(),
            'capability' => 'edit_theme_options'
        );
        
        $this->controls[$id] = array_merge($defaults, $args);
        return $this;
    }
    
    /**
     * Get Setting Value
     */
    public function getSetting($id, $default = '') {
        // Check if in preview mode with overrides
        global $tc_preview_overrides;
        if (isset($tc_preview_overrides) && isset($tc_preview_overrides[$id])) {
            return $tc_preview_overrides[$id];
        }
        
        // Normal mode - return saved setting
        if (isset($this->data[$id]) && $this->data[$id] !== '') {
            return $this->data[$id];
        }
        
        if (isset($this->settings[$id]) && isset($this->settings[$id]['default'])) {
            return $this->settings[$id]['default'];
        }
        
        return $default;
    }
    
    /**
     * Set Setting Value
     */
    public function setSetting($id, $value) {
        // Sanitize based on control type
        $type = 'text';
        if (isset($this->controls[$id]['type'])) {
            $type = $this->controls[$id]['type'];
        }
        
        if (isset($this->settings[$id]['sanitize_callback']) && 
            is_callable($this->settings[$id]['sanitize_callback'])) {
            $value = call_user_func($this->settings[$id]['sanitize_callback'], $value);
        } else {
            $value = $this->sanitize($value, $type);
        }
        
        $this->data[$id] = $value;
        
        error_log('TC: Set setting ' . $id . ' = ' . $value);
        
        return $this;
    }
    
    /**
     * Remove Setting/Control/Section/Panel
     */
    public function remove($type, $id) {
        switch($type) {
            case 'setting':
                unset($this->settings[$id]);
                unset($this->data[$id]);
                break;
            case 'control':
                unset($this->controls[$id]);
                break;
            case 'section':
                unset($this->sections[$id]);
                break;
            case 'panel':
                unset($this->panels[$id]);
                break;
        }
        return $this;
    }
    
    /**
     * Get all sections
     */
    public function getSections() {
        return $this->sections;
    }
    
    /**
     * Get all controls
     */
    public function getControls() {
        return $this->controls;
    }
    
    /**
     * Get all panels
     */
    public function getPanels() {
        return $this->panels;
    }
    
    /**
     * Get all settings
     */
    public function getSettings() {
        return $this->settings;
    }
    
    /**
     * Get all data
     */
    public function getAllData() {
        return $this->data;
    }
    
    /**
     * Save settings to XML file
     */
    public function save() {
        try {
            error_log('TC: Attempting to save ' . count($this->data) . ' settings');
            error_log('TC: Data to save: ' . print_r($this->data, true));
            
            $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><settings></settings>');
            
            // Add all settings
            foreach ($this->data as $key => $value) {
                $setting = $xml->addChild('setting');
                $setting->addChild('id', htmlspecialchars($key));
                $setting->addChild('value', htmlspecialchars($value));
            }
            
            // Format XML nicely
            $dom = new DOMDocument('1.0');
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = true;
            $dom->loadXML($xml->asXML());
            
            // Ensure directory exists
            $dir = dirname(TC_SETTINGS_FILE);
            if (!file_exists($dir)) {
                mkdir($dir, 0755, true);
            }
            
            // Save to file
            $result = file_put_contents(TC_SETTINGS_FILE, $dom->saveXML());
            
            if ($result !== false) {
                error_log('TC: Successfully saved ' . count($this->data) . ' settings to ' . TC_SETTINGS_FILE);
                error_log('TC: File size: ' . $result . ' bytes');
                return true;
            }
            
            error_log('TC: Failed to write to ' . TC_SETTINGS_FILE);
            error_log('TC: Directory writable? ' . (is_writable($dir) ? 'yes' : 'no'));
            return false;
            
        } catch (Exception $e) {
            error_log('TC: Save error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Load settings from XML
     */
    private function loadSettings() {
        error_log('TC: Loading settings from ' . TC_SETTINGS_FILE);
        
        if (!file_exists(TC_SETTINGS_FILE)) {
            error_log('TC: Settings file does not exist');
            return;
        }
        
        try {
            $xml = simplexml_load_file(TC_SETTINGS_FILE);
            
            if ($xml === false) {
                error_log('TC: Failed to parse XML');
                return;
            }
            
            $count = 0;
            foreach ($xml->setting as $setting) {
                $id = (string)$setting->id;
                $value = (string)$setting->value;
                
                if (!empty($id)) {
                    $this->data[$id] = $value;
                    $count++;
                }
            }
            
            error_log('TC: Successfully loaded ' . $count . ' settings');
            error_log('TC: Loaded data: ' . print_r($this->data, true));
            
        } catch (Exception $e) {
            error_log('TC: Load error: ' . $e->getMessage());
        }
    }
    
    /**
     * Sanitize value based on type
     */
    private function sanitize($value, $type) {
        switch($type) {
            case 'email':
                return filter_var($value, FILTER_SANITIZE_EMAIL);
                
            case 'url':
            case 'image':
            case 'media':
                // Don't strip URLs for images
                return strip_tags($value);
                
            case 'number':
            case 'range':
                return floatval($value);
                
            case 'checkbox':
                return $value ? '1' : '0';
                
            case 'color':
                return preg_match('/^#[a-f0-9]{6}$/i', $value) ? $value : '';
                
            case 'textarea':
            case 'editor':
                // Allow some HTML in textarea
                return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                
            default:
                // For text inputs, strip tags but keep content
                return strip_tags($value);
        }
    }
    
    /**
     * Export configuration for theme
     */
    public function exportConfig() {
        return array(
            'panels' => $this->panels,
            'sections' => $this->sections,
            'settings' => $this->settings,
            'controls' => $this->controls
        );
    }
    
    /**
     * Import configuration
     */
    public function importConfig($config) {
        if (isset($config['panels'])) $this->panels = $config['panels'];
        if (isset($config['sections'])) $this->sections = $config['sections'];
        if (isset($config['settings'])) $this->settings = $config['settings'];
        if (isset($config['controls'])) $this->controls = $config['controls'];
        
        return $this;
    }
    
    /**
     * Reset to defaults
     */
    public function reset() {
        foreach ($this->settings as $id => $setting) {
            $this->data[$id] = $setting['default'] ?? '';
        }
        return $this->save();
    }
}
?>
