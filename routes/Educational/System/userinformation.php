<?php

use App\Http\Controllers\UserInformation\UserInformationController;

Route::post('/userinformation', [UserInformationController::class, 'store']);
Route::get('/userinformation/{userInformation}', [UserInformationController::class, 'show']);
Route::put('/userinformation/{userInformation}', [UserInformationController::class, 'update']);
Route::get('/userinformation/{userInformation}/telegram-user', [UserInformationController::class, 'getTelegramUser']);
Route::post('/userinformation/{userInformation}/telegram-user', [UserInformationController::class, 'updateTelegramUser']);
use App\Http\Controllers\UserInformation\AddressController;

Route::get('/userinformation/{id}/addresses', [AddressController::class, 'show']);
Route::post('/userinformation/{id}/addresses', [AddressController::class, 'update']);
