<?php
/**
 * @Created by          : Drajat Hasan
 * @Date                : 2022-06-08 13:47:37
 * @File name           : index.php
 */

use SLiMS\DB;
use SLiMS\Filesystems\Storage;
use SLiMS\Pdf\Factory;
use SLiMS\Config;

defined('INDEX_AUTH') OR die('Direct access not allowed!');

require SB . 'admin/default/session_check.inc.php';
require_once SIMBIO . 'simbio_GUI/table/simbio_table.inc.php';
require_once SIMBIO . 'simbio_GUI/form_maker/simbio_form_table_AJAX.inc.php';

$defaultConfig = [
    'fields' => getDefaultBebasPustakaFields(),
    'default_provider' => [
        'Dompdf', \BebasPustaka\Providers\Dompdf::class
    ]
];

if (isset($_POST['saveData'])) {
    $pluginDir = getDirname();
    $pluginStorage = Storage::plugin();
    foreach ($_FILES as $name => $detail) {
        if (empty($_FILES[$name]['name'])) continue;

        $targetBase = str_replace('image', '', $name);
        $previousPath = getStaticImagePath($targetBase);

        $uploaded = $pluginStorage->upload($name, function($pluginStorage) use($sysconf) {
            // Extension check
            $pluginStorage->isExtensionAllowed($sysconf['allowed_images']);

            // destroy it if failed
            if (!empty($pluginStorage->getError())) $pluginStorage->destroyIfFailed();

        })->as($pluginDir . DS . 'static' . DS . $targetBase);

        if ($uploaded->getUploadStatus() && $previousPath !== null) {
            $newExt = strtolower(pathinfo($_FILES[$name]['name'], PATHINFO_EXTENSION));
            $oldExt = strtolower(pathinfo($previousPath, PATHINFO_EXTENSION));
            if ($newExt !== $oldExt && file_exists($previousPath)) {
                @unlink($previousPath);
            }
        }
    }
    
    foreach ($_POST['fields'] as $key => $value) {
        $defaultConfig['fields'][$key] = $value;
    }

    $providerClass = $_POST['provider'];
    $defaultConfig['default_provider'] = [
        $providerClass::$name,
        $providerClass
    ];

    $defaultConfig['default_template'] = $_POST['template'];

    Config::createOrUpdate('bebas_pustaka', $defaultConfig);

    utility::jsToastr('Sukses', 'Pengaturan surat bebas pustaka berhasil disimpan', 'success');
    echo <<<HTML
    <script>
        parent.$( '#preview' ).attr( 'src', function ( i, val ) { return val; });
    </script>
    HTML;
    exit;
}

$config = getBebasPustakaConfig();

$config['fields'] = array_merge($config['fields'], [
    'signature' => getStaticImageDataUri('signature'),
    'headerimage' => getStaticImageDataUri('header'),
]);

if (isset($_GET['preview'])) {
    // Register provider
    $provider = config('bebas_pustaka.default_provider', [
        'Dompdf', \BebasPustaka\Providers\Dompdf::class
    ]);
    Factory::registerProvider(...$provider);

    Factory::useProvider($provider[0]);
    Factory::preview();
    exit;
}

