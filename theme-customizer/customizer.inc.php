<?php
/**
 * Theme Customizer - Main Page
 */

if (!defined('IN_GS')) { die('You cannot load this file directly!'); }

 

# Load theme configuration
exec_action('theme-customizer-init');
global $SITEURL;

# Load CSS and JS
echo '<link rel="stylesheet" href="' . $SITEURL.'plugins/'.'theme-customizer' . '/css/admin.css">';
echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">';
echo '<script src="' . $SITEURL.'plugins/'. 'theme-customizer' . '/js/admin.js"></script>';

$customizer = tc_get_customizer();
$panels = $customizer->getPanels();
$sections = $customizer->getSections();
$controls = $customizer->getControls();

// Get site URL properly
$site_url = '../';

// AJAX endpoint - dedicated file
$ajax_url = 'load.php?id=' . 'theme-customizer';

$nonce = get_nonce('tc_live_preview');

?>
<div class="tc-live-customizer">
    <!-- Left Sidebar Panel -->
    <div class="tc-sidebar-panel">
        <div class="tc-sidebar-header">
            <button type="button" class="tc-close-btn" onclick="history.back()">
                <i class="fa fa-arrow-left"></i>
            </button>
            <h2 class="tc-sidebar-title" style="color:white;margin-top:10px;margin-bottom:0px;">
                <i class="fa fa-paint-brush"></i> <?php i18n(TC_PLUGIN_ID . '/TITLE_CUSTOMIZER'); ?>
            </h2>
        </div>
        
        <?php if (empty($sections)): ?>
            <div class="tc-no-sections">
                <i class="fa fa-exclamation-circle"></i>
                <p><?php i18n(TC_PLUGIN_ID . '/MSG_NO_CUSTOMIZER'); ?></p>
            </div>
        <?php else: ?>
        
        <div class="tc-sidebar-content">
            <!-- Section Navigation -->
            <div class="tc-sections-nav">
                <?php 
                $sorted_sections = $sections;
                uasort($sorted_sections, function($a, $b) {
                    return ($a['priority'] ?? 10) - ($b['priority'] ?? 10);
                });
                
                foreach ($sorted_sections as $section_id => $section): 
                    $section_controls = array_filter($controls, function($c) use ($section_id) {
                        return ($c['section'] ?? '') === $section_id;
                    });
                    
                    if (empty($section_controls)) continue;
                ?>
                    <button type="button" class="tc-section-btn" data-section="<?php echo $section_id; ?>">
                        <span class="tc-section-btn-text"><?php echo htmlspecialchars($section['title']); ?></span>
                        <i class="fa fa-chevron-right"></i>
                    </button>
                <?php endforeach; ?>
            </div>
            
            <!-- Section Contents -->
            <div class="tc-sections-content">
                <?php 
                foreach ($sorted_sections as $section_id => $section): 
                    $section_controls = array_filter($controls, function($c) use ($section_id) {
                        return ($c['section'] ?? '') === $section_id;
                    });
                    
                    if (empty($section_controls)) continue;
                    
                    uasort($section_controls, function($a, $b) {
                        return ($a['priority'] ?? 10) - ($b['priority'] ?? 10);
                    });
                ?>
                    <div class="tc-section-panel" id="section-panel-<?php echo $section_id; ?>">
                        <div class="tc-section-panel-header">
                            <button type="button" class="tc-back-btn" data-back>
                                <i class="fa fa-arrow-left"></i>
                            </button>
                            <h3><?php echo htmlspecialchars($section['title']); ?></h3>
                        </div>
                        
                        <?php if (!empty($section['description'])): ?>
                            <p class="tc-section-description"><?php echo htmlspecialchars($section['description']); ?></p>
                        <?php endif; ?>
                        
                        <div class="tc-controls-list">
                            <?php foreach ($section_controls as $control_id => $control): ?>
                                <?php tc_render_control_live($control_id, $control); ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="tc-sidebar-footer">
            <div class="tc-unsaved-notice" id="tc-unsaved-notice">
                <i class="fa fa-exclamation-circle"></i>
                <span><?php i18n(TC_PLUGIN_ID . '/MSG_UNSAVED_CHANGES'); ?></span>
            </div>
            
            <div class="tc-footer-actions">
                <button type="button" class="tc-reset-all-btn" id="tc-reset-all-btn" title="<?php echo i18n_r(TC_PLUGIN_ID . '/BTN_RESET'); ?>">
                    <i class="fa fa-undo"></i> <?php i18n(TC_PLUGIN_ID . '/BTN_RESET'); ?>
                </button>
                <button type="button" class="tc-publish-btn" id="tc-publish-btn">
                    <i class="fa fa-check"></i> <?php i18n(TC_PLUGIN_ID . '/BTN_PUBLISH'); ?>
                </button>
            </div>
        </div>
        
        <?php endif; ?>
    </div>
    
    <!-- Preview Panel -->
    <div class="tc-preview-panel">
        <div class="tc-preview-header">
            <div class="tc-preview-actions">
                <div class="tc-device-switcher">
                    <button type="button" class="tc-device-btn active" data-device="desktop" title="Desktop">
                        <i class="fa fa-desktop"></i>
                    </button>
                    <button type="button" class="tc-device-btn" data-device="tablet" title="Tablet">
                        <i class="fa fa-tablet-alt"></i>
                    </button>
                    <button type="button" class="tc-device-btn" data-device="mobile" title="Mobile">
                        <i class="fa fa-mobile-alt"></i>
                    </button>
                </div>
            </div>
            
            <div class="tc-preview-url">
                <i class="fa fa-eye"></i>
                <span><?php i18n(TC_PLUGIN_ID . '/PREVIEW_LOADING'); ?></span>
            </div>
        </div>
        
        <div class="tc-preview-container">
            <div class="tc-preview-wrapper" id="tc-preview-wrapper">
                <iframe id="tc-preview-iframe" src="<?php echo $site_url; ?>?tc_preview=1" frameborder="0"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
var tcCustomizer = {
    ajaxUrl: '<?php echo $ajax_url; ?>',
    nonce: '<?php echo $nonce; ?>',
    siteUrl: '<?php echo $site_url; ?>',
    settings: <?php echo json_encode($customizer->getAllData()); ?>,
    hasChanges: false,
    // i18n strings for JavaScript
    i18n: {
        loading: '<?php echo i18n_r(TC_PLUGIN_ID . '/LOADING'); ?>',
        saveSuccess: '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_SAVE_SUCCESS'); ?>',
        saveError: '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_SAVE_ERROR'); ?>',
        resetConfirm: '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_RESET_CONFIRM'); ?>',
        unsavedChanges: '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_UNSAVED_CHANGES'); ?>',
        uploadSuccess: '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_UPLOAD_SUCCESS'); ?>',
        uploadError: '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_UPLOAD_ERROR'); ?>',
        invalidFile: '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_INVALID_FILE'); ?>',
        fileTooLarge: '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_FILE_TOO_LARGE'); ?>',
        previewError: '<?php echo i18n_r(TC_PLUGIN_ID . '/PREVIEW_ERROR'); ?>'
    }
};
console.log('tcCustomizer config:', tcCustomizer);
console.log('AJAX URL:', tcCustomizer.ajaxUrl);
</script>
