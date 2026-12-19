<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WaWebhookController;
use App\Http\Controllers\Api\Webhooks\AircallWebhookController;

use App\Http\Controllers\WaSendController;
use App\Http\Controllers\SseController;
#use App\Http\Controllers\WaSendTemplateController;
use App\Http\Controllers\Api\ConversationAnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\ConversationAssignController;

use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\AgentAnalyticsController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\BootstrapController;
use App\Http\Controllers\Api\ContactsController; // Thishan 2025/09/06
use App\Http\Controllers\Api\ContactNoteController; // Thishan 2025/09/06
use App\Http\Controllers\Api\ContactOptInController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\ContactTimelineController;
use App\Http\Controllers\Api\ContactAcademyController;
use App\Http\Controllers\Api\ContactStudentController;
use App\Http\Controllers\Api\CrmContactOverviewController;
use App\Http\Controllers\Api\CrmContactTimelineController;
use App\Http\Controllers\Api\CrmContactOrdersController;
use App\Http\Controllers\Api\CrmOrderImportController;
use App\Http\Controllers\Api\CrmOrderImportRowsController;
use App\Http\Controllers\Api\LeadCaptureController;
use App\Http\Controllers\Api\Admin\{
    DepartmentsController,
    AgentsController,
    TemplatesController,
    QuickRepliesController,
    AiBotSettingsController,
    CallSettingsController,
    ClassSessionsController,
    CatalogController,
    SalesController,
    PaymentsController,
    PlansController,
    BookingsController,
    CompaniesController,
    BusinessReportsController
}; // Thishan 2025/09/06
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\LogistiContactController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\TemplateSendController;
use App\Http\Controllers\Api\MarketingDashboardController;
use App\Http\Controllers\Api\CallController;

Route::middleware('auth:sanctum')->get('/me', [AuthController::class, 'me']);
Route::post('/token', [AuthController::class, 'token']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/internal/logisti/clear-customer-chat', \App\Http\Controllers\Api\Internal\LogistiChatResetController::class)->middleware('throttle:20,1');

Route::get('/webhook/whatsapp', [WaWebhookController::class, 'verify']);
Route::post('/webhook/whatsapp', [WaWebhookController::class, 'handle'])
    ->middleware(['webhook.signature', 'webhook.rate_limit']);
Route::post('/webhook/aircall', [AircallWebhookController::class, 'handle'])
    ->middleware(['webhook.rate_limit']);
/*
Route::get('/webhook/whatsapp', function (Request $request) {
    Log::info('WhatsApp GET Webhook received', [
        'headers' => $request->headers->all(),
        'query'   => $request->query(),
        'body'    => $request->all(),
        'raw'     => $request->getContent(), // raw JSON payload
    ]);

    // Respond with 200 so Meta doesn’t retry
    return response()->json(['status' => 'ok']);
});

Route::post('/webhook/whatsapp', function (Request $request) {
    Log::info('WhatsApp POST Webhook received', [
        'headers' => $request->headers->all(),
        'query'   => $request->query(),
        'body'    => $request->all(),
        'raw'     => $request->getContent(), // raw JSON payload
    ]);

    // Respond with 200 so Meta doesn’t retry
    return response()->json(['status' => 'ok']);
});

*/

#Route::post('/wa/send-template', [WaSendTemplateController::class, 'send']);
Route::get('/sse/conversations/{conversation}', [SseController::class, 'stream']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/wa/send-text', [WaSendController::class, 'text'])->middleware('requirePermission:panel.reply');
    Route::post('/rental/conversations/{conversation}/document-request', [\App\Http\Controllers\Api\RentalDocumentRequestController::class, 'store'])->middleware('requirePermission:panel.reply');
    Route::get('/rental/conversations/{conversation}/document-request', [\App\Http\Controllers\Api\RentalDocumentRequestController::class, 'show'])->middleware('requirePermission:panel.reply');
    Route::delete('/rental/conversations/{conversation}/document-request', [\App\Http\Controllers\Api\RentalDocumentRequestController::class, 'stop'])->middleware('requirePermission:panel.reply'); // {conversation_id|to, text}
    Route::post('/wa/react', [WaSendController::class, 'react'])->middleware('requirePermission:panel.reply');
    Route::post('/wa/send-media', [WaSendController::class, 'media'])->middleware('requirePermission:panel.reply');
    Route::post('/wa/send-note', [NoteController::class, 'store'])->middleware('requirePermission:panel.reply');
    Route::post('/wa/forward', [WaSendController::class, 'forward'])->middleware('requirePermission:panel.reply'); // Forward message
    Route::post('/wa/interactive-list-auto', [WaSendController::class, 'interactiveListAuto'])->middleware('requirePermission:panel.reply'); // {conversation_id|to, text}
});




