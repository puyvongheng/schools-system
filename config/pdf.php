<?php

return [
	'mode'                  => 'utf-8',
	'format'                => 'A4',
	'author'                => '',
	'subject'               => '',
	'keywords'              => '',
	'creator'               => 'Laravel Pdf',
	'display_mode'          => 'fullpage',
	'tempDir'               => base_path('../temp/'),
	'pdf_a'                 => false,
	'pdf_a_auto'            => false,
	'icc_profile_path'      => '',


	'default_font' => 'khmer',

	'fonts_path' => public_path('fonts/'),

	'fonts' => [
		'khmer' => [
			'R' => 'TACTENG.ttf',

		],

		'TACTENG' => [
			'R' => 'TACTENG.ttf',
		],
	],




];
