<?php





use App\Http\Controllers\UserInformationController;
Route::post('/userinformation', [UserInformationController::class, 'store']);
Route::get('/userinformation/{userInformation}', [UserInformationController::class, 'show']);
Route::put('/userinformation/{userInformation}', [UserInformationController::class, 'update']);


use App\Http\Controllers\AddressController;

Route::get('/userinformation/{id}/addresses', [AddressController::class, 'show']);
Route::post('/userinformation/{id}/addresses', [AddressController::class, 'update']);

