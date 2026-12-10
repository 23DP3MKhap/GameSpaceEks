<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\DatabaseController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ListController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

// PING

Route::get('/ping', function () {
    return 'pinged';
});


// LARAVEL AUTHENTICATION

Route::middleware('throttle:login')->post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

Route::middleware('throttle:register')->post('/register', [AuthController::class, 'register']);

Route::middleware('throttle:emailcheck')->post('/emailcheck', [AuthController::class, 'emailcheck']);

Route::middleware('throttle:usernamecheck')->post('/usernamecheck', [AuthController::class, 'usernamecheck']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware('auth:sanctum', 'throttle:sendcode')->post('/email/sendcode', [AuthController::class, 'sendVerificationCode']);

Route::middleware('auth:sanctum', 'throttle:verifycode')->post('/email/verifycode', [AuthController::class, 'verifyCode']);

Route::middleware('auth:sanctum', 'throttle:sendcode')->post('/email/change', [AuthController::class, 'requestEmailChange']);

Route::middleware('auth:sanctum', 'throttle:verifycode')->post('/email/change/confirm', [AuthController::class, 'confirmEmailChange']);

Route::middleware('throttle:passwordforgot')->post('/password/forgot', [AuthController::class, 'forgotPassword']);

Route::middleware('throttle:passwordreset')->post('/password/reset', [AuthController::class, 'resetPassword']);


// IGDB API

Route::get("/games", [GameController::class, 'catalog']);

Route::get("/games/{id}", [GameController::class, 'show'])->whereNumber('id');

// DATABASE

Route::middleware('auth:sanctum', 'verified')->post("/database/addgame", [DatabaseController::class, 'addGame']);

Route::middleware('auth:sanctum', 'verified')->post("/database/addreview", [DatabaseController::class, 'addReview']);

Route::get("/database/getreviews", [DatabaseController::class, 'getReviews']);

Route::middleware('auth:sanctum', 'verified')->post("/database/addtocollection", [DatabaseController::class, 'addToCollection']);

Route::get("/database/getgenres", [DatabaseController::class, 'getGenres']);

Route::get("/database/getplatforms", [DatabaseController::class, 'getPlatforms']);

Route::get("/user/collection", [DatabaseController::class, 'getCollection']);

Route::middleware('auth:sanctum')->get("/user/statistics", [DatabaseController::class, 'getStatistics']);

Route::get("/getuser", [AuthController::class, 'getuser']);


Route::middleware('auth:sanctum')->get("/database/checkcollection", [DatabaseController::class, 'checkCollection']);

Route::middleware('auth:sanctum')->post("/database/deleteuser", [DatabaseController::class, "deleteUser"]);

Route::middleware('auth:sanctum')->post("/database/removefromcollection", [DatabaseController::class, 'removeFromCollection']);

Route::middleware('auth:sanctum')->post("/user/update", [DatabaseController::class, 'updateUser']);

Route::middleware('auth:sanctum')->post("/user/avatar", [DatabaseController::class, 'updateAvatar']);

Route::middleware('auth:sanctum')->delete("/user/avatar", [DatabaseController::class, 'deleteAvatar']);

Route::middleware('auth:sanctum')->post("/database/deletereview", [DatabaseController::class, 'deleteReview']);

Route::get('/user/lists', [ListController::class, 'index']);

Route::get('/lists/search', [ListController::class, 'search']);

Route::get('/games/{id}/lists', [ListController::class, 'forGame'])->whereNumber('id');

Route::get('/lists/{list}', [ListController::class, 'show'])->whereNumber('list');

Route::middleware('auth:sanctum', 'verified')->post('/lists', [ListController::class, 'store']);

Route::middleware('auth:sanctum')->put('/lists/{list}', [ListController::class, 'update'])->whereNumber('list');

Route::middleware('auth:sanctum')->delete('/lists/{list}', [ListController::class, 'destroy'])->whereNumber('list');

Route::middleware('auth:sanctum', 'verified')->post('/lists/{list}/games', [ListController::class, 'addGame'])->whereNumber('list');

Route::middleware('auth:sanctum')->put('/lists/{list}/games/{game}', [ListController::class, 'updateGame'])->whereNumber(['list', 'game']);

Route::middleware('auth:sanctum')->delete('/lists/{list}/games/{game}', [ListController::class, 'removeGame'])->whereNumber(['list', 'game']);

Route::middleware('auth:sanctum')->put('/lists/{list}/order', [ListController::class, 'reorder'])->whereNumber('list');

Route::get('/games/{id}/discussions', [DiscussionController::class, 'index'])->whereNumber('id');

Route::middleware('auth:sanctum', 'verified')->post('/games/{game}/discussions', [DiscussionController::class, 'store'])->whereNumber('game');

Route::get('/discussions/{discussion}', [DiscussionController::class, 'show'])->whereNumber('discussion');

Route::middleware('auth:sanctum', 'verified')->post('/discussions/{discussion}/messages', [DiscussionController::class, 'reply'])->whereNumber('discussion');

Route::middleware('auth:sanctum', 'verified')->post('/reports', [ReportController::class, 'store']);

// ADMIN ROUTES

Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/admin/users', [AdminController::class, 'getUsers']);
    Route::put('/admin/users/{id}', [AdminController::class, 'updateUser']);
    Route::delete('/admin/users/{id}', [AdminController::class, 'deleteUser']);
    Route::post('/admin/users/{id}/ban', [AdminController::class, 'banUser']);
    Route::post('/admin/users/{id}/unban', [AdminController::class, 'unbanUser']);

    Route::get('/admin/games', [AdminController::class, 'getGames']);
    Route::put('/admin/games/{id}', [AdminController::class, 'updateGame']);
    Route::delete('/admin/games/{id}', [AdminController::class, 'deleteGame']);
    Route::post('/admin/games/{id}/hide', [AdminController::class, 'hideGame']);
    Route::post('/admin/games/{id}/show', [AdminController::class, 'showGame']);
    Route::post('/admin/games/{id}/refresh', [AdminController::class, 'refreshGame']);

    Route::get('/admin/reviews', [AdminController::class, 'getReviews']);
    Route::put('/admin/reviews/{id}', [AdminController::class, 'updateReview']);
    Route::delete('/admin/reviews/{id}', [AdminController::class, 'deleteReview']);

    Route::put('/admin/discussions/{id}', [AdminController::class, 'updateDiscussion']);
    Route::delete('/admin/discussions/{id}', [AdminController::class, 'deleteDiscussion']);
    Route::put('/admin/messages/{id}', [AdminController::class, 'updateMessage']);
    Route::delete('/admin/messages/{id}', [AdminController::class, 'deleteMessage']);

    Route::put('/admin/lists/{id}', [AdminController::class, 'updateList']);
    Route::delete('/admin/lists/{id}', [AdminController::class, 'deleteList']);
    Route::delete('/admin/lists/{id}/games/{gameId}/note', [AdminController::class, 'deleteListNote']);

    Route::delete('/admin/users/{id}/collection', [AdminController::class, 'deleteUserCollection']);
    Route::delete('/admin/users/{id}/collection/{gameId}/note', [AdminController::class, 'deleteCollectionNote']);
    Route::delete('/admin/users/{id}/avatar', [AdminController::class, 'deleteUserAvatar']);

    Route::get('/admin/reports', [AdminController::class, 'getReports']);
    Route::post('/admin/reports/resolve', [AdminController::class, 'resolveReports']);
});