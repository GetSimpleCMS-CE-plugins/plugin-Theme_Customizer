<?php
/**
 * Theme Customizer - Main Page
 */

if (!defined('IN_GS')) { die('You cannot load this file directly!'); }

exec_action('theme-customizer-init');
global $SITEURL;

// CSS
echo '<link rel="stylesheet" href="' . $SITEURL . 'plugins/theme-customizer/css/admin.css?v=' . rand() . '">';
echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">';

// CKEditor wbudowany w GS - PRZED admin.js
echo '<script src="' . $SITEURL . 'admin/template/js/ckeditor/ckeditor.js"></script>';

$customizer = tc_get_customizer();
$panels     = $customizer->getPanels();
$sections   = $customizer->getSections();
$controls   = $customizer->getControls();

$site_url = '../';
$ajax_url = 'load.php?id=theme-customizer';
$nonce    = get_nonce('tc_live_preview');
?>

<div class="tc-live-customizer">

    <!-- ========== LEFT SIDEBAR ========== -->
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
                            <p class="tc-section-description">
                                <?php echo htmlspecialchars($section['description']); ?>
                            </p>
                        <?php endif; ?>

                        <div class="tc-controls-list">
                            <?php foreach ($section_controls as $control_id => $control): ?>
                                <?php tc_render_control_live($control_id, $control); ?>
                            <?php endforeach; ?>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>

        </div><!-- /.tc-sidebar-content -->

        <div class="tc-sidebar-footer">
            <div class="tc-unsaved-notice" id="tc-unsaved-notice">
                <i class="fa fa-exclamation-circle"></i>
                <span><?php i18n(TC_PLUGIN_ID . '/MSG_UNSAVED_CHANGES'); ?></span>
            </div>
            <div class="tc-footer-actions">
                <button type="button" class="tc-reset-all-btn" id="tc-reset-all-btn"
                        title="<?php echo i18n_r(TC_PLUGIN_ID . '/BTN_RESET'); ?>">
                    <i class="fa fa-undo"></i> <?php i18n(TC_PLUGIN_ID . '/BTN_RESET'); ?>
                </button>
                <button type="button" class="tc-publish-btn" id="tc-publish-btn">
                    <i class="fa fa-check"></i> <?php i18n(TC_PLUGIN_ID . '/BTN_PUBLISH'); ?>
                </button>
            </div>
        </div>

        <?php endif; ?>
    </div><!-- /.tc-sidebar-panel -->

    <!-- ========== PREVIEW PANEL ========== -->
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

                <div class="tc-page-selector-wrap">
                    <select id="tc-page-selector" class="tc-page-selector">
                        <option value="<?php echo $site_url; ?>?tc_preview=1">
                            — <?php echo i18n_r(TC_PLUGIN_ID . '/PAGE_HOME') ?: 'Strona główna'; ?> —
                        </option>
                        <?php
                        global $pagesArray;
                        if (empty($pagesArray)) get_available_pages();
                        if (!empty($pagesArray)):
                            foreach ($pagesArray as $page):
                                if (($page['private'] ?? '0') == '1') continue;
                                $preview_url = $site_url . $page['url'] . '/?tc_preview=1';
                        ?>
                        <option value="<?php echo htmlspecialchars($preview_url); ?>">
                            <?php echo htmlspecialchars($page['title']); ?>
                        </option>
                        <?php
                            endforeach;
                        endif;
                        ?>
                    </select>
                </div>
            </div>

            <div class="tc-preview-url">
                <i class="fa fa-eye"></i>
                <span id="tc-preview-url-text"><?php i18n(TC_PLUGIN_ID . '/PREVIEW_LOADING'); ?></span>
            </div>
        </div>

        <div class="tc-preview-container">
            <div class="tc-preview-wrapper" id="tc-preview-wrapper">
                <iframe id="tc-preview-iframe"
                        src="about:blank"
                        frameborder="0"></iframe>
            </div>
        </div>

    </div><!-- /.tc-preview-panel -->

</div><!-- /.tc-live-customizer -->