Route::get('/templates', [TemplateController::class, 'index']); // dropdown source
Route::middleware('api.key')->post('/external/send-template', [TemplateSendController::class, 'send']);

Route::middleware('api.key')->get('/external/conversations', [MarketingDashboardController::class, 'index']);
Route::middleware('api.key')->get('/external/search-customers', [MarketingDashboardController::class, 'search']);
Route::middleware('api.key')->get('/external/templates', [TemplateController::class, 'index']);
Route::middleware('api.key')->get('/external/agents', [AgentController::class, 'index']);
Route::middleware('api.key')->get('/external/departments', [DepartmentController::class, 'index']);
Route::middleware('api.key')->get('/external/template-usage', [MarketingDashboardController::class, 'templateUsage']);
Route::middleware('api.key')->get('/external/message-totals', [MarketingDashboardController::class, 'messageTotals']);
Route::middleware('api.key')->post('/external/lead-capture', [LeadCaptureController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {
    Route::patch('/me', [AuthController::class, 'updateProfile']);
    Route::post('/me/avatar', [AuthController::class, 'updateAvatar']);
    Route::post('/status', [AuthController::class, 'status']);
    Route::get('/bootstrap', [BootstrapController::class, 'index']);

    Route::get('/conversations', [ConversationController::class, 'index'])->middleware('requirePermission:panel.inbox.view');
    Route::post('/conversations/{conversation}/resolve', [ConversationController::class, 'resolve'])->middleware('requirePermission:panel.reply');
    Route::get('/conversations/{conversation}/messages', [MessageController::class, 'index'])->middleware('requirePermission:panel.inbox.view');
    Route::get('/media/{media}', [MessageController::class, 'media'])->middleware('requirePermission:panel.inbox.view');
    Route::post('/conversations/{conversation}/read', [MessageController::class, 'markRead'])->middleware('requirePermission:panel.inbox.view'); // NEW
    Route::get('/conversations/{conversation}/timeline', [ConversationAnalyticsController::class, 'timeline'])->middleware('requirePermission:panel.inbox.view');
    Route::get('/conversations/{conversation}/metrics', [ConversationAnalyticsController::class, 'metrics'])->middleware('requirePermission:panel.inbox.view');
    Route::post('/conversations/{conversation}/tags', [ConversationController::class, 'tags'])
        ->middleware(['requireFeature:PANEL_TAGS', 'requirePermission:panel.tags.manage']); // NEW
    Route::post('/conversations/{conversation}/pin', [ConversationController::class, 'pin'])->middleware('requirePermission:panel.inbox.view'); // Thishan
    Route::post('/conversations/{conversation}/unpin', [ConversationController::class, 'unpin'])->middleware('requirePermission:panel.inbox.view'); // Thishan
    Route::post('/conversations/{conversation}/unread', [ConversationController::class, 'markUnread'])->middleware('requirePermission:panel.inbox.view'); // Thishan
    Route::post('/conversations/{conversation}/onhold', [ConversationController::class, 'onhold'])->middleware('requirePermission:panel.inbox.view'); // Thishan
    Route::get('/conversations/{conversation_id}/internal-notes', [ConversationController::class, 'internalNotes'])->middleware('requirePermission:panel.inbox.view'); // Thishan 2025/11/18
    Route::post('/messages/{message}/pin', [MessageController::class, 'pin'])->middleware('requirePermission:panel.inbox.view'); // Thishan
    Route::post('/messages/{message}/unpin', [MessageController::class, 'unpin'])->middleware('requirePermission:panel.inbox.view'); // Thishan
    Route::post('/wa/send-template', [WaSendController::class, 'template'])->middleware('requirePermission:panel.reply');
    Route::get('/messages/{message}/system-messages', [MessageController::class, 'systemMessages']); // Thishan 2025/10/21
    Route::post('/notify', [App\Http\Controllers\Api\NotifyController::class, 'notify'])->middleware('requirePermission:panel.reply'); // Thishan 2025/11/12
    Route::get('/messages/reply-timed-out', [MessageController::class, 'replyTimedOutMessages']); // Thishan 2025/12/11
    Route::get('/messages/assignment', [MessageController::class, 'assignmentMessages']); // Thishan 2025/12/11
    Route::get('/messages/transfer', [MessageController::class, 'transferMessages']); // Thishan 2025/12/11

    Route::middleware('requirePermission:admin.catalog.manage')->group(function () {
        Route::get('/admin/companies', [CompaniesController::class, 'index'])->middleware('requirePermission:admin.tenants.manage');
        Route::post('/admin/companies', [CompaniesController::class, 'store'])->middleware('requirePermission:admin.tenants.manage');
        Route::put('/admin/companies/{company}', [CompaniesController::class, 'update'])->middleware('requirePermission:admin.tenants.manage');
        Route::patch('/admin/companies/{company}', [CompaniesController::class, 'update'])->middleware('requirePermission:admin.tenants.manage');
        Route::delete('/admin/companies/{company}', [CompaniesController::class, 'destroy'])->middleware('requirePermission:admin.tenants.manage');

        Route::get('/admin/class-sessions', [ClassSessionsController::class, 'index']);
        Route::post('/admin/class-sessions', [ClassSessionsController::class, 'store']);
        Route::put('/admin/class-sessions/{classSession}', [ClassSessionsController::class, 'update']);
        Route::patch('/admin/class-sessions/{classSession}', [ClassSessionsController::class, 'update']);
        Route::delete('/admin/class-sessions/{classSession}', [ClassSessionsController::class, 'destroy']);

        Route::get('/admin/catalog/courses', [CatalogController::class, 'courses']);
        Route::post('/admin/catalog/courses', [CatalogController::class, 'storeCourse']);
        Route::put('/admin/catalog/courses/{academyCourse}', [CatalogController::class, 'updateCourse']);
        Route::patch('/admin/catalog/courses/{academyCourse}', [CatalogController::class, 'updateCourse']);
        Route::delete('/admin/catalog/courses/{academyCourse}', [CatalogController::class, 'destroyCourse']);

        Route::get('/admin/catalog/packages', [CatalogController::class, 'packages']);
        Route::post('/admin/catalog/packages', [CatalogController::class, 'storePackage']);
        Route::put('/admin/catalog/packages/{academyPackage}', [CatalogController::class, 'updatePackage']);
        Route::patch('/admin/catalog/packages/{academyPackage}', [CatalogController::class, 'updatePackage']);
        Route::delete('/admin/catalog/packages/{academyPackage}', [CatalogController::class, 'destroyPackage']);

        Route::get('/admin/plans', [PlansController::class, 'index']);
        Route::post('/admin/plans', [PlansController::class, 'store']);
        Route::put('/admin/plans/{academyPlan}', [PlansController::class, 'update']);
        Route::patch('/admin/plans/{academyPlan}', [PlansController::class, 'update']);
        Route::delete('/admin/plans/{academyPlan}', [PlansController::class, 'destroy']);
    });

    Route::middleware('requirePermission:admin.sales.manage')->group(function () {
        Route::get('/admin/sales', [SalesController::class, 'index']);
        Route::post('/admin/sales', [SalesController::class, 'store']);
        Route::put('/admin/sales/{academySale}', [SalesController::class, 'update']);
        Route::patch('/admin/sales/{academySale}', [SalesController::class, 'update']);
        Route::delete('/admin/sales/{academySale}', [SalesController::class, 'destroy']);
    });

    Route::middleware('requirePermission:admin.payments.manage')->group(function () {
        Route::get('/admin/payments', [PaymentsController::class, 'index']);
        Route::post('/admin/payments', [PaymentsController::class, 'store']);
        Route::put('/admin/payments/{academyPayment}', [PaymentsController::class, 'update']);
        Route::patch('/admin/payments/{academyPayment}', [PaymentsController::class, 'update']);
        Route::delete('/admin/payments/{academyPayment}', [PaymentsController::class, 'destroy']);
    });

    Route::middleware('requirePermission:admin.bookings.manage')->group(function () {
        Route::get('/admin/bookings', [BookingsController::class, 'index']);
        Route::post('/admin/bookings', [BookingsController::class, 'store']);
        Route::put('/admin/bookings/{academyBooking}', [BookingsController::class, 'update']);
        Route::patch('/admin/bookings/{academyBooking}', [BookingsController::class, 'update']);
        Route::delete('/admin/bookings/{academyBooking}', [BookingsController::class, 'destroy']);
    });

    Route::get('/admin/business-reports/summary', [BusinessReportsController::class, 'summary'])
        ->middleware('requirePermission:crm.reports.view');


    //Assignment
    Route::post('/conversations/{conversation}/assign',   [ConversationAssignController::class, 'assign'])->middleware('requirePermission:panel.assign');
    Route::post('/conversations/{conversation}/unassign', [ConversationAssignController::class, 'unassign'])->middleware('requirePermission:panel.assign');
    Route::post('/conversations/{conversation}/transfer', [ConversationAssignController::class, 'transferQueue'])->middleware('requirePermission:panel.assign');
    Route::get('/agents',                                 [ConversationAssignController::class, 'agents'])->middleware('requirePermission:panel.assign');

    Route::get('/all-agents',                                 [AgentController::class, 'index']);
    Route::post('/change-agent-status',                                 [AgentController::class, 'changeStatus']);
    Route::get('/agent-analytics', [AgentController::class, 'getAgentAnalytics'])->middleware('requirePermission:crm.reports.view');
    Route::get('/agent-analytics/{agentId}', [AgentController::class, 'getAgentAnalytics'])->middleware('requirePermission:crm.reports.view');


    Route::middleware('requireFeature:CRM_CONTACTS')->group(function () {
        Route::middleware('requirePermission:crm.contacts.view')->group(function () {
            Route::get('/contacts', [ContactsController::class, 'index']);
            Route::get('/contacts/{contact}', [ContactsController::class, 'show']);
            Route::get('/contacts/{contact}/students', [ContactStudentController::class, 'index']);
            Route::get('/contacts/{contact}/academy/options', [ContactAcademyController::class, 'options']);
            Route::get('/contacts/new/today', [ContactsController::class, 'newContacts']); // Thishan 2026/01/14
            Route::get('/contacts/{contact}/messages', [ContactsController::class, 'messages']); // Thishan 2025/09/08
            Route::get('/contacts/{contact}/internal-notes', [ContactsController::class, 'internalNotes']); // Thishan 2025/11/18
            Route::get('/contacts/{contact}/media', [ContactsController::class, 'media']); // Thishan 2025/09/19
            Route::get('/contacts/{contact}/vehicles', [ContactsController::class, 'vehicles']);
            Route::get('/contacts/{contact}/shipments', [ContactsController::class, 'shipments']);
        });

        Route::middleware('requirePermission:crm.contacts.create')->group(function () {
            Route::post('/contacts', [ContactsController::class, 'store']);
        });

        Route::middleware('requirePermission:crm.contacts.update')->group(function () {
            Route::put('/contacts/{contact}', [ContactsController::class, 'update']);
            Route::patch('/contacts/{contact}', [ContactsController::class, 'update']);
            Route::post('/contacts/{contact}/students', [ContactStudentController::class, 'store']);
            Route::patch('/contacts/{contact}/students/{student}', [ContactStudentController::class, 'update']);
            Route::delete('/contacts/{contact}/students/{student}', [ContactStudentController::class, 'destroy']);
            Route::post('/contacts/{contact}/academy/bookings', [ContactAcademyController::class, 'storeBooking']);
            Route::patch('/contacts/{contact}/academy/bookings/{academyBooking}', [ContactAcademyController::class, 'updateBooking']);
            Route::post('/contacts/{contact}/academy/payments', [ContactAcademyController::class, 'storePayment']);
            Route::patch('/contacts/{contact}/academy/payments/{academyPayment}', [ContactAcademyController::class, 'updatePayment']);
        });

        Route::middleware('requirePermission:crm.contacts.delete')->group(function () {
            Route::delete('/contacts/{contact}', [ContactsController::class, 'destroy']);
        });
    });

    Route::middleware('requireFeature:CRM_NOTES')->group(function () {
        Route::middleware('requirePermission:crm.notes.view')->group(function () {
            Route::get('/contacts/{contact}/notes', [ContactNoteController::class, 'index']);
            Route::get('/contacts/{contact}/notes/{note}', [ContactNoteController::class, 'show']);
        });
        Route::middleware('requirePermission:crm.notes.create')->group(function () {
            Route::post('/contacts/{contact}/notes', [ContactNoteController::class, 'store']);
            Route::put('/contacts/{contact}/notes/{note}', [ContactNoteController::class, 'update']);
            Route::patch('/contacts/{contact}/notes/{note}', [ContactNoteController::class, 'update']);
            Route::delete('/contacts/{contact}/notes/{note}', [ContactNoteController::class, 'destroy']);
        });
    });

    Route::middleware('requireFeature:CRM_OPT_INS')->group(function () {
        Route::middleware('requirePermission:crm.optins.manage')->group(function () {
            Route::get('/contacts/{contact}/opt-ins', [ContactOptInController::class, 'index']);
            Route::post('/contacts/{contact}/opt-ins', [ContactOptInController::class, 'store']);
        });
    });

    Route::middleware('requireFeature:CRM_LEADS')->group(function () {
        Route::middleware('requirePermission:crm.leads.view')->group(function () {
            Route::get('/leads', [LeadController::class, 'index']);
        });

        Route::middleware('requirePermission:crm.leads.create')->group(function () {
            Route::post('/leads', [LeadController::class, 'store']);
            Route::post('/crm/conversations/{conversation}/link-lead', [LeadController::class, 'linkConversation']);
        });

        Route::middleware('requirePermission:crm.leads.update')->group(function () {
            Route::put('/leads/{lead}', [LeadController::class, 'update']);
            Route::patch('/leads/{lead}', [LeadController::class, 'update']);
            Route::post('/leads/{lead}/move-stage', [LeadController::class, 'moveStage'])->middleware('requirePermission:crm.leads.move_stage');
        });
    });

    Route::middleware(['requireFeature:CRM_PIPELINE', 'requirePermission:crm.leads.view'])->group(function () {
        Route::get('/pipeline', [LeadController::class, 'pipeline']);
    });

    Route::middleware(['requireFeature:CRM_SOURCES', 'requirePermission:crm.leads.view'])->group(function () {
        Route::get('/lead-sources', [LeadController::class, 'sources']);
    });

    Route::middleware('requireFeature:CRM_ACTIVITIES')->group(function () {
        Route::middleware('requirePermission:crm.activities.view')->group(function () {
            Route::get('/activities', [ActivityController::class, 'index']);
            Route::get('/crm/activities', [ActivityController::class, 'index']);
        });

        Route::middleware('requirePermission:crm.activities.create')->group(function () {
            Route::post('/activities', [ActivityController::class, 'store']);
            Route::post('/crm/activities', [ActivityController::class, 'store']);
        });

        Route::middleware('requirePermission:crm.activities.complete')->group(function () {
            Route::post('/activities/{activity}/complete', [ActivityController::class, 'complete']);
            Route::patch('/crm/activities/{activity}/complete', [ActivityController::class, 'complete']);
        });
    });

    Route::middleware(['requireFeature:CRM_TIMELINE', 'requirePermission:crm.timeline.view'])->group(function () {
        Route::get('/contacts/{contact}/timeline', [ContactTimelineController::class, 'index']);
        Route::get('/crm/contacts/{contact}/timeline', [CrmContactTimelineController::class, 'index']);
    });

    Route::middleware(['requireFeature:CRM_CONTACTS', 'requirePermission:crm.contacts.view'])->group(function () {
        Route::get('/crm/contacts/{contact}/overview', [CrmContactOverviewController::class, 'show']);
    });

    Route::middleware(['requireFeature:CRM_CONTACTS', 'requirePermission:crm.orders.view'])->group(function () {
        Route::get('/crm/contacts/{contact}/orders', [CrmContactOrdersController::class, 'index']);
        Route::get('/crm/orders/import-rows', [CrmOrderImportRowsController::class, 'index']);
    });

    Route::middleware(['requireFeature:CRM_CONTACTS', 'requirePermission:crm.orders.import'])->group(function () {
        Route::post('/crm/orders/import', [CrmOrderImportController::class, 'store']);
        Route::post('/crm/orders/import-rows/{row}/retry', [CrmOrderImportRowsController::class, 'retry']);
    });

    Route::get('/team', [TeamController::class, 'index'])->middleware('requirePermission:panel.inbox.view');
    Route::get('/tags', [TagController::class, 'index'])->middleware(['requireFeature:PANEL_TAGS', 'requirePermission:panel.inbox.view']); 
    Route::get('/departments', [DepartmentController::class, 'index']);
    Route::get('/orders', [OrderController::class, 'index']); // Thishan 2025/09/13
    Route::get('/customers/{mobile}', [CustomerController::class, 'findByMobile']);
    Route::get('/rental/vehicles', [LogistiContactController::class, 'rentalVehicles'])->middleware('requirePermission:panel.inbox.view');
    Route::post('/rental/requests', [LogistiContactController::class, 'rentalBooking'])->middleware('requirePermission:panel.reply');
    Route::post('/rental/vehicle-messages', [\App\Http\Controllers\Api\RentalVehicleMessageController::class, 'send'])->middleware('requirePermission:panel.reply');
    Route::get('/rental/vehicles/{vehicle}/availability', [LogistiContactController::class, 'rentalAvailability'])->middleware('requirePermission:panel.inbox.view');
    Route::get('/rental/customer', [LogistiContactController::class, 'rentalCustomer'])->middleware('requirePermission:panel.inbox.view');
    Route::get('/rental/documents/{document}', [LogistiContactController::class, 'rentalDocument'])->middleware('requirePermission:panel.inbox.view');
    Route::get('/logisti/contact', [LogistiContactController::class, 'show']);
    Route::get('/logisti/ai-agents', [LogistiContactController::class, 'aiAgents']);
    Route::get('/logisti/workflows', [LogistiContactController::class, 'workflows']);
        Route::get('/admin/quick-replies', [QuickRepliesController::class, 'index']);

    // Thishan - 2025/09/06
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/maestro-setup', [\App\Http\Controllers\Api\Admin\MaestroSetupController::class, 'show']);
        Route::put('/maestro-setup', [\App\Http\Controllers\Api\Admin\MaestroSetupController::class, 'update']);
        Route::get('/departments', [DepartmentsController::class, 'index']);
        Route::post('/departments', [DepartmentsController::class, 'store']);
        Route::put('/departments/{department}', [DepartmentsController::class, 'update']);
        Route::delete('/departments/{department}', [DepartmentsController::class, 'destroy']);

        Route::get('/agents', [AgentsController::class, 'index']);
        Route::post('/agents', [AgentsController::class, 'store']);
        Route::put('/agents/{user}', [AgentsController::class, 'update']);
        Route::delete('/agents/{user}', [AgentsController::class, 'destroy']);

        Route::get('/templates', [TemplatesController::class, 'index']);
        Route::post('/templates', [TemplatesController::class, 'store']);
        Route::put('/templates/{template}', [TemplatesController::class, 'update']);
        Route::delete('/templates/{template}', [TemplatesController::class, 'destroy']);
        Route::post('/templates/{template}/submit', [TemplatesController::class, 'submit']);
        Route::post('/templates/{template}/refresh', [TemplatesController::class, 'refresh']);
        Route::get('/sync-templates', [TemplatesController::class, 'syncTemplates']);

        Route::post('/quick-replies', [QuickRepliesController::class, 'store']);
        Route::put('/quick-replies/{quick_reply}', [QuickRepliesController::class, 'update']);
        Route::delete('/quick-replies/{quick_reply}', [QuickRepliesController::class, 'destroy']);

        Route::get('/ai/settings', [AiBotSettingsController::class, 'show']);
        Route::put('/ai/settings', [AiBotSettingsController::class, 'update']);
        Route::post('/ai/test-reply', [AiBotSettingsController::class, 'testReply']);

        Route::middleware('requireFeature:OMNI_VOICE_AIRCALL')->group(function () {
            Route::get('/call/settings', [CallSettingsController::class, 'show']);
            Route::put('/call/settings', [CallSettingsController::class, 'update']);
        });
    });

    Route::middleware('requireFeature:OMNI_VOICE_AIRCALL')->group(function () {
        Route::get('/call/runtime-config', [CallController::class, 'runtimeConfig']);
    });
});
