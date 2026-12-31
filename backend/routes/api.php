<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AskController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ImpersonationController;
use App\Http\Controllers\Api\KnowledgeController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Api\WorkflowController;
use Illuminate\Support\Facades\Route;

/*
| Keep-alive for uptime monitors. No auth, no database, no cache (GET and HEAD).
*/
Route::get('/ping', HealthController::class)->name('ping');

/*
| Sign-in and onboarding.
*/
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:onboarding')->name('register');

// Outside the workspace group, so members of a suspended workspace can still sign out.
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('logout');

/*
| Workflows started by other systems. The token in the address is the permission.
*/
Route::post('/hooks/{token}', WebhookController::class)->middleware('throttle:hooks')->where('token', '[A-Za-z0-9]{40}')->name('hooks.receive');

/*
| Platform administration: super admins only, never an impersonation token.
*/
Route::prefix('admin')
    ->middleware(['auth:sanctum', 'role:super_admin', 'throttle:api'])
    ->name('admin.')
    ->group(function (): void {
        Route::post('/impersonate', [ImpersonationController::class, 'store'])->name('impersonate');
        Route::post('/stop-impersonation', [ImpersonationController::class, 'destroy'])->name('stop-impersonation');
    });

/*
| Reading: every member of the workspace, including read-only viewers.
*/
Route::middleware(['auth:sanctum', 'throttle:api', 'workspace'])->group(function (): void {
    Route::get('/me', [AuthController::class, 'me'])->name('me');
    Route::get('/knowledge', [KnowledgeController::class, 'index'])->name('knowledge.index');
    Route::get('/knowledge/{document}', [KnowledgeController::class, 'show'])->whereNumber('document')->name('knowledge.show');
    Route::get('/workflows', [WorkflowController::class, 'index'])->name('workflows.index');
    Route::get('/workflows/{workflow}/runs', [WorkflowController::class, 'runs'])->whereNumber('workflow')->name('workflows.runs');
    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::get('/analytics/overview', AnalyticsController::class)->name('analytics.overview');
});

/*
| Daily work: agents and admins.
*/
Route::middleware(['auth:sanctum', 'throttle:api', 'role:admin,agent', 'workspace:required'])->group(function (): void {
    Route::post('/knowledge', [KnowledgeController::class, 'store'])->name('knowledge.store');
    Route::post('/ai/ask', AskController::class)->middleware('throttle:ai')->name('ai.ask');
    Route::get('/ai/conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('/ai/conversations/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation')->name('conversations.show');
    Route::get('/team', TeamController::class)->name('team');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::patch('/leads/{lead}', [LeadController::class, 'update'])->whereNumber('lead')->name('leads.update');
    Route::post('/workflows/{workflow}/execute', [WorkflowController::class, 'execute'])
        ->middleware('throttle:ai')
        ->whereNumber('workflow')
        ->name('workflows.execute');
});

/*
| Configuration: admins.
*/
Route::middleware(['auth:sanctum', 'throttle:api', 'role:admin', 'workspace:required'])->group(function (): void {
    Route::delete('/knowledge/{document}', [KnowledgeController::class, 'destroy'])->whereNumber('document')->name('knowledge.destroy');
    Route::post('/workflows', [WorkflowController::class, 'store'])->name('workflows.store');
    Route::put('/workflows/{workflow}', [WorkflowController::class, 'update'])->whereNumber('workflow')->name('workflows.update');
    Route::post('/workflows/{workflow}/webhook', [WorkflowController::class, 'renewWebhook'])->whereNumber('workflow')->name('workflows.renew-webhook');
});