/* RECORD FORM */
ob_start();
// create new instance
$form = new simbio_form_table_AJAX('mainForm', $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING'], 'post');
$form->submit_button_attr = 'name="saveData" value="' . __('Update') . '" class="s-btn btn btn-default"';
// form table attributes
$form->table_attr = 'id="dataList" cellpadding="0" cellspacing="0"';
$form->table_header_attr = 'class="alterCell"';
$form->table_content_attr = 'class="alterCell2"';

// Provider list
$form->addSelectList('provider', 'Mesin PDF (Provider)', array_map(function($provider){
    $class = 'BebasPustaka\Providers\\' . str_replace('.php', '', $provider);
    return [
        $class,
        $class::$name
    ];
}, getProviders()), $config['default_provider'], 'class="form-control"', 'Pilih engine pembuat PDF');

// Template list
$form->addSelectList('template', 'Template Surat', array_map(function($template){
    return [
        $template,
        basename(ucfirst(str_replace('.html', '', $template)))
    ];
}, getTemplates()), $config['default_template']??'default.html', 'class="form-control"', 'Pilih template surat bebas pustaka');

$fieldLabels = [
    'letternumber' => 'Format Nomor Surat',
    'openstate' => 'Kalimat Pembuka',
    'closestate' => 'Kalimat Penutup',
    'city' => 'Kota Penerbitan',
    'librarian_position' => 'Jabatan Penandatangan',
    'librarian' => 'Nama Penandatangan',
    'numid' => 'NIP / NUPTK / ID Petugas',
    'headerimage' => 'Kop Surat Sekolah',
    'signature' => 'Tanda Tangan / Stempel',
];

// Fields
foreach ($config['fields'] as $label => $value) {
    $displayLabel = $fieldLabels[$label] ?? $label;

    if (in_array($label, ['headerimage', 'signature'], true)) {
        $str_input = '<div class="row">';
        $str_input .= '<div class="col-12">';
        $str_input .= '<div id="imageFilename" class="s-margin__bottom-1">';
        $str_input .= '<img src="' . $value .'" id="' . $label . '" class="d-block img-fluid rounded" alt="' . htmlspecialchars($displayLabel) . '">';
        $str_input .= '</div>';
        $str_input .= '</div>';
        $str_input .= '<div class="custom-file col-12">';
        $str_input .= simbio_form_element::textField('file', $label, '', 'data-img="#' . $label . '" class="custom-file-input" id="customFile_' . $label . '"');
        $str_input .= '<label class="custom-file-label" for="customFile_' . $label . '">' . __('Choose file') . '</label>';
        $str_input .= '</div>';
        $str_input .= '<div class="mt-2 ml-2 text-muted small">Maksimal ' . config('max_image_upload') . ' KB (disarankan format PNG transparan)</div>';
        $str_input .= '</div>';
        $form->addAnything($displayLabel, $str_input);
    } else if ($label === 'letternumber') {
        $form->addAnything($displayLabel, '
            <input type="text" class="form-control" name="fields[letternumber]" value="' . htmlspecialchars($value ?? '') . '"/>
            <p class="text-muted small mt-1 mb-0">Placeholder tersedia: <code>{no}</code> (nomor urut permanen per siswa), <code>{rm}</code> (bulan Romawi), <code>{m}</code> (bulan angka), <code>{zm}</code> (tanggal 2 digit), <code>{y}</code> (tahun).</p>
        ');
    } else if (in_array($label, ['openstate', 'closestate'], true)) {
        $form->addTextField('textarea', 'fields[' . $label . ']', $displayLabel, $value ?? '', 'class="form-control" rows="3" style="width: 100%;"', '');
    } else {
        $form->addTextField('text', 'fields[' . $label . ']', $displayLabel, $value ?? '', 'class="form-control" style="width: 100%;"', '');
    }
}

echo $form->printOut();
$formOutput = ob_get_clean();

$previewUrl = $_SERVER['PHP_SELF'] . '?' . httpQuery(['preview' => 'ok']);
$content = <<<HTML
<div class="d-flex flex-row">
    <div class="col-4" style="height: 100vh; overflow-y: auto; overflow-x: hidden">
        {$formOutput}
    </div>
    <div class="col-8">
        <iframe id="preview" src="{$previewUrl}" style="height: 100vh; width: 100%"></iframe>
    </div>
</div>
HTML;
$content .= <<<HTML
<script>
    $(document).ready(function() {
        // setTimeout(() => {
            // $( '#preview' ).attr( 'src', function ( i, val ) { return val; });
        // }, 1500);
    })

    $(document).on('change', '.custom-file-input', function () {
        // $('img').attr('src',document.getElementById("image").files[0].name);
        var input = $(this);
        var fReader = new FileReader();
        fReader.readAsDataURL(input[0].files[0]);
        fReader.onloadend = function (event) {
            $(input.data('img')).attr('src',event.target.result)
        }
        // let fileName = $(this).val().replace(/\\/g, '/').replace(/.*\//, '');
        // // $(this).parent('.custom-file').find('.custom-file-label').text(fileName);
    });
</script>
HTML;
include SB . 'admin' . DS . 'admin_template' . DS . 'notemplate_page_tpl.php';