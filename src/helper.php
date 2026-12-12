<?php
use SLiMS\DB;
use SLiMS\Plugins;

if (!function_exists('getBaseDir')) {
    function getBaseDir(string $additionalPath = '') {
        return dirname(__DIR__) . DS . str_replace('..', '', $additionalPath);
    }
}

if (!function_exists('getProviders')) {
    function getProviders()
    {
        $providers = scandir(getBaseDir('src' . DS . 'Providers'));
        Plugins::run('bebas_pustaka_provdier_init', [&$providers]);

        return array_diff($providers, ['.','..']);
    }
}

if (!function_exists('getTemplates')) {
    function getTemplates()
    {
        $templates = scandir(getBaseDir('template' . DS));
        Plugins::run('bebas_pustaka_template_init', [&$templates]);

        // filtering only html file
        $templates = array_filter($templates, function($template) {
            // by pass layout
            if (strpos($template, 'layout.html') !== false) return false;

            // only template with .html format
            return strpos($template, '.html') !== false ? str_replace('.php', '', $template) : false;
        });

        return array_diff($templates, ['.','..']);
    }
}

if (!function_exists('getDirname')) {
    function getDirname() {
        return basename(getBaseDir());
    }
}

if (!function_exists('getTemplate')) {
    function getTemplate(string $filname) {
        if (count(explode('/', trim($filname))) > 1) {
            $path = $filname;
        } else {
            $path = getBaseDir('template/' . $filname);
        }

        return file_exists($path) ? file_get_contents($path) : null;
    }
}

if (!function_exists('getOrder')) {
    function getOrder($memberId, string $format) {
        $result = [
            'no' => ''
        ];

        Plugins::run('bebas_pustaka_order_init', [&$result]);

        if (empty($result['no'])) {
            $db = DB::getInstance();
            $state = $db->prepare('insert ignore into `bebas_pustaka_history` set `member_id` = ?, `letter_number_format` = ?, `created_at` = now()');
            $state->execute([$memberId, $format]);

            if ($db->lastInsertId() > 0) {
                $result['no'] = $db->lastInsertId();
            } else {
                $state = $db->prepare('select `id` from `bebas_pustaka_history` where `member_id` = ?');
                $state->execute([$memberId]);
                
                if ($state->rowCount() < 1) return ['no' => 0];

                $data = $state->fetchObject();
                $result['no'] = $data->id;
            }
        }


        return $result;
    }
}

if (!function_exists('getStatic')) {
    function getStatic(string $filname) {
        return file_exists($path = getBaseDir('static/' . $filname)) ? file_get_contents($path) : null;
    }
}

if (!function_exists('getStaticImagePath')) {
    /**
     * Find static image file by base name (supports png, jpg, jpeg, gif).
     */
    function getStaticImagePath(string $baseName): ?string {
        $staticDir = rtrim(getBaseDir('static'), '\\/') . DS;
        foreach (['png', 'jpg', 'jpeg', 'gif'] as $ext) {
            foreach ([$ext, strtoupper($ext)] as $variant) {
                $candidate = $staticDir . $baseName . '.' . $variant;
                if (file_exists($candidate)) {
                    return $candidate;
                }
            }
        }
        return null;
    }
}

if (!function_exists('getStaticImageDataUri')) {
    /**
     * Return base64 data URI for a static image or empty string if missing.
     */
    function getStaticImageDataUri(string $baseName): string {
        $path = getStaticImagePath($baseName);
        if ($path === null) {
            return '';
        }

        $mime = mime_content_type($path) ?: 'image/png';
        return 'data:' . $mime . ';base64, ' . base64_encode(file_get_contents($path));
    }
}

if (!function_exists('getDefaultBebasPustakaFields')) {
    /**
     * Default Indonesian school wording for Surat Keterangan Bebas Pustaka.
     */
    function getDefaultBebasPustakaFields(): array {
        return [
            'letternumber' => '421.3/{no}/PERPUS/{rm}/{y}',
            'openstate' => 'Yang bertanda tangan di bawah ini, Kepala Perpustakaan Sekolah menerangkan dengan sesungguhnya bahwa siswa/anggota perpustakaan tersebut di bawah ini:',
            'closestate' => 'Nama tersebut di atas dinyatakan tidak memiliki tanggungan peminjaman buku/koleksi maupun denda di perpustakaan sekolah. Demikian surat keterangan bebas pustaka ini dibuat untuk dapat dipergunakan sebagaimana mestinya.',
            'city' => 'Jakarta',
            'librarian_position' => 'Kepala Perpustakaan',
            'librarian' => 'Nama Kepala Perpustakaan',
            'numid' => 'NIP. -',
        ];
    }
}

if (!function_exists('getBebasPustakaConfig')) {
    /**
     * Load plugin config merged with default school fields and images.
     */
    function getBebasPustakaConfig(): array {
        $defaults = [
            'fields' => getDefaultBebasPustakaFields(),
            'default_provider' => [
                'Dompdf', \BebasPustaka\Providers\Dompdf::class
            ],
            'default_template' => 'default.html',
        ];

        $saved = config('bebas_pustaka', []);
        if (!is_array($saved)) {
            $saved = [];
        }

        $fields = $defaults['fields'];
        foreach (($saved['fields'] ?? []) as $key => $value) {
            if ($value !== null && $value !== '') {
                $fields[$key] = $value;
            }
        }

        return [
            'fields' => $fields,
            'default_provider' => $saved['default_provider'] ?? $defaults['default_provider'],
            'default_template' => $saved['default_template'] ?? $defaults['default_template'],
        ];
    }
}

if (!function_exists('parseToTemplate')) {
    function parseToTemplate(string $template, array $data) {
        foreach ($data as $key => $value) {
            $template = str_replace('{'.$key.'}', $value??'', $template);
        }

        return $template;
    }
}