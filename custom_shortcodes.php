<?php

if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

$thisfile = basename(__FILE__, '.php');
$custom_shortcodes_data = GSDATAOTHERPATH . 'customshortcodes/';

// Load translations
i18n_merge('custom_shortcodes') || i18n_merge('custom_shortcodes', 'en_US');

register_plugin(
    $thisfile,
    i18n_r('custom_shortcodes/PLUGIN_TITLE'),
    '1.0',
    'multicolor',
    'https://getsimple-ce.ovh/',
    i18n_r('custom_shortcodes/PLUGIN_DESC'),
    'plugins',
    'custom_shortcodes_admin'
);

if (!file_exists($custom_shortcodes_data)) {
    mkdir($custom_shortcodes_data, 0755, true);
}

add_action('plugins-sidebar', 'createSideMenu', array($thisfile, i18n_r('custom_shortcodes/PLUGIN_TITLE')));
add_filter('content', 'custom_shortcodes_process');

function custom_shortcodes_process($content) {
    global $custom_shortcodes_data;
    $shortcodes = custom_shortcodes_load_all();

    if (empty($shortcodes)) {
        return $content;
    }

    foreach ($shortcodes as $name => $data) {
        $pattern = '/\[' . preg_quote($name, '/') . '([^\]]*)\]/';
        $content = preg_replace_callback($pattern, function($matches) use ($data) {
            return custom_shortcodes_render($matches, $data);
        }, $content);
    }

    return $content;
}

function custom_shortcodes_render($matches, $shortcode_data) {
    $attributes = array();

    if (!empty($matches[1])) {
        // Improved regex - supports double quotes, single quotes, and no quotes
$pattern = '/([\w-]+)\s*=\s*"([^"]*)"|(\w+)\s*=\s*\'([^\']*)\'|(\w+)\s*=\s*([^\s\'"]+)/';
        preg_match_all($pattern, $matches[1], $attr_matches, PREG_SET_ORDER);

        foreach ($attr_matches as $attr) {
            if (!empty($attr[1])) {
                // Double quotes
                $attributes[$attr[1]] = $attr[2];
            } elseif (!empty($attr[3])) {
                // Single quotes
                $attributes[$attr[3]] = $attr[4];
            } elseif (!empty($attr[5])) {
                // No quotes
                $attributes[$attr[5]] = $attr[6];
            }
        }
    }

    $html = $shortcode_data['html'];
    foreach ($attributes as $key => $value) {
        $html = str_replace('{' . $key . '}', htmlspecialchars($value, ENT_QUOTES, 'UTF-8'), $html);
    }

    return $html;
}

function custom_shortcodes_load_all() {
    global $custom_shortcodes_data;
    $shortcodes = array();

    if (!file_exists($custom_shortcodes_data)) {
        return $shortcodes;
    }

    $files = glob($custom_shortcodes_data . '*.json');
    foreach ($files as $file) {
        $data = json_decode(file_get_contents($file), true);
        if ($data && isset($data['name'])) {
            $shortcodes[$data['name']] = $data;
        }
    }

    return $shortcodes;
}

function custom_shortcodes_save($name, $html, $description = '') {
    global $custom_shortcodes_data;

    $data = array(
        'name' => $name,
        'html' => $html,
        'description' => $description,
        'created' => time()
    );

    $filename = $custom_shortcodes_data . sanitize_file_name($name) . '.json';
    return file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
}

function custom_shortcodes_delete($name) {
    global $custom_shortcodes_data;
    $filename = $custom_shortcodes_data . sanitize_file_name($name) . '.json';

    if (file_exists($filename)) {
        return unlink($filename);
    }
    return false;
}

function sanitize_file_name($name) {
    return preg_replace('/[^a-z0-9_-]/i', '_', $name);
}

function extract_parameters_from_html($html) {
    preg_match_all('/\{(\w+)\}/', $html, $matches);
    return array_unique($matches[1]);
}