<!-- ========== MEDIA BROWSER MODAL ========== -->
<div id="tc-media-modal" class="tc-media-modal" style="display:none;">
    <div class="tc-media-modal-overlay"></div>
    <div class="tc-media-modal-dialog">

        <div class="tc-media-modal-header">
            <h3><i class="fa fa-images"></i> Select Image</h3>
            <button type="button" class="tc-media-modal-close" id="tc-media-modal-close">
                <i class="fa fa-times"></i>
            </button>
        </div>

        <div class="tc-media-modal-search">
            <input type="text" id="tc-media-search" placeholder="Search files..." class="tc-media-search-input">
        </div>

        <div class="tc-media-modal-body" id="tc-media-modal-body">
            <div class="tc-media-loading">
                <i class="fa fa-spinner fa-spin"></i> Loading...
            </div>
        </div>

        <div class="tc-media-modal-footer">
            <span class="tc-media-selected-name" id="tc-media-selected-name">No file selected</span>
            <div style="display:flex;gap:8px;">
                <button type="button" class="tc-media-cancel-btn" id="tc-media-cancel-btn">Cancel</button>
                <button type="button" class="tc-media-select-btn" id="tc-media-select-btn" disabled>
                    <i class="fa fa-check"></i> Select
                </button>
            </div>
        </div>

    </div>
</div>

<!-- ========== JS CONFIG ========== -->
<script>
var tcCustomizer = {
    ajaxUrl:    '<?php echo $ajax_url; ?>',
    nonce:      '<?php echo $nonce; ?>',
    siteUrl:    '<?php echo $site_url; ?>',
    settings:   <?php echo json_encode($customizer->getAllData()); ?>,
    hasChanges: false,
    i18n: {
        loading:        '<?php echo i18n_r(TC_PLUGIN_ID . '/LOADING'); ?>',
        saveSuccess:    '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_SAVE_SUCCESS'); ?>',
        saveError:      '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_SAVE_ERROR'); ?>',
        resetConfirm:   '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_RESET_CONFIRM'); ?>',
        unsavedChanges: '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_UNSAVED_CHANGES'); ?>',
        uploadSuccess:  '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_UPLOAD_SUCCESS'); ?>',
        uploadError:    '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_UPLOAD_ERROR'); ?>',
        invalidFile:    '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_INVALID_FILE'); ?>',
        fileTooLarge:   '<?php echo i18n_r(TC_PLUGIN_ID . '/MSG_FILE_TOO_LARGE'); ?>',
        previewError:   '<?php echo i18n_r(TC_PLUGIN_ID . '/PREVIEW_ERROR'); ?>'
    }
};
</script>

<?php
echo '<script src="' . $SITEURL . 'plugins/theme-customizer/js/admin.js"></script>';
?>

<!-- ========== CKEDITOR INIT ========== -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    if (typeof CKEDITOR === 'undefined') {
        console.error('CKEditor nie załadowany!');
        return;
    }

    CKEDITOR.editorConfig = function (config) {
        config.allowedContent    = true;
        config.fillEmptyBlocks   = false;
        config.basicEntities     = false;
        config.entities          = false;
        config.disallowedContent = false;
    };

    document.querySelectorAll('.tc-cke-editor').forEach(function (textarea) {
        var settingId  = textarea.getAttribute('data-setting-id');
        var editorName = textarea.id;

        if (CKEDITOR.instances[editorName]) return;

        <?php
        global $EDTOOL, $toolbar, $EDOPTIONS;
        if (isset($EDTOOL)) $EDTOOL = returnJsArray($EDTOOL);
        if (isset($toolbar)) $toolbar = returnJsArray($toolbar);
        else if (isset($EDTOOL) && strpos(trim($EDTOOL), '[[') !== 0 && strpos(trim($EDTOOL), '[') === 0) { $EDTOOL = "[$EDTOOL]"; }
        if (isset($toolbar) && strpos(trim($toolbar), '[[') !== 0 && strpos($toolbar, '[') === 0) { $toolbar = "[$toolbar]"; }
        $gs_toolbar = isset($EDTOOL) ? "toolbar: " . trim($EDTOOL, ",") . "," : '';
        $options    = isset($EDOPTIONS) ? trim($EDOPTIONS, ",") . "," : '';
        ?>

        CKEDITOR.replace(editorName, {
            skin:    'getsimple',
            height:  200,
            forcePasteAsPlainText: false,
            defaultLanguage: 'en',
            tabSpaces: 10,
            filebrowserBrowseUrl:      'filebrowser.php?type=all',
            filebrowserImageBrowseUrl: 'filebrowser.php?type=images',
            filebrowserWindowWidth:    '730',
            filebrowserWindowHeight:   '500',
            <?php echo $gs_toolbar; ?>
            <?php echo $options; ?>
            on: {
                change: function (evt) {
                    var html = evt.editor.getData();
                    textarea.value = html;

                    if (typeof tcCustomizer !== 'undefined') {
                        tcCustomizer.settings[settingId] = html;
                    }
                    if (typeof window.tcCustomizerInstance !== 'undefined') {
                        window.tcCustomizerInstance.settings[settingId] = html;
                        window.tcCustomizerInstance.markAsChanged();
                        clearTimeout(textarea._ckeTimeout);
                        textarea._ckeTimeout = setTimeout(function () {
                            window.tcRefreshPreview();
                        }, 800);
                    }
                },
                instanceReady: function (evt) {
                    if (textarea.value) evt.editor.setData(textarea.value);
                }
            }
        });
    });

    // Sync CKEditor przed publishem
    var publishBtn = document.getElementById('tc-publish-btn');
    if (publishBtn) {
        publishBtn.addEventListener('click', function () {
            for (var name in CKEDITOR.instances) {
                if (!CKEDITOR.instances.hasOwnProperty(name)) continue;
                var editor = CKEDITOR.instances[name];
                var sid    = editor.element.$.getAttribute('data-setting-id');
                var html   = editor.getData();
                editor.updateElement();
                if (sid && typeof tcCustomizer !== 'undefined') {
                    tcCustomizer.settings[sid] = html;
                }
                if (sid && typeof window.tcCustomizerInstance !== 'undefined') {
                    window.tcCustomizerInstance.settings[sid] = html;
                }
            }
        }, true);
    }
});
</script>

