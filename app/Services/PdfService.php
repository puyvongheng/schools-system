<?php

namespace App\Services;

use Mpdf\Mpdf;

class PdfService
{
    /**
     * Get the standardized mPDF configuration for Khmer fonts and educational reports.
     *
     * @param array $customConfig
     * @return array
     */
    public static function getMpdfConfig($customConfig = [])
    {
        $defaultConfig = [
            // 'mode' => 'utf-8',
            // 'format' => 'A4-L', // Default to Landscape
            // 'margin_top' => 35,
            // 'margin_bottom' => 20,
            // 'autoScriptToLang' => true,
            // 'autoLangToFont' => true,
            // 'autoArabic' => true,
            // 'useSubstitutions' => false,

            // 'fontDir' => array_merge((new \Mpdf\Config\ConfigVariables())->getDefaults()['fontDir'], [
            //     public_path('fonts')
            // ]),


            // 'fontdata' => array_merge((new \Mpdf\Config\FontVariables())->getDefaults()['fontdata'], [
            //     'battambang' => [
            //         'R' => 'KhmerOSbattambang.ttf',
            //         'useOTL' => 0xFF,
            //     ],
            //     'Kantumruy_Pro' => [
            //         'R' => 'Kantumruy_Pro/static/KantumruyPro-Regular.ttf',
            //         'useOTL' => 0xFF,
            //     ],
            //     'muol' => [
            //         'R' => 'KHMMOOL.TTF',
            //         'useOTL' => 0xFF,
            //     ],
            //     'siemreap' => [
            //         'R' => 'KhmerOSsiemreap.ttf',
            //         'useOTL' => 0xFF,
            //     ],
            //     'tacteng' => [
            //         'R' => 'TACTENG.TTF',
            //     ],
            // ]),


            'mode' => 'utf-8',
            'format' => 'A4-L',  // Landscape A4
            // 'default_font' => 'siemreap',  // Good for default text

            'margin_top' => 10,      // space for header
            'margin_bottom' => 10,   // space for footer
            'margin_left' => 10,
            'margin_right' => 10,

            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'autoArabic' => true,
            'useSubstitutions' => false,

            'fontDir' => [public_path('fonts')],
            'fontdata' => [

                'battambang' => [
                    'R' => 'KhmerOSbattambang.ttf',
                    'useOTL' => 0xFF,
                ],

                'Kantumruy_Pro' => [
                    'R' => 'Kantumruy_Pro/static/KantumruyPro-Regular.ttf',
                    'useOTL' => 0xFF,
                ],

                'siemreap' => [
                    'R' => 'KhmerOSsiemreap.ttf',
                    'useOTL' => 0xFF,
                ],

                'tacteng' => [
                    'R' => 'TACTENG.TTF',
                ],




                'muol' => [
                    'R' => 'KHMMOOL.ttf',
                    'useOTL' => 0xFF,
                ],

                'Moul' => [
                    'R' => 'KHMMOOL.ttf',
                    'useOTL' => 0xFF,
                ],


                'MoulRegular' => [
                    'R' => 'MoulRegular.ttf',
                    'useOTL' => 0xFF,
                ],




            ],




        ];

        return array_merge($defaultConfig, $customConfig);
    }

    /**
     * Create and return a new mPDF instance with standardized configuration.
     *
     * @param array $customConfig
     * @return Mpdf
     */
    public static function createMpdf($customConfig = [])
    {
        return new Mpdf(self::getMpdfConfig($customConfig));
    }
}