function custom_shortcodes_admin() {
    global $custom_shortcodes_data;

    if (isset($_POST['save_shortcode'])) {
        $name = trim($_POST['shortcode_name']);
        $html = $_POST['shortcode_html'];
        $description = trim($_POST['shortcode_description']);

        if (!empty($name) && !empty($html)) {
            custom_shortcodes_save($name, $html, $description);
            echo '<div class="alert success">' . i18n_r('custom_shortcodes/MSG_SUCCESS_SAVE') . '</div>';
        } else {
            echo '<div class="alert error">' . i18n_r('custom_shortcodes/MSG_ERROR_REQUIRED') . '</div>';
        }
    }

    if (isset($_GET['delete'])) {
        custom_shortcodes_delete($_GET['delete']);
        echo '<div class="alert success">' . i18n_r('custom_shortcodes/MSG_SUCCESS_DELETE') . '</div>';
    }

    $shortcodes = custom_shortcodes_load_all();

    $edit_data = null;
    if (isset($_GET['edit'])) {
        $edit_name = $_GET['edit'];
        if (isset($shortcodes[$edit_name])) {
            $edit_data = $shortcodes[$edit_name];
        }
    }

    $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'manager';

    ?>
    <!-- Load CodeMirror from CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/monokai.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/xml/xml.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/javascript/javascript.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/css/css.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/htmlmixed/htmlmixed.min.js"></script>
    <!-- Addons - load xml-fold BEFORE matchtags -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/fold/xml-fold.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/closetag.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/matchtags.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/selection/active-line.min.js"></script>

    <style>
        * { box-sizing: border-box; }

        .sc-wrap {
            max-width: 1000px;
            margin: 20px auto;
            font-family: -apple-system, system-ui, sans-serif;
            color: #333;
            line-height: 1.5;
        }

        .sc-header {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #000;
        }

        .sc-header h2 {
            margin: 0 0 5px 0;
            font-size: 24px;
            font-weight: 600;
        }

        .sc-header p {
            margin: 0;
            color: #666;
            font-size: 14px;
        }

        .sc-tabs {
            display: flex;
            gap: 0;
            margin-bottom: 30px;
            border-bottom: 1px solid #ddd;
        }

        .sc-tabs a {
            padding: 12px 20px;
            text-decoration: none;
            color: #666;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
            font-size: 14px;
        }

        .sc-tabs a:hover {
            color: #000;
        }

        .sc-tabs a.active {
            color: #000;
            border-bottom-color: #000;
            font-weight: 500;
        }

        .alert {
            padding: 12px 16px;
            margin-bottom: 20px;
            border-left: 3px solid;
            background: #f9f9f9;
            font-size: 14px;
        }

        .alert.success {
            border-left-color: #00c853;
            background: #f1f8f4;
        }

        .alert.error {
            border-left-color: #d32f2f;
            background: #fef5f5;
        }

        .sc-form {
            background: #fff;
            border: 1px solid #ddd;
            padding: 30px;
            margin-bottom: 30px;
        }

        .sc-form h3 {
            margin: 0 0 20px 0;
            font-size: 18px;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            font-size: 14px;
        }

        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            font-size: 14px;
            font-family: inherit;
        }

        .form-group textarea {
            min-height: 180px;
            font-family: 'Consolas', 'Monaco', monospace;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #000;
        }

        .form-group input:read-only {
            background: #f5f5f5;
            cursor: not-allowed;
        }

        .form-group small {
            display: block;
            margin-top: 4px;
            color: #666;
            font-size: 13px;
        }

        /* CodeMirror customization */
        .CodeMirror {
            border: 1px solid #ddd;
            height: auto;
            min-height: 250px;
            font-size: 14px;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        }

        .CodeMirror-scroll {
            min-height: 250px;
            max-height: 600px;
        }

        .btn {
            padding: 10px 20px;
            border: 1px solid #000;
            background: #000;
            color: #fff !important;
            font-size: 14px;
            text-decoration:none;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none !important;
            display: inline-block;
        }

        .btn:hover {
            background: #333;
        }

        .btn-secondary {
            background: #fff;
            color: #000;
        }

        .btn-secondary:hover {
            background: #f5f5f5;
        }

        .btn-delete {
            background: #d32f2f;;
            
            border-color: #d32f2f;
        }

        .btn-delete:hover {
            background: #d32f2f;
            color: #fff;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .sc-card {
            border: 1px solid #ddd;
            margin-bottom: 20px;
            background: #fff;
        }

        .sc-card-header {
            padding: 20px;
            border-bottom: 1px solid #ddd;
        }

        .sc-card-header h4 {
            margin: 0 0 5px 0;
            font-size: 16px;
            font-weight: 600;
        }

        .sc-card-header p {
            margin: 0;
            color: #666;
            font-size: 13px;
        }

        .sc-card-body {
            padding: 20px;
        }

        .sc-card-footer {
            padding: 15px 20px;
            border-top: 1px solid #ddd;
            background: #fafafa;
            display: flex;
            gap: 10px;
        }

        .code {
            background: #f5f5f5;
            padding: 12px;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 13px;
            overflow-x: auto;
            margin: 10px 0;
            border: 1px solid #e0e0e0;
        }

        .code-inline {
            background: #f5f5f5;
            padding: 2px 6px;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 13px;
            border: 1px solid #e0e0e0;
        }

        .param-badge {
            display: inline-block;
            background: #000;
            color: #fff;
            padding: 3px 8px;
            font-size: 11px;
            font-weight: 500;
            margin: 3px;
            font-family: 'Consolas', monospace;
        }

        .docs {
            background: #fff;
            border: 1px solid #ddd;
            padding: 40px;
        }

        .docs h2 {
            margin: 0 0 30px 0;
            font-size: 24px;
            font-weight: 600;
        }

        .docs h3 {
            margin: 30px 0 15px 0;
            font-size: 18px;
            font-weight: 600;
        }

        .docs p, .docs li {
            font-size: 14px;
            line-height: 1.7;
        }

        .info-box {
            background: #f9f9f9;
            border-left: 3px solid #000;
            padding: 15px;
            margin: 20px 0;
        }

        .info-box strong {
            display: block;
            margin-bottom: 5px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 40px;
            background: #fafafa;
            border: 1px dashed #ddd;
        }

        .empty-state h3 {
            margin: 0 0 10px 0;
            font-size: 18px;
        }

        .empty-state p {
            margin: 0 0 20px 0;
            color: #666;
        }

        .example-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .example-box {
            border: 1px solid #ddd;
            padding: 20px;
        }

        .example-box h4 {
            margin: 0 0 10px 0;
            font-size: 15px;
            font-weight: 600;
        }

        .example-box p {
            margin: 0 0 10px 0;
            color: #666;
            font-size: 13px;
        }

        @media (max-width: 768px) {
            .sc-wrap { margin: 10px; }
            .sc-form { padding: 20px; }
            .docs { padding: 25px; }
            .sc-tabs { flex-direction: column; border: 1px solid #ddd; }
            .sc-tabs a { border-bottom: none; border-left: 2px solid transparent; }
            .sc-tabs a.active { border-left-color: #000; }
            .example-grid { grid-template-columns: 1fr; }
            .btn-group { flex-direction: column; }
            .btn { width: 100%; }
        }
    </style>

    <div class="sc-wrap">
        <div class="sc-header">
            <h2><?php i18n('custom_shortcodes/PLUGIN_TITLE'); ?></h2>
            <p><?php i18n('custom_shortcodes/PLUGIN_DESC_DETAIL'); ?></p>
        </div>

        <div class="sc-tabs">
            <a href="?id=custom_shortcodes&tab=manager" class="<?php echo $active_tab === 'manager' ? 'active' : ''; ?>">
                <?php i18n('custom_shortcodes/TAB_MANAGE'); ?>
            </a>
            <a href="?id=custom_shortcodes&tab=documentation" class="<?php echo $active_tab === 'documentation' ? 'active' : ''; ?>">
                <?php i18n('custom_shortcodes/TAB_DOCUMENTATION'); ?>
            </a>
            <a href="?id=custom_shortcodes&tab=examples" class="<?php echo $active_tab === 'examples' ? 'active' : ''; ?>">
                <?php i18n('custom_shortcodes/TAB_EXAMPLES'); ?>
            </a>
        </div>

        <?php if ($active_tab === 'documentation'): ?>
            <div class="docs">
                <h2><?php i18n('custom_shortcodes/DOC_TITLE'); ?></h2>

                <h3><?php i18n('custom_shortcodes/DOC_QUICK_START'); ?></h3>
                <p><?php i18n('custom_shortcodes/DOC_QUICK_START_DESC'); ?></p>

                <div class="info-box">
                    <strong><?php i18n('custom_shortcodes/DOC_WHAT_ARE'); ?></strong>
                    <?php i18n('custom_shortcodes/DOC_WHAT_ARE_DESC'); ?>
                </div>

                <h3><?php i18n('custom_shortcodes/DOC_CREATING'); ?></h3>
                <ol>
                    <li><?php i18n('custom_shortcodes/DOC_CREATING_STEP1'); ?></li>
                    <li><?php i18n('custom_shortcodes/DOC_CREATING_STEP2'); ?></li>
                    <li><?php i18n('custom_shortcodes/DOC_CREATING_STEP3'); ?></li>
                    <li><?php i18n('custom_shortcodes/DOC_CREATING_STEP4'); ?></li>
                    <li><?php i18n('custom_shortcodes/DOC_CREATING_STEP5'); ?></li>
                </ol>

                <h3><?php i18n('custom_shortcodes/DOC_USING_PARAMS'); ?></h3>
                <p><?php i18n('custom_shortcodes/DOC_USING_PARAMS_DESC'); ?></p>
                <div class="code">&lt;a href="{url}" style="color:{color};"&gt;{text}&lt;/a&gt;</div>
                <p><?php i18n('custom_shortcodes/DOC_USING_PARAMS_NOTE'); ?></p>

                <h3><?php i18n('custom_shortcodes/DOC_USING_PAGES'); ?></h3>
                <p><?php i18n('custom_shortcodes/DOC_USING_PAGES_DESC'); ?></p>
                <div class="code">[button text="Click Me" url="/contact" color="#000"]</div>

                <h3><?php i18n('custom_shortcodes/DOC_EXAMPLE'); ?></h3>
                <p><strong><?php i18n('custom_shortcodes/LABEL_NAME'); ?>:</strong> button</p>
                <p><strong><?php i18n('custom_shortcodes/LABEL_HTML'); ?>:</strong></p>
                <div class="code">&lt;a href="{url}" class="btn"&gt;{text}&lt;/a&gt;</div>
                <p><strong><?php i18n('custom_shortcodes/LABEL_USAGE'); ?>:</strong></p>
                <div class="code">[button text="Learn More" url="/about"]</div>

                <h3><?php i18n('custom_shortcodes/DOC_SECURITY'); ?></h3>
                <p><?php i18n('custom_shortcodes/DOC_SECURITY_DESC'); ?></p>

                <h3><?php i18n('custom_shortcodes/DOC_STORAGE'); ?></h3>
                <p><?php i18n('custom_shortcodes/DOC_STORAGE_DESC'); ?> <span class="code-inline">data/other/customshortcodes/</span></p>
            </div>

        <?php elseif ($active_tab === 'examples'): ?>
            <div class="docs">
                <h2><?php i18n('custom_shortcodes/EXAMPLES_TITLE'); ?></h2>
                <p><?php i18n('custom_shortcodes/EXAMPLES_DESC'); ?></p>

                <h3><?php i18n('custom_shortcodes/EXAMPLES_BUTTON'); ?></h3>
                <p><strong><?php i18n('custom_shortcodes/LABEL_NAME'); ?>:</strong> button</p>
                <div class="code">&lt;a href="{url}" style="background:{color};color:#fff;padding:10px 20px;text-decoration:none;display:inline-block;"&gt;{text}&lt;/a&gt;</div>
                <p><strong><?php i18n('custom_shortcodes/LABEL_USAGE'); ?>:</strong></p>
                <div class="code">[button text="Click Here" url="/page" color="#000"]</div>

                <h3><?php i18n('custom_shortcodes/EXAMPLES_ALERT'); ?></h3>
                <p><strong><?php i18n('custom_shortcodes/LABEL_NAME'); ?>:</strong> alert</p>
                <div class="code">&lt;div style="padding:15px;margin:20px 0;border-left:3px solid {color};background:#f9f9f9;"&gt;
  &lt;strong&gt;{title}&lt;/strong&gt;
  &lt;p&gt;{message}&lt;/p&gt;
&lt;/div&gt;</div>
                <p><strong><?php i18n('custom_shortcodes/LABEL_USAGE'); ?>:</strong></p>
                <div class="code">[alert title="Notice" message="This is important" color="#000"]</div>

                <h3><?php i18n('custom_shortcodes/EXAMPLES_CARD'); ?></h3>
                <p><strong><?php i18n('custom_shortcodes/LABEL_NAME'); ?>:</strong> card</p>
                <div class="code">&lt;div style="border:1px solid #ddd;padding:20px;margin:20px 0;"&gt;
  &lt;h3&gt;{title}&lt;/h3&gt;
  &lt;p&gt;{description}&lt;/p&gt;
  &lt;a href="{link}"&gt;{linktext}&lt;/a&gt;
&lt;/div&gt;</div>
                <p><strong><?php i18n('custom_shortcodes/LABEL_USAGE'); ?>:</strong></p>
                <div class="code">[card title="Service" description="Description here" link="/more" linktext="Read More"]</div>

                <h3><?php i18n('custom_shortcodes/EXAMPLES_MORE'); ?></h3>
                <div class="example-grid">
                    <div class="example-box">
                        <h4><?php i18n('custom_shortcodes/EXAMPLES_IMAGE'); ?></h4>
                        <p><?php i18n('custom_shortcodes/EXAMPLES_IMAGE_DESC'); ?></p>
                        <div class="code">&lt;figure&gt;&lt;img src="{src}"&gt;&lt;figcaption&gt;{caption}&lt;/figcaption&gt;&lt;/figure&gt;</div>
                    </div>

                    <div class="example-box">
                        <h4><?php i18n('custom_shortcodes/EXAMPLES_VIDEO'); ?></h4>
                        <p><?php i18n('custom_shortcodes/EXAMPLES_VIDEO_DESC'); ?></p>
                        <div class="code">&lt;iframe src="{url}" width="100%"&gt;&lt;/iframe&gt;</div>
                    </div>

                    <div class="example-box">
                        <h4><?php i18n('custom_shortcodes/EXAMPLES_TESTIMONIAL'); ?></h4>
                        <p><?php i18n('custom_shortcodes/EXAMPLES_TESTIMONIAL_DESC'); ?></p>
                        <div class="code">&lt;blockquote&gt;{quote}&lt;cite&gt;{author}&lt;/cite&gt;&lt;/blockquote&gt;</div>
                    </div>

                    <div class="example-box">
                        <h4><?php i18n('custom_shortcodes/EXAMPLES_STATS'); ?></h4>
                        <p><?php i18n('custom_shortcodes/EXAMPLES_STATS_DESC'); ?></p>
                        <div class="code">&lt;div&gt;&lt;strong&gt;{number}&lt;/strong&gt;&lt;p&gt;{label}&lt;/p&gt;&lt;/div&gt;</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="sc-form">
                <h3><?php echo $edit_data ? i18n_r('custom_shortcodes/FORM_EDIT_TITLE') : i18n_r('custom_shortcodes/FORM_CREATE_TITLE'); ?></h3>
                <form method="post" id="shortcode-form">
                    <div class="form-group">
                        <label><?php i18n('custom_shortcodes/LABEL_NAME'); ?></label>
                        <input type="text" name="shortcode_name" 
                               value="<?php echo $edit_data ? htmlspecialchars($edit_data['name']) : ''; ?>" 
                               placeholder="<?php echo i18n_r('custom_shortcodes/PLACEHOLDER_NAME'); ?>" 
                               required 
                               <?php echo $edit_data ? 'readonly' : ''; ?>>
                        <small><?php i18n('custom_shortcodes/HELP_NAME'); ?></small>
                    </div>

                    <div class="form-group">
                        <label><?php i18n('custom_shortcodes/LABEL_HTML'); ?></label>
                        <textarea name="shortcode_html" id="shortcode_html" placeholder='<?php echo i18n_r('custom_shortcodes/PLACEHOLDER_HTML'); ?>'><?php 
                            echo $edit_data ? htmlspecialchars($edit_data['html']) : ''; 
                        ?></textarea>
                        <small><?php i18n('custom_shortcodes/HELP_HTML'); ?></small>
                    </div>

                    <div class="form-group">
                        <label><?php i18n('custom_shortcodes/LABEL_DESCRIPTION'); ?></label>
                        <input type="text" name="shortcode_description" 
                               value="<?php echo $edit_data ? htmlspecialchars($edit_data['description']) : ''; ?>" 
                               placeholder="<?php echo i18n_r('custom_shortcodes/PLACEHOLDER_DESC'); ?>">
                    </div>

                    <div class="btn-group">
                        <button type="submit" name="save_shortcode" class="btn">
                            <?php echo $edit_data ? i18n_r('custom_shortcodes/BTN_UPDATE') : i18n_r('custom_shortcodes/BTN_CREATE'); ?>
                        </button>
                        <?php if ($edit_data): ?>
                            <a href="?id=custom_shortcodes" class="btn btn-secondary"><?php i18n('custom_shortcodes/BTN_CANCEL'); ?></a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <script>
                // Initialize CodeMirror
                var htmlEditor = CodeMirror.fromTextArea(document.getElementById('shortcode_html'), {
                    mode: 'htmlmixed',
                    theme: 'monokai',
                    lineNumbers: true,
                    lineWrapping: true,
                    autoCloseTags: true,
                    matchTags: {bothTags: true},
                    styleActiveLine: true,
                    indentUnit: 2,
                    tabSize: 2,
                    indentWithTabs: false,
                    extraKeys: {
                        'Ctrl-Space': 'autocomplete',
                        'Cmd-/': 'toggleComment',
                        'Ctrl-/': 'toggleComment'
                    }
                });

                // Custom validation before form submit
                document.getElementById('shortcode-form').addEventListener('submit', function(e) {
                    // Sync CodeMirror with textarea
                    htmlEditor.save();

                    // Get textarea value
                    var htmlValue = document.getElementById('shortcode_html').value.trim();

                    // Check if HTML is empty
                    if (htmlValue === '') {
                        e.preventDefault();
                        alert('<?php echo i18n_r('custom_shortcodes/MSG_ERROR_REQUIRED'); ?>');
                        htmlEditor.focus();
                        return false;
                    }
                });

                // Refresh CodeMirror to ensure proper rendering
                setTimeout(function() {
                    htmlEditor.refresh();
                }, 100);
            </script>

            <h3 style="margin-bottom: 20px;"><?php i18n('custom_shortcodes/HEADING_YOUR_SHORTCODES'); ?></h3>

            <?php if (empty($shortcodes)): ?>
                <div class="empty-state">
                    <h3><?php i18n('custom_shortcodes/EMPTY_TITLE'); ?></h3>
                    <p><?php i18n('custom_shortcodes/EMPTY_DESC'); ?></p>
                    <a href="?id=custom_shortcodes&tab=examples" class="btn"><?php i18n('custom_shortcodes/BTN_VIEW_EXAMPLES'); ?></a>
                </div>
            <?php else: ?>
                <?php foreach ($shortcodes as $name => $data): ?>
                    <div class="sc-card">
                        <div class="sc-card-header">
                            <h4>[<?php echo htmlspecialchars($name); ?>]</h4>
                            <?php if (!empty($data['description'])): ?>
                                <p><?php echo htmlspecialchars($data['description']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="sc-card-body">
                            <strong><?php i18n('custom_shortcodes/LABEL_PARAMETERS'); ?>:</strong><br>
                            <?php 
                            $params = extract_parameters_from_html($data['html']);
                            if (!empty($params)) {
                                foreach ($params as $param) {
                                    echo '<span class="param-badge">{' . htmlspecialchars($param) . '}</span>';
                                }
                            } else {
                                echo '<span style="color: #999;">' . i18n_r('custom_shortcodes/TEXT_NO_PARAMETERS') . '</span>';
                            }
                            ?>

                            <br><br><strong><?php i18n('custom_shortcodes/LABEL_USAGE'); ?>:</strong>
                            <div class="code">[<?php 
                                echo htmlspecialchars($name);
                                if (!empty($params)) {
                                    $count = 0;
                                    foreach ($params as $param) {
                                        if ($count < 2) {
                                            echo ' ' . htmlspecialchars($param) . '="value"';
                                            $count++;
                                        }
                                    }
                                    if (count($params) > 2) {
                                        echo ' ...';
                                    }
                                }
                            ?>]</div>
                        </div>
                        <div class="sc-card-footer">

                        

                            <a href="?id=custom_shortcodes&edit=<?php echo urlencode($name); ?>" class="btn"><?php i18n('custom_shortcodes/BTN_EDIT'); ?></a>
                            <a href="?id=custom_shortcodes&delete=<?php echo urlencode($name); ?>" 
                               class="btn btn-delete" 
                               onclick="return confirm('<?php echo sprintf(i18n_r('custom_shortcodes/MSG_CONFIRM_DELETE'), htmlspecialchars($name)); ?>');"><?php i18n('custom_shortcodes/BTN_DELETE'); ?></a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>

        <?php 

        	echo '
		<div id="paypal" target="_blank" style="margin-top:10px; background: #fafafa; border:solid 1px #ddd; padding: 10px;box-sizing: border-box; text-align: center;">
		<p style="margin-bottom:10px;">If you want to see new plugins, buy me a ☕ :) </p>
		<a href="https://www.paypal.com/donate/?hosted_button_id=TW6PXVCTM5A72"><img alt="" src="https://www.paypalobjects.com/en_US/i/btn/btn_donate_LG.gif" border="0"></a>
		</div>';

        ;?>
    </div>
    <?php
}
?>