<!-- ========== PREVIEW REFRESH via SESSION ========== -->
<script>
(function () {
    var pageSelector   = document.getElementById('tc-page-selector');
    var previewIframe  = document.getElementById('tc-preview-iframe');
    var previewUrlText = document.getElementById('tc-preview-url-text');
    var ajaxUrl        = '<?php echo $ajax_url; ?>';
    var previewLoaded  = false;

    function getCurrentPageUrl() {
        return pageSelector ? pageSelector.value : '<?php echo $site_url; ?>?tc_preview=1';
    }

    function syncCKEditors() {
        if (typeof CKEDITOR === 'undefined') return;
        for (var name in CKEDITOR.instances) {
            if (!CKEDITOR.instances.hasOwnProperty(name)) continue;
            var editor = CKEDITOR.instances[name];
            var sid    = editor.element.$.getAttribute('data-setting-id');
            if (!sid) continue;
            var html = editor.getData();
            if (typeof tcCustomizer !== 'undefined') tcCustomizer.settings[sid] = html;
            if (typeof window.tcCustomizerInstance !== 'undefined') window.tcCustomizerInstance.settings[sid] = html;
        }
    }

    // FIX: wysyła ustawienia do sesji PHP, potem ładuje iframe
    window.tcRefreshPreview = function () {
        syncCKEditors();

        var settings = {};
        if (typeof window.tcCustomizerInstance !== 'undefined') {
            settings = window.tcCustomizerInstance.settings;
        } else if (typeof tcCustomizer !== 'undefined') {
            settings = tcCustomizer.settings;
        }

        var formData = new FormData();
        formData.append('tc_preview_store', '1');
        for (var key in settings) {
            if (settings.hasOwnProperty(key)) {
                formData.append('settings[' + key + ']', settings[key]);
            }
        }

        fetch(ajaxUrl, { method: 'POST', body: formData })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) {
                    console.warn('TC Preview store failed:', data);
                    return;
                }
                var url = getCurrentPageUrl();
                url += (url.indexOf('?') !== -1 ? '&' : '?') + '_t=' + Date.now();
                previewIframe.src = url;
                previewLoaded = true;
            })
            .catch(function (err) {
                console.error('TC Preview fetch error:', err);
            });
    };

    // Załaduj podgląd przy starcie
    window.tcRefreshPreview();

    // Zmiana strony w selectorze
    if (pageSelector) {
        pageSelector.addEventListener('change', function () {
            if (previewUrlText) {
                previewUrlText.textContent = this.options[this.selectedIndex].text;
            }
            window.tcRefreshPreview();
        });
    }

    // FIX: nadpisz applySettingToPreview z debounce
    function tryOverrideApply() {
        if (typeof window.tcCustomizerInstance !== 'undefined') {
            window.tcCustomizerInstance.applySettingToPreview = function (id, value) {
                clearTimeout(window._tcPreviewDebounce);
                window._tcPreviewDebounce = setTimeout(function () {
                    window.tcRefreshPreview();
                }, 600);
            };
        } else {
            setTimeout(tryOverrideApply, 200);
        }
    }
    tryOverrideApply();

})();
</script>