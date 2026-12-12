<?php
namespace BebasPustaka\Providers;

use Closure;
use SLiMS\Pdf\Contract;
use Dompdf\Dompdf as Core;
use Carbon\Carbon;
use SLiMS\Plugins;

class Dompdf extends Contract
{
    public static string $name = 'Dompdf';
    public function setPdf():void
    {
        $this->pdf = new Core;
    }

    /**
     * Get template default formatter
     *
     * @return array
     */
    public function getDefaultFormat():array
    {
        $romanFormat = [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        ];

        return [
            'rm' => $romanFormat[date('n')],
            'm' => date('n'),
            'zm' => date('d'),
            'y' => date('Y'),
            'date' => Carbon::parse(date('Y-m-d'))->locale('id_ID')->isoFormat('LL')
        ];
    }

    /**
     * Prepare and setup your content in 
     * this method. Create it and generate!
     *
     * @param array $data
     * @return self
     */
    public function setContent(array $data = []):self
    {
        $pluginConfig = getBebasPustakaConfig();

        // Template
        $currentTemplate = $pluginConfig['default_template'] ?? 'default.html';

        // Fields merged with Indonesian school defaults
        $fields = $pluginConfig['fields'];

        // Static property such as header image and signature
        $fields = array_merge($fields, [
            'signature' => getStaticImageDataUri('signature'),
            'headerimage' => getStaticImageDataUri('header'),
        ]);

        $layout = 'layout.html';
        Plugins::run('bebas_pustaka_before_loading_content', [&$layout, &$fields, &$data]);

        /**
         * Content processing.
         * 
         * parsing data and another format
         */
        $content = '';
        if (count($data)) {
            foreach ($data as $order => $collection) {
                if (empty($collection['inst_name'])) {
                    $collection['inst_name'] = '-';
                }

                // Combine fields before format & order so nested placeholders in letternumber resolve properly
                $collection = array_merge($fields, $collection, $this->getDefaultFormat(), getOrder($collection['member_id'], $fields['letternumber']));

                // Concating content if the data is multiple
                $content .= parseToTemplate(getTemplate($currentTemplate), $collection);

                // set page break if the data is more than one
                if (count($data) > 1 && $order !== array_key_last($data)) {
                    $content .= '<div style="page-break-before: always;"></div>';
                }
            }
        } else {
            // Preview uses sample school student data and current date/number format
            $previewCollection = array_merge($fields, [
                'member_id' => '2026001',
                'member_name' => 'Ahmad Fauzan (Contoh)',
                'inst_name' => 'XII IPA 1',
                'member_address' => 'Jl. Pendidikan No. 10',
            ], $this->getDefaultFormat(), [
                'no' => '001',
            ]);
            $content .= parseToTemplate(getTemplate($currentTemplate) ?? '', $previewCollection);
        }

        // Finnaly throw processed content to the PDF Generator
        $this->pdf->loadHtml(parseToTemplate(getTemplate($layout), ['content' => $content]));
        return $this;
    }

    /**
     * Generate PDF output and download it
     * as file
     *
     * @param string $filname
     * @return void
     */
    public function download(string $filename):void
    {
        $this->stream($filename, ['Attachment' => true]);
    }
    
    /**
     * Stream your PDF report on browser
     * without download it
     *
     * @param string|null $filname
     * @param array|null $options
     * @return void
     */
    public function stream(?string $filename = null, ?array $options = null):void
    {
        $this->pdf->render();
        $this->pdf->stream(($filename ?? 'surat-bebas-pustaka-' . date('YmdHis') . '.pdf'), ($options ?? ['Attachment' => false]));
        exit;
    }
    
    /**
     * Generate PDF to save it into
     * file.
     *
     * @param string $filepath
     * @param Closure|null $callback
     * @return void
     */
    public function saveToFile(string $filepath, ?Closure $callback = null):void
    {
        $this->pdf->render();
        if ($callback !== null) {
            $callback($this->pdf, $filepath);
        } else {
            file_put_contents($filepath, $this->pdf->output());
            exit;
        }
    }
}