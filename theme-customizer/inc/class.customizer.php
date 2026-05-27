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
    private $panels   = array();
    private $data     = array();

    /**
     * Singleton
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->loadSettings();
    }

    /**
     * Add Panel
     */
    public function addPanel($id, $args = array()) {
        $defaults = array(
            'title'       => '',
            'description' => '',
            'priority'    => 10,
            'capability'  => 'edit_theme_options'
        );
        $this->panels[$id] = array_merge($defaults, $args);
        return $this;
    }

    /**
     * Add Section
     */
    public function addSection($id, $args = array()) {
        $defaults = array(
            'title'       => '',
            'description' => '',
            'panel'       => '',
            'priority'    => 10,
            'capability'  => 'edit_theme_options'
        );
        $this->sections[$id] = array_merge($defaults, $args);
        return $this;
    }

    /**
     * Add Setting
     */
    public function addSetting($id, $args = array()) {
        $defaults = array(
            'type'              => 'theme_mod',
            'default'           => '',
            'transport'         => 'refresh',
            'sanitize_callback' => null,
            'capability'        => 'edit_theme_options'
        );
        $this->settings[$id] = array_merge($defaults, $args);

        // Only set default if not already loaded from file
        if (!isset($this->data[$id])) {
            $this->data[$id] = $this->settings[$id]['default'];
        }

        return $this;
    }

    /**
     * Add Control
     */
    public function addControl($id, $args = array()) {
        $defaults = array(
            'label'       => '',
            'description' => '',
            'section'     => '',
            'settings'    => $id,
            'type'        => 'text',
            'priority'    => 10,
            'input_attrs' => array(),
            'choices'     => array(),
            'capability'  => 'edit_theme_options'
        );
        $this->controls[$id] = array_merge($defaults, $args);
        return $this;
    }

    /**
     * Get Setting Value
     */
    public function getSetting($id, $default = '') {
        // Preview mode overrides
        global $tc_preview_overrides;
        if (isset($tc_preview_overrides[$id])) {
            return $tc_preview_overrides[$id];
        }

        if (isset($this->data[$id]) && $this->data[$id] !== '') {
            return $this->data[$id];
        }

        if (isset($this->settings[$id]['default'])) {
            return $this->settings[$id]['default'];
        }

        return $default;
    }

    /**
     * Set Setting Value
     */
public function setSetting($id, $value) {
    $type = 'text';

    if (isset($this->controls[$id]['type']) && !empty($this->controls[$id]['type'])) {
        $type = $this->controls[$id]['type'];
    } elseif (isset($this->settings[$id]['type']) && !empty($this->settings[$id]['type'])) {
        $type = $this->settings[$id]['type'];
    }

    // ▼▼▼ DODAJ: jeśli wartość zawiera tagi HTML, traktuj jako richtext ▼▼▼
    if ($type === 'text' && (strpos($value, '<') !== false)) {
        $type = 'textarea'; // nie strip_tags — zachowaj HTML
    }

    if (isset($this->settings[$id]['sanitize_callback']) &&
        is_callable($this->settings[$id]['sanitize_callback'])) {
        $value = call_user_func($this->settings[$id]['sanitize_callback'], $value);
    } else {
        $value = $this->sanitize($value, $type);
    }

    $this->data[$id] = $value;
    return $this;
}
    /**
     * Remove element
     */
    public function remove($type, $id) {
        switch ($type) {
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

    public function getSections() { return $this->sections; }
    public function getControls() { return $this->controls; }
    public function getPanels()   { return $this->panels; }
    public function getSettings() { return $this->settings; }
    public function getAllData()   { return $this->data; }

    /**
     * Save settings to XML
     */
  public function save() {
    try {
        $xml = new SimpleXMLElement(
            '<?xml version="1.0" encoding="UTF-8"?><settings></settings>'
        );

        foreach ($this->data as $key => $value) {
            $setting = $xml->addChild('setting');
            $setting->addChild('id', htmlspecialchars($key, ENT_XML1, 'UTF-8'));

            $valueNode = $setting->addChild('value');
            $domNode   = dom_import_simplexml($valueNode);
            $doc       = $domNode->ownerDocument;

            // CDATA zachowuje HTML dosłownie — nie escapuje <p>, <br> itp.
            $domNode->appendChild($doc->createCDATASection($value));
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput       = true;
        $dom->loadXML($xml->asXML());

        $dir = dirname(TC_SETTINGS_FILE);
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }

        return file_put_contents(TC_SETTINGS_FILE, $dom->saveXML()) !== false;

    } catch (Exception $e) {
        error_log('TC: Save error: ' . $e->getMessage());
        return false;
    }
}

    /**
     * Load settings from XML
     */
 private function loadSettings() {
    if (!file_exists(TC_SETTINGS_FILE)) return;

    try {
        $xml = simplexml_load_file(
            TC_SETTINGS_FILE,
            'SimpleXMLElement',
            LIBXML_NOCDATA   // rozpakuj CDATA automatycznie jako string
        );
        if ($xml === false) return;

        foreach ($xml->setting as $setting) {
            $id    = (string)$setting->id;
            $value = (string)$setting->value;
            if (!empty($id)) {
                $this->data[$id] = $value;
            }
        }

    } catch (Exception $e) {
        error_log('TC: Load error: ' . $e->getMessage());
    }
}

    /**
     * Sanitize value based on control type
     */
private function sanitize($value, $type) {
    switch ($type) {

        case 'tinymce':
        case 'wysiwyg':
        case 'editor':
            // Zwróć surowy HTML bez żadnych modyfikacji
            return $value;

        case 'textarea':
            // Zachowaj HTML i łamanie linii
            return $value;

        case 'email':
            return filter_var(trim($value), FILTER_SANITIZE_EMAIL);

        case 'url':
            return filter_var(trim($value), FILTER_SANITIZE_URL);

        case 'image':
        case 'media':
            return strip_tags(trim($value));

        case 'number':
        case 'range':
            return is_numeric($value) ? (string)floatval($value) : '0';

        case 'checkbox':
            return ($value === '1' || $value === true || $value === 1) ? '1' : '0';

        case 'color':
            $value = trim($value);
            return preg_match('/^#[a-f0-9]{3}([a-f0-9]{3})?$/i', $value) ? $value : '';

        case 'select':
        case 'dropdown':
        case 'radio':
            return strip_tags($value);

        case 'page':
            return preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $value);

        case 'text':
        default:
            return trim($value);
    }
}

    /**
     * Export / Import config
     */
    public function exportConfig() {
        return array(
            'panels'   => $this->panels,
            'sections' => $this->sections,
            'settings' => $this->settings,
            'controls' => $this->controls
        );
    }

    public function importConfig($config) {
        if (isset($config['panels']))   $this->panels   = $config['panels'];
        if (isset($config['sections'])) $this->sections = $config['sections'];
        if (isset($config['settings'])) $this->settings = $config['settings'];
        if (isset($config['controls'])) $this->controls = $config['controls'];
        return $this;
    }

    /**
     * Reset all settings to defaults
     */
    public function reset() {
        foreach ($this->settings as $id => $setting) {
            $this->data[$id] = $setting['default'] ?? '';
        }
        return $this->save();
    }
}
?>
