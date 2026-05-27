<?php
/**
 * Theme Customizer - Help Page
 */

if (!defined('IN_GS')) { die('You cannot load this file directly!'); }

global $thisfile;
global $SITEURL;
echo '<link rel="stylesheet" href="' . $SITEURL . 'plugins/' . $thisfile . '/css/admin.css">';
?>

<div class="tc-help-wrapper">
    <h2><?php i18n(TC_PLUGIN_ID . '/HELP_TITLE'); ?></h2>

    <!-- Quick Start -->
    <div class="tc-help-section">
        <h3><i class="fa fa-rocket"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_GETTING_STARTED'); ?></h3>
        <p><?php i18n(TC_PLUGIN_ID . '/HELP_INTRO'); ?></p>

        <div class="tc-help-steps">
            <div class="tc-help-step">
                <span class="tc-step-number">1</span>
                <div class="tc-step-content">
                    <h4><?php i18n(TC_PLUGIN_ID . '/HELP_STEP_1'); ?></h4>
                    <p><?php i18n(TC_PLUGIN_ID . '/HELP_STEP_1_DESC'); ?></p>
                </div>
            </div>
            <div class="tc-help-step">
                <span class="tc-step-number">2</span>
                <div class="tc-step-content">
                    <h4><?php i18n(TC_PLUGIN_ID . '/HELP_STEP_2'); ?></h4>
                    <p><?php i18n(TC_PLUGIN_ID . '/HELP_STEP_2_DESC'); ?></p>
                </div>
            </div>
            <div class="tc-help-step">
                <span class="tc-step-number">3</span>
                <div class="tc-step-content">
                    <h4><?php i18n(TC_PLUGIN_ID . '/HELP_STEP_3'); ?></h4>
                    <p><?php i18n(TC_PLUGIN_ID . '/HELP_STEP_3_DESC'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Basic Example -->
    <div class="tc-help-section">
        <h3><i class="fa fa-code"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_BASIC_EXAMPLE'); ?></h3>
        <p><?php i18n(TC_PLUGIN_ID . '/HELP_BASIC_EXAMPLE_DESC'); ?></p>

        <pre><code>&lt;?php
/**
 * Theme Customizer Configuration
 * File: /theme/your-theme/customizer.php
 */

# Get customizer instance
$tc = tc_get_customizer();

# Add a section
$tc-&gt;addSection('colors', array(
    'title'       =&gt; 'Colors',
    'description' =&gt; 'Customize your color scheme',
    'priority'    =&gt; 10
));

# Add a setting
$tc-&gt;addSetting('primary_color', array(
    'default' =&gt; '#2271b1'
));

# Add a control
$tc-&gt;addControl('primary_color', array(
    'label'       =&gt; 'Primary Color',
    'description' =&gt; 'Main brand color',
    'section'     =&gt; 'colors',
    'type'        =&gt; 'color',
    'priority'    =&gt; 10
));
?&gt;</code></pre>
    </div>

    <!-- Using in Template -->
    <div class="tc-help-section">
        <h3><i class="fa fa-file-code"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_TEMPLATE_USAGE'); ?></h3>
        <p><?php i18n(TC_PLUGIN_ID . '/HELP_TEMPLATE_USAGE_DESC'); ?></p>

        <pre><code>&lt;!DOCTYPE html&gt;
&lt;html&gt;
&lt;head&gt;
    &lt;style&gt;
        :root {
            --primary-color: &lt;?php echo tc_get_option('primary_color', '#2271b1'); ?&gt;;
        }
        body {
            font-family: &lt;?php echo tc_get_option('body_font', 'Arial'); ?&gt;;
            font-size: &lt;?php echo tc_get_option('font_size', '16'); ?&gt;px;
        }
        a { color: var(--primary-color); }
    &lt;/style&gt;
&lt;/head&gt;
&lt;body&gt;
    &lt;?php if (tc_get_option('show_logo', '1') == '1'): ?&gt;
        &lt;img src="&lt;?php echo tc_get_option('site_logo'); ?&gt;" alt="Logo"&gt;
    &lt;?php endif; ?&gt;

    &lt;!-- Render rich text / HTML from editor control --&gt;
    &lt;div class="hero-text"&gt;
        &lt;?php echo tc_get_option('hero_text', ''); ?&gt;
    &lt;/div&gt;
&lt;/body&gt;
&lt;/html&gt;</code></pre>
    </div>

    <!-- API Reference -->
    <div class="tc-help-section">
        <h3><i class="fa fa-book"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_API_DOCS'); ?></h3>

        <h4><?php i18n(TC_PLUGIN_ID . '/HELP_API_FUNCTIONS'); ?></h4>
        <table class="tc-api-table">
            <thead>
                <tr>
                    <th><?php i18n(TC_PLUGIN_ID . '/HELP_FUNCTION'); ?></th>
                    <th><?php i18n(TC_PLUGIN_ID . '/HELP_DESCRIPTION'); ?></th>
                    <th><?php i18n(TC_PLUGIN_ID . '/HELP_API_EXAMPLE'); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>tc_get_customizer()</code></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_FUNC_GET_CUSTOMIZER'); ?></td>
                    <td><code>$tc = tc_get_customizer();</code></td>
                </tr>
                <tr>
                    <td><code>$tc-&gt;addSection()</code></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_FUNC_ADD_SECTION'); ?></td>
                    <td><code>$tc-&gt;addSection('id', array(...))</code></td>
                </tr>
                <tr>
                    <td><code>$tc-&gt;addSetting()</code></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_FUNC_ADD_SETTING'); ?></td>
                    <td><code>$tc-&gt;addSetting('id', array(...))</code></td>
                </tr>
                <tr>
                    <td><code>$tc-&gt;addControl()</code></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_FUNC_ADD_CONTROL'); ?></td>
                    <td><code>$tc-&gt;addControl('id', array(...))</code></td>
                </tr>
                <tr>
                    <td><code>tc_get_option()</code></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_FUNC_GET_OPTION'); ?></td>
                    <td><code>tc_get_option('id', 'default')</code></td>
                </tr>
                <tr>
                    <td><code>$tc-&gt;addPanel()</code></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_FUNC_ADD_PANEL'); ?></td>
                    <td><code>$tc-&gt;addPanel('id', array(...))</code></td>
                </tr>
                <tr>
                    <td><code>$tc-&gt;remove()</code></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_FUNC_REMOVE'); ?></td>
                    <td><code>$tc-&gt;remove('setting', 'id')</code></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Control Types -->
    <div class="tc-help-section">
        <h3><i class="fa fa-sliders-h"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_CONTROL_TYPES'); ?></h3>

        <div class="tc-control-types">

            <div class="tc-control-type-card">
                <h4>text</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_TEXT'); ?></p>
                <pre><code>'type' =&gt; 'text'</code></pre>
            </div>

            <div class="tc-control-type-card">
                <h4>textarea</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_TEXTAREA'); ?></p>
                <pre><code>'type' =&gt; 'textarea'</code></pre>
            </div>

            <!-- ── NEW: tinymce / editor ─────────────────────────── -->
            <div class="tc-control-type-card tc-control-type-card--new">
                <h4>Quill <span class="tc-badge">Rich Text</span></h4>
                <p>Visual HTML editor (Quill). Supports bold, italic, lists, links and headings. Output is raw HTML — use <code>echo</code> directly in template.</p>
                <pre><code>'type' =&gt; 'tinymce'
// aliases: 'wysiwyg', 'editor'</code></pre>
            </div>
            <!-- ───────────────────────────────────────────────────── -->

            <div class="tc-control-type-card">
                <h4>email</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_EMAIL'); ?></p>
                <pre><code>'type' =&gt; 'email'</code></pre>
            </div>

            <div class="tc-control-type-card">
                <h4>url</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_URL'); ?></p>
                <pre><code>'type' =&gt; 'url'</code></pre>
            </div>

            <div class="tc-control-type-card">
                <h4>number</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_NUMBER'); ?></p>
                <pre><code>'type' =&gt; 'number'</code></pre>
            </div>

            <div class="tc-control-type-card">
                <h4>checkbox</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_CHECKBOX'); ?></p>
                <pre><code>'type' =&gt; 'checkbox'</code></pre>
            </div>

            <div class="tc-control-type-card">
                <h4>radio</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_RADIO'); ?></p>
                <pre><code>'type' =&gt; 'radio',
'choices' =&gt; array(
    'left'  =&gt; 'Left',
    'right' =&gt; 'Right'
)</code></pre>
            </div>

            <div class="tc-control-type-card">
                <h4>select</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_SELECT'); ?></p>
                <pre><code>'type' =&gt; 'select',
'choices' =&gt; array(...)</code></pre>
            </div>

            <div class="tc-control-type-card">
                <h4>color</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_COLOR'); ?></p>
                <pre><code>'type' =&gt; 'color'</code></pre>
            </div>

            <div class="tc-control-type-card">
                <h4>range</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_RANGE'); ?></p>
                <pre><code>'type' =&gt; 'range',
'input_attrs' =&gt; array(
    'min'  =&gt; '0',
    'max'  =&gt; '100',
    'step' =&gt; '1'
)</code></pre>
            </div>

            <div class="tc-control-type-card">
                <h4>image</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_IMAGE'); ?></p>
                <pre><code>'type' =&gt; 'image'
// Buttons: Browse + Upload</code></pre>
            </div>

            <div class="tc-control-type-card">
                <h4>page</h4>
                <p><?php i18n(TC_PLUGIN_ID . '/CONTROL_TYPE_PAGE'); ?></p>
                <pre><code>'type' =&gt; 'page'</code></pre>
            </div>

        </div>
    </div>

    <!-- Dropdown/Select Example -->
    <div class="tc-help-section">
        <h3><i class="fa fa-list"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_DROPDOWN_TITLE'); ?></h3>
        <p><?php i18n(TC_PLUGIN_ID . '/HELP_DROPDOWN_DESC'); ?></p>

        <h4><?php i18n(TC_PLUGIN_ID . '/HELP_DROPDOWN_BASIC'); ?></h4>
        <pre><code>&lt;?php
$tc-&gt;addSetting('header_layout', array('default' =&gt; 'left'));

$tc-&gt;addControl('header_layout', array(
    'label'       =&gt; 'Header Layout',
    'description' =&gt; 'Choose header alignment',
    'section'     =&gt; 'layout',
    'type'        =&gt; 'select',
    'choices'     =&gt; array(
        'left'   =&gt; 'Left Aligned',
        'center' =&gt; 'Center Aligned',
        'right'  =&gt; 'Right Aligned'
    )
));
?&gt;</code></pre>

        <h4><?php i18n(TC_PLUGIN_ID . '/HELP_TEMPLATE_USAGE'); ?></h4>
        <pre><code>&lt;header class="site-header header-&lt;?php echo tc_get_option('header_layout', 'left'); ?&gt;"&gt;
    &lt;!-- Header content --&gt;
&lt;/header&gt;</code></pre>

        <div class="tc-tips">
            <div class="tc-tip"><strong><?php i18n(TC_PLUGIN_ID . '/HELP_TIP_DROPDOWN_KEYS'); ?></strong></div>
            <div class="tc-tip"><strong><?php i18n(TC_PLUGIN_ID . '/HELP_TIP_DEFAULT_VALUE'); ?></strong></div>
            <div class="tc-tip"><strong><?php i18n(TC_PLUGIN_ID . '/HELP_TIP_LIVE_PREVIEW'); ?></strong></div>
        </div>
    </div>

    <!-- Rich Text / Editor Example -->
    <div class="tc-help-section">
        <h3><i class="fa fa-align-left"></i> Rich Text Editor (tinymce)</h3>
        <p>Use the <code>tinymce</code> control type to let theme editors write formatted HTML content directly from the customizer.</p>

        <h4>customizer.php</h4>
        <pre><code>&lt;?php
$tc-&gt;addSetting('hero_text', array(
    'default' =&gt; '&lt;p&gt;Welcome to our site!&lt;/p&gt;'
));

$tc-&gt;addControl('hero_text', array(
    'label'   =&gt; 'Hero Text',
    'section' =&gt; 'hero',
    'type'    =&gt; 'tinymce'
));
?&gt;</code></pre>

        <h4>template.php — output</h4>
        <pre><code>&lt;div class="hero-text"&gt;
    &lt;?php echo tc_get_option('hero_text', ''); ?&gt;
&lt;/div&gt;</code></pre>

        <div class="tc-tips">
            <div class="tc-tip">
                <strong>⚠️ Never use <code>htmlspecialchars()</code></strong> on the output of a <code>tinymce</code> setting — it stores raw HTML that must be echoed directly.
            </div>
            <div class="tc-tip">
                <strong>Aliases:</strong> <code>'type' =&gt; 'wysiwyg'</code> and <code>'type' =&gt; 'editor'</code> work identically.
            </div>
        </div>
    </div>

    <!-- Image Control Example -->
    <div class="tc-help-section">
        <h3><i class="fa fa-image"></i> Image Control</h3>
        <p>The <code>image</code> control provides two ways to pick an image: <strong>Browse</strong> from existing uploads, or <strong>Upload</strong> a new file.</p>

        <h4>customizer.php</h4>
        <pre><code>&lt;?php
$tc-&gt;addSetting('site_logo', array(
    'default' =&gt; '../data/uploads/logo.png'
));

$tc-&gt;addControl('site_logo', array(
    'label'   =&gt; 'Site Logo',
    'section' =&gt; 'header',
    'type'    =&gt; 'image'
));
?&gt;</code></pre>

        <h4>template.php</h4>
        <pre><code>&lt;?php $logo = tc_get_option('site_logo'); ?&gt;
&lt;?php if ($logo): ?&gt;
    &lt;img src="&lt;?php echo htmlspecialchars($logo); ?&gt;" alt="Logo"&gt;
&lt;?php endif; ?&gt;</code></pre>

        <div class="tc-tips">
            <div class="tc-tip">
                <strong>Uploaded files</strong> are stored in <code>data/uploads/</code>. The Browse button lists all images already in that folder.
            </div>
            <div class="tc-tip">
                <strong>Max upload size:</strong> 5 MB. Allowed types: JPG, PNG, GIF, WebP, SVG.
            </div>
        </div>
    </div>

    <!-- Advanced Example -->
    <div class="tc-help-section">
        <h3><i class="fa fa-graduation-cap"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_ADVANCED_EXAMPLE'); ?></h3>
        <p><?php i18n(TC_PLUGIN_ID . '/HELP_ADVANCED_EXAMPLE_DESC'); ?></p>

        <pre><code>&lt;?php
$tc = tc_get_customizer();

# Create Panel
$tc-&gt;addPanel('site_design', array(
    'title'    =&gt; 'Site Design',
    'priority' =&gt; 10
));

# Add Section to Panel
$tc-&gt;addSection('typography', array(
    'title'    =&gt; 'Typography',
    'panel'    =&gt; 'site_design',
    'priority' =&gt; 20
));

# Font Family
$tc-&gt;addSetting('body_font', array('default' =&gt; 'Arial, sans-serif'));
$tc-&gt;addControl('body_font', array(
    'label'   =&gt; 'Body Font',
    'section' =&gt; 'typography',
    'type'    =&gt; 'select',
    'choices' =&gt; array(
        'Arial, sans-serif'     =&gt; 'Arial',
        'Georgia, serif'        =&gt; 'Georgia',
        'Helvetica, sans-serif' =&gt; 'Helvetica'
    )
));

# Font Size
$tc-&gt;addSetting('font_size', array('default' =&gt; '16'));
$tc-&gt;addControl('font_size', array(
    'label'       =&gt; 'Font Size (px)',
    'section'     =&gt; 'typography',
    'type'        =&gt; 'range',
    'input_attrs' =&gt; array('min' =&gt; '12', 'max' =&gt; '24', 'step' =&gt; '1')
));
?&gt;</code></pre>
    </div>

    <!-- Page Selector -->
    <div class="tc-help-section">
        <h3><i class="fa fa-link"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_PAGE_SELECTOR'); ?></h3>
        <p><?php i18n(TC_PLUGIN_ID . '/HELP_PAGE_SELECTOR_DESC'); ?></p>

        <pre><code>&lt;?php
$tc-&gt;addSetting('hero_link_page', array('default' =&gt; ''));
$tc-&gt;addControl('hero_link_page', array(
    'label'   =&gt; 'Hero Button Link',
    'section' =&gt; 'hero',
    'type'    =&gt; 'page'
));
?&gt;</code></pre>

        <p><?php i18n(TC_PLUGIN_ID . '/HELP_TEMPLATE_USAGE'); ?>:</p>
        <pre><code>&lt;?php
$hero_page = tc_get_option('hero_link_page');
if ($hero_page) {
    $page_url = find_url($hero_page, '');
    echo '&lt;a href="' . $page_url . '" class="btn"&gt;Learn More&lt;/a&gt;';
}
?&gt;</code></pre>
    </div>

    <!-- Tips & Tricks -->
    <div class="tc-help-section">
        <h3><i class="fa fa-lightbulb"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_TIPS_TRICKS'); ?></h3>

        <div class="tc-tips">
            <div class="tc-tip"><strong><?php i18n(TC_PLUGIN_ID . '/HELP_TIP_1'); ?></strong></div>
            <div class="tc-tip"><strong><?php i18n(TC_PLUGIN_ID . '/HELP_TIP_2'); ?></strong></div>
            <div class="tc-tip"><strong><?php i18n(TC_PLUGIN_ID . '/HELP_TIP_3'); ?></strong></div>
            <div class="tc-tip"><strong><?php i18n(TC_PLUGIN_ID . '/HELP_TIP_4'); ?></strong></div>
            <div class="tc-tip"><strong><?php i18n(TC_PLUGIN_ID . '/HELP_TIP_5'); ?></strong></div>
            <div class="tc-tip"><strong><?php i18n(TC_PLUGIN_ID . '/HELP_TIP_6'); ?></strong></div>
        </div>
    </div>

    <!-- Troubleshooting -->
    <div class="tc-help-section">
        <h3><i class="fa fa-wrench"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_TROUBLESHOOTING'); ?></h3>

        <table class="tc-troubleshooting">
            <thead>
                <tr>
                    <th><?php i18n(TC_PLUGIN_ID . '/HELP_PROBLEM'); ?></th>
                    <th><?php i18n(TC_PLUGIN_ID . '/HELP_SOLUTION'); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_PROB_1'); ?></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_SOL_1'); ?></td>
                </tr>
                <tr>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_PROB_2'); ?></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_SOL_2'); ?></td>
                </tr>
                <tr>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_PROB_3'); ?></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_SOL_3'); ?></td>
                </tr>
                <tr>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_PROB_4'); ?></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_SOL_4'); ?></td>
                </tr>
                <tr>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_PROB_5'); ?></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_SOL_5'); ?></td>
                </tr>
                <tr>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_PROB_6'); ?></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_SOL_6'); ?></td>
                </tr>
                <tr>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_PROB_7'); ?></td>
                    <td><?php i18n(TC_PLUGIN_ID . '/HELP_SOL_7'); ?></td>
                </tr>
                <!-- NEW rows for new features -->
                <tr>
                    <td>Rich text (tinymce) shows raw HTML tags on frontend</td>
                    <td>Use <code>echo tc_get_option('id')</code> — do NOT wrap in <code>htmlspecialchars()</code>. The value is already sanitized HTML.</td>
                </tr>
                <tr>
                    <td>Browse button shows empty media library</td>
                    <td>Upload at least one image via <em>Files → Upload</em> in GetSimple admin, or use the Upload button in the image control first.</td>
                </tr>
                <tr>
                    <td>Image upload returns non-JSON error</td>
                    <td>Check that <code>data/uploads/</code> is writable (<code>chmod 755</code>). PHP <code>upload_max_filesize</code> must be ≥ 5 MB.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Support -->
    <div class="tc-help-section tc-support-section">
        <h3><i class="fa fa-question-circle"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_NEED_HELP'); ?></h3>
        <p><?php i18n(TC_PLUGIN_ID . '/HELP_NEED_HELP_DESC'); ?></p>
        <ul>
            <li><i class="fa fa-check"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_SUPPORT_1'); ?></li>
            <li><i class="fa fa-check"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_SUPPORT_2'); ?></li>
            <li><i class="fa fa-check"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_SUPPORT_3'); ?></li>
            <li><i class="fa fa-check"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_SUPPORT_4'); ?></li>
            <li><i class="fa fa-check"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_SUPPORT_5'); ?></li>
            <li><i class="fa fa-check"></i> <?php i18n(TC_PLUGIN_ID . '/HELP_SUPPORT_6'); ?></li>
        </ul>
    </div>

    <div id="paypal" style="padding-top:10px">
        <style>
            .donateButton {
                box-shadow: inset 0px 1px 0px 0px #fff6af;
                background: linear-gradient(to bottom, #ffec64 5%, #ffab23 100%);
                background-color: #ffec64;
                border-radius: 6px;
                border: 1px solid #ffaa22;
                display: inline-block;
                cursor: pointer;
                color: #333333;
                font-family: Arial;
                font-size: 15px;
                font-weight: bold;
                padding: 6px 24px;
                text-decoration: none;
                text-shadow: 0px 1px 0px #ffee66;
            }
            .donateButton:hover {
                background: linear-gradient(to bottom, #ffab23 5%, #ffec64 100%);
                background-color: #ffab23;
            }
            .donateButton:active { position: relative; top: 1px; }
        </style>
        <p>
            <a href="https://ko-fi.com/multicolorplugins" target="_blank" class="donateButton">
                Buy me Coffee
                <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="24" height="24" viewBox="0 0 24 24"><path fill="currentColor" fill-opacity="0" d="M17 14v4c0 1.66 -1.34 3 -3 3h-6c-1.66 0 -3 -1.34 -3 -3v-4Z"><animate fill="freeze" attributeName="fill-opacity" begin="0.8s" dur="0.5s" values="0;1"></animate></path><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"><path stroke-dasharray="48" stroke-dashoffset="48" d="M17 9v9c0 1.66 -1.34 3 -3 3h-6c-1.66 0 -3 -1.34 -3 -3v-9Z"><animate fill="freeze" attributeName="stroke-dashoffset" dur="0.6s" values="48;0"></animate></path><path stroke-dasharray="14" stroke-dashoffset="14" d="M17 9h3c0.55 0 1 0.45 1 1v3c0 0.55 -0.45 1 -1 1h-3"><animate fill="freeze" attributeName="stroke-dashoffset" begin="0.6s" dur="0.2s" values="14;0"></animate></path><mask id="lineMdCoffeeHalfEmptyFilledLoop0"><path stroke="#fff" d="M8 0c0 2-2 2-2 4s2 2 2 4-2 2-2 4 2 2 2 4M12 0c0 2-2 2-2 4s2 2 2 4-2 2-2 4 2 2 2 4M16 0c0 2-2 2-2 4s2 2 2 4-2 2-2 4 2 2 2 4"><animateMotion calcMode="linear" dur="3s" path="M0 0v-8" repeatCount="indefinite"></animateMotion></path></mask><rect width="24" height="0" y="7" fill="currentColor" mask="url(#lineMdCoffeeHalfEmptyFilledLoop0)"><animate fill="freeze" attributeName="y" begin="0.8s" dur="0.6s" values="7;2"></animate><animate fill="freeze" attributeName="height" begin="0.8s" dur="0.6s" values="0;5"></animate></rect></g></svg>
            </a>
        </p>
    </div>

</div>

<style>
    .tc-help-wrapper {
        max-width: 1200px;
        margin: 20px auto;
        padding: 20px;
    }

    .tc-help-wrapper h2 { font-size: 32px; margin-bottom: 30px; color: #333; }

    .tc-help-section {
        background: #fff;
        padding: 30px;
        margin-bottom: 30px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .tc-help-section h3 {
        font-size: 24px;
        margin-bottom: 20px;
        color: #667eea;
        border-bottom: 2px solid #667eea;
        padding-bottom: 10px;
    }

    .tc-help-section h3 i  { margin-right: 10px; }
    .tc-help-section h4    { font-size: 18px; margin: 20px 0 10px; color: #333; }
    .tc-help-section p     { line-height: 1.6; color: #666; }

    .tc-help-section code {
        background: #f5f5f5;
        padding: 2px 6px;
        border-radius: 3px;
        font-family: 'Courier New', monospace;
        color: #d63384;
        font-size: 14px;
    }

    .tc-help-section pre {
        background: #2d2d2d;
        color: #f8f8f2;
        padding: 20px;
        border-radius: 6px;
        overflow-x: auto;
        margin: 15px 0;
    }

    .tc-help-section pre code {
        background: transparent;
        color: #f8f8f2;
        padding: 0;
        font-size: 14px;
        line-height: 1.6;
    }

    .tc-help-steps       { display: flex; flex-direction: column; gap: 20px; margin-top: 20px; }
    .tc-help-step        { display: flex; gap: 20px; align-items: flex-start; }

    .tc-step-number {
        width: 40px; height: 40px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: #fff;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-weight: bold; font-size: 18px; flex-shrink: 0;
    }

    .tc-step-content h4 { margin: 0 0 8px 0; }
    .tc-step-content p  { margin: 0; }

    .tc-api-table, .tc-troubleshooting {
        width: 100%;
        border-collapse: collapse;
        margin: 20px 0;
    }

    .tc-api-table th, .tc-api-table td,
    .tc-troubleshooting th, .tc-troubleshooting td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }

    .tc-api-table th, .tc-troubleshooting th {
        background: #f8f9fa;
        font-weight: 600;
        color: #333;
    }

    .tc-api-table tr:hover,
    .tc-troubleshooting tr:hover { background: #f8f9fa; }

    .tc-troubleshooting td:first-child { font-weight: 500; color: #d63384; }

    /* Control type cards */
    .tc-control-types {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .tc-control-type-card {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 6px;
        border-left: 4px solid #667eea;
    }

    /* Highlight new cards */
    .tc-control-type-card--new {
        border-left-color: #764ba2;
        background: #f5f0ff;
    }

    .tc-control-type-card h4    { margin: 0 0 10px 0; color: #667eea; }
    .tc-control-type-card--new h4 { color: #764ba2; }
    .tc-control-type-card p     { margin: 0 0 10px 0; font-size: 14px; }
    .tc-control-type-card pre   { margin: 0; font-size: 12px; padding: 10px; }

    /* Badge */
    .tc-badge {
        display: inline-block;
        font-size: 10px;
        font-weight: 700;
        background: #764ba2;
        color: #fff;
        border-radius: 10px;
        padding: 2px 8px;
        vertical-align: middle;
        margin-left: 6px;
        letter-spacing: 0.4px;
    }

    .tc-tips                { display: flex; flex-direction: column; gap: 15px; }
    .tc-tip                 { padding: 15px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 4px; line-height: 1.6; }
    .tc-tip strong          { color: #856404; }

    .tc-support-section     { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; }
    .tc-support-section h3  { color: #fff; border-color: rgba(255,255,255,0.3); }
    .tc-support-section p,
    .tc-support-section ul  { color: rgba(255,255,255,0.9); }
    .tc-support-section li  { margin: 8px 0; }
    .tc-support-section i.fa-check { color: #90EE90; margin-right: 8px; }

    @media (max-width: 768px) {
        .tc-control-types  { grid-template-columns: 1fr; }
        .tc-help-wrapper   { padding: 10px; }
        .tc-help-section   { padding: 20px; }
    }
</style>
