<?php
return [
 'name'=>env('APP_NAME','تكافل'), 'env'=>env('APP_ENV','production'), 'debug'=>(bool)env('APP_DEBUG',false),
 'url'=>env('APP_URL','http://localhost:8080'), 'timezone'=>'Asia/Aden','locale'=>'ar','fallback_locale'=>'en','faker_locale'=>'ar_SA',
 'demo_enabled'=>(bool)env('TAKAFUL_DEMO_MODE',true),
 'cipher'=>'AES-256-CBC','key'=>env('APP_KEY'),'previous_keys'=>[],'maintenance'=>['driver'=>'file'],
];
