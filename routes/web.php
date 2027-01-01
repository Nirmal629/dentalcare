<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ContentPageController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\OrganizationDashboardController;
use App\Http\Middleware\EnsureOrganizationMembership;
use App\Models\Organization;
use App\Http\Controllers\OrganizationClinicController;
use App\Http\Controllers\OrganizationAccessController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\OrganizationAuditController;
use App\Http\Controllers\PublicAppointmentRequestController;
use App\Http\Controllers\OrganizationAppointmentRequestController;
use App\Http\Middleware\EnsureWorkspaceRole;
use App\Http\Controllers\PatientFollowUpActionController;
use App\Http\Controllers\PatientDirectoryController;
use App\Http\Controllers\PublicLeadController;
use App\Http\Controllers\OrganizationLeadController;

Route::post('/reviews', [\App\Http\Controllers\PublicReviewController::class, 'store'])
    ->middleware('throttle:3,10')->name('reviews.submit');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::get('/patient/login', [AuthenticatedSessionController::class, 'create'])->name('patient.login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/patient/register', [\App\Http\Controllers\Auth\PatientRegistrationController::class, 'create'])->name('patient.register');
    Route::post('/patient/register', [\App\Http\Controllers\Auth\PatientRegistrationController::class, 'store'])->middleware('throttle:3,1')->name('patient.register.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class])->group(function (): void {
    Route::put('/superadmin/analytics', [\App\Http\Controllers\WebsiteAnalyticsController::class, 'update'])
        ->middleware(EnsureWorkspaceRole::class.':super-admin')->name('analytics.update');
    Route::get('/superadmin', \App\Http\Controllers\SuperAdmin\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':super-admin')->name('superadmin.dashboard');
    Route::get('/doctor', \App\Http\Controllers\Doctor\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':doctor')->name('doctor.dashboard');
    Route::get('/frontdesk', \App\Http\Controllers\FrontDesk\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':front-desk')->name('frontdesk.dashboard');
    Route::get('/lead-executive', \App\Http\Controllers\LeadExecutive\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':lead-executive')->name('lead.dashboard');
    Route::get('/seo-executive', \App\Http\Controllers\SeoExecutive\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':seo-executive')->name('seo.dashboard');
    Route::get('/chartered-accountant', \App\Http\Controllers\CharteredAccountant\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':chartered-accountant')->name('accountant.dashboard');
    Route::get('/patient', \App\Http\Controllers\Patient\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':patient')->name('patient.dashboard');
    // Dashboard-prefixed aliases keep every role workspace predictable while retaining legacy links.
    Route::get('/superadmin/dashboard', \App\Http\Controllers\SuperAdmin\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':super-admin')->name('superadmin.home');
    Route::get('/doctor/dashboard', \App\Http\Controllers\Doctor\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':doctor')->name('doctor.home');
    Route::get('/frontdesk/dashboard', \App\Http\Controllers\FrontDesk\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':front-desk')->name('frontdesk.home');
    Route::get('/lead-executive/dashboard', \App\Http\Controllers\LeadExecutive\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':lead-executive')->name('lead.home');
    Route::get('/seo-executive/dashboard', \App\Http\Controllers\SeoExecutive\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':seo-executive')->name('seo.home');
    Route::get('/chartered-accountant/dashboard', \App\Http\Controllers\CharteredAccountant\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':chartered-accountant')->name('accountant.home');
    Route::get('/patient/dashboard', \App\Http\Controllers\Patient\DashboardController::class)->middleware(EnsureWorkspaceRole::class.':patient')->name('patient.home');
    Route::get('/patient/{section}', \App\Http\Controllers\Patient\DashboardController::class)
        ->whereIn('section', ['appointments', 'consultations', 'treatments', 'prescriptions', 'products', 'invoices'])
        ->middleware(EnsureWorkspaceRole::class.':patient')->name('patient.section');
    Route::post('/patient/orders', [\App\Http\Controllers\Patient\OrderController::class, 'store'])
        ->middleware(EnsureWorkspaceRole::class.':patient')->name('patient.orders.store');
    Route::get('/patient/orders', [\App\Http\Controllers\Patient\OrderController::class, 'index'])
        ->middleware(EnsureWorkspaceRole::class.':patient')->name('patient.orders.index');
    Route::get('/patient/orders/{reference}', [\App\Http\Controllers\Patient\OrderController::class, 'show'])
        ->whereUuid('reference')->middleware(EnsureWorkspaceRole::class.':patient')->name('patient.orders.show');
    Route::get('/doctor/waiting', [\App\Http\Controllers\Doctor\DashboardController::class, 'waiting'])->middleware(EnsureWorkspaceRole::class.':doctor')->name('doctor.waiting');
    Route::get('/doctor/{organization:slug}/appointments/{appointmentRequest}/consultation', [\App\Http\Controllers\Doctor\ConsultationController::class, 'edit'])
        ->middleware([EnsureWorkspaceRole::class.':doctor', EnsureOrganizationMembership::class, 'organization.permission:consultations.manage'])->name('doctor.consultations.edit');
    Route::post('/doctor/{organization:slug}/appointments/{appointmentRequest}/consultation', [\App\Http\Controllers\Doctor\ConsultationController::class, 'store'])
        ->middleware([EnsureWorkspaceRole::class.':doctor', EnsureOrganizationMembership::class, 'organization.permission:consultations.manage'])->name('doctor.consultations.store');
Route::get('/doctor/consultations/{organization:slug}/{appointmentRequest}/print', [\App\Http\Controllers\Doctor\ConsultationController::class, 'print'])
    ->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureWorkspaceRole::class.':doctor',EnsureOrganizationMembership::class,'organization.permission:consultations.manage'])->name('doctor.consultations.print');
    Route::post('/frontdesk/{organization:slug}/appointments/{appointmentRequest}/check-in', [\App\Http\Controllers\OrganizationAppointmentRequestController::class, 'checkIn'])
        ->middleware([EnsureWorkspaceRole::class.':front-desk|super-admin', EnsureOrganizationMembership::class, 'organization.permission:appointments.checkin'])->name('frontdesk.appointments.checkin');
});
Route::prefix('/book/{organization:slug}/{clinic:slug}')->name('appointments.')->group(function (): void {
    Route::get('/', [PublicAppointmentRequestController::class, 'create'])->name('create');
    Route::post('/', [PublicAppointmentRequestController::class, 'store'])->middleware('throttle:8,1')->name('store');
    Route::get('/requested/{reference}', [PublicAppointmentRequestController::class, 'requested'])->name('requested');
});
Route::get('/follow-up/{organization:slug}/{appointmentRequest}/manage', [PatientFollowUpActionController::class, 'show'])->middleware('signed:relative')->name('appointments.followups.manage');
Route::post('/follow-up/{organization:slug}/{appointmentRequest}/cancel', [PatientFollowUpActionController::class, 'cancel'])->middleware('signed:relative')->name('appointments.followups.cancel');
Route::post('/follow-up/{organization:slug}/{appointmentRequest}/reschedule', [PatientFollowUpActionController::class, 'reschedule'])->middleware('signed:relative')->name('appointments.followups.reschedule');
Route::get('/follow-up/updated', [PatientFollowUpActionController::class, 'result'])->name('appointments.followups.result');
Route::post('/website/events', [\App\Http\Controllers\WebsiteAnalyticsController::class, 'store'])
    ->middleware(['signed', 'throttle:90,1'])->name('website.events');
Route::post('/leads', [PublicLeadController::class, 'store'])->middleware('throttle:5,1')->name('leads.store');
Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class])->group(function (): void {
    Route::get('/account/continue', [AuthenticatedSessionController::class, 'dashboard'])->name('mfa.continue');
    Route::get('/account/mfa', [\App\Http\Controllers\Auth\MfaController::class, 'show'])->name('mfa.show');
    Route::post('/account/mfa', [\App\Http\Controllers\Auth\MfaController::class, 'verify'])->middleware('throttle:5,1')->name('mfa.verify');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('password.change.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('password.change.update');
});
Route::get('/workspace/{organization:slug}', OrganizationDashboardController::class)
    ->middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureOrganizationMembership::class])
    ->name('organization.dashboard');
Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureOrganizationMembership::class, 'organization.permission:clinics.manage'])
    ->prefix('/workspace/{organization:slug}/settings/clinics')
    ->name('organization.clinics.')
    ->group(function (): void {
        Route::get('/', [OrganizationClinicController::class, 'index'])->name('index');
        Route::post('/', [OrganizationClinicController::class, 'store'])->name('store');
        Route::put('/{clinic}', [OrganizationClinicController::class, 'update'])->name('update');
    Route::put('/{clinic}/booking-policy', [OrganizationClinicController::class, 'bookingPolicy'])->name('booking-policy');
    Route::post('/availability', [OrganizationClinicController::class, 'availability'])->name('availability');
    Route::put('/availability/{availability}/status', [OrganizationClinicController::class, 'availabilityStatus'])->name('availability.status');
    Route::delete('/availability/{availability}', [OrganizationClinicController::class, 'availabilityDelete'])->name('availability.delete');
    Route::post('/closure', [OrganizationClinicController::class, 'closure'])->name('closure');
    Route::delete('/closure/{closure}', [OrganizationClinicController::class, 'closureDelete'])->name('closure.delete');
    });
Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureOrganizationMembership::class])->prefix('/workspace/{organization:slug}/settings')->name('organization.access.')->group(function (): void {
    Route::get('/access', [OrganizationAccessController::class, 'index'])->middleware('organization.permission:users.manage')->name('index');
    Route::post('/access/roles', [OrganizationAccessController::class, 'storeRole'])->middleware('organization.permission:roles.manage')->name('roles.store');
    Route::put('/access/roles/{role}', [OrganizationAccessController::class, 'updateRole'])->middleware('organization.permission:roles.manage')->name('roles.update');
    Route::post('/access/users', [OrganizationAccessController::class, 'storeUser'])->middleware('organization.permission:users.manage')->name('users.store');
    Route::put('/access/users/{user}', [OrganizationAccessController::class, 'updateUser'])->middleware('organization.permission:users.manage')->name('users.update');
    Route::put('/access/users/{user}/status', [OrganizationAccessController::class, 'setUserStatus'])->middleware('organization.permission:users.manage')->name('users.status');
    Route::get('/audit', OrganizationAuditController::class)->middleware('organization.permission:audit.view')->name('audit');
});
Route::middleware([
    'auth',
    'auth.session',
    \App\Http\Middleware\RequirePasswordChange::class,
    EnsureOrganizationMembership::class,
    \App\Http\Middleware\EnsureWorkspaceRole::class.':super-admin',
    'organization.permission:integrations.manage',
])->prefix('/workspace/{organization:slug}/settings/integrations')->name('organization.integrations.')->group(function (): void {
    Route::get('/', [\App\Http\Controllers\IntegrationManagementController::class, 'index'])->name('index');
    Route::put('/{integrationKey}', [\App\Http\Controllers\IntegrationManagementController::class, 'update'])->name('update');
    Route::post('/{integrationKey}/executions/{execution}/retry', [\App\Http\Controllers\IntegrationManagementController::class, 'retry'])->whereNumber('execution')->name('retry');
    Route::post('/{integrationKey}/test', [\App\Http\Controllers\IntegrationManagementController::class, 'testConnection'])->name('test');
});
Route::middleware([
    'auth',
    'auth.session',
    \App\Http\Middleware\RequirePasswordChange::class,
    EnsureOrganizationMembership::class,
    'organization.permission:clinics.manage',
])->prefix('/workspace/{organization:slug}/publishing')->name('organization.publishing.')->group(function (): void {
    Route::get('/', [\App\Http\Controllers\SocialPublishingController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\SocialPublishingController::class, 'store'])->name('store');
    Route::get('/{post}/video', [\App\Http\Controllers\SocialPublishingController::class, 'video'])->whereNumber('post')->name('video');
    Route::post('/{post}/submit', [\App\Http\Controllers\SocialPublishingController::class, 'submit'])->whereNumber('post')->name('submit');
    Route::post('/{post}/approve', [\App\Http\Controllers\SocialPublishingController::class, 'approve'])->whereNumber('post')->name('approve');
    Route::post('/{post}/publish', [\App\Http\Controllers\SocialPublishingController::class, 'publish'])->whereNumber('post')->name('publish');
    Route::post('/{post}/targets/{target}/retry', [\App\Http\Controllers\SocialPublishingController::class, 'retry'])
        ->whereNumber('post')->whereIn('target', ['youtube', 'instagram', 'website'])->name('retry');
});
Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureOrganizationMembership::class, 'organization.permission:appointments.view'])
    ->prefix('/workspace/{organization:slug}/appointments')->name('organization.appointments.')
    ->group(function (): void {
        Route::get('/', [OrganizationAppointmentRequestController::class, 'index'])->name('index');
        Route::put('/{appointmentRequest}', [OrganizationAppointmentRequestController::class, 'update'])->name('update');
    });

Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureOrganizationMembership::class])
    ->prefix('/workspace/{organization:slug}/patients')->name('organization.patients.')
    ->group(function (): void {
        Route::get('/', [PatientDirectoryController::class, 'index'])->middleware('organization.permission:patients.view')->name('index');
        Route::get('/create', [PatientDirectoryController::class, 'create'])->middleware('organization.permission:patients.manage')->name('create');
        Route::post('/', [PatientDirectoryController::class, 'store'])->middleware('organization.permission:patients.manage')->name('store');
        Route::get('/{patient}', [PatientDirectoryController::class, 'show'])->middleware('organization.permission:patients.view')->name('show');
        Route::put('/{patient}/portal', [PatientDirectoryController::class, 'portal'])
            ->middleware(['organization.permission:patients.view','organization.permission:patients.manage','throttle:10,1'])->name('portal');
        Route::put('/{patient}', [PatientDirectoryController::class, 'update'])->middleware('organization.permission:patients.manage')->name('update');
    });

Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureOrganizationMembership::class, 'organization.permission:leads.view'])
    ->prefix('/workspace/{organization:slug}/leads')->name('organization.leads.')
    ->group(function (): void {
        Route::get('/', [OrganizationLeadController::class, 'index'])->name('index');
        Route::put('/routing/{clinic}', [OrganizationLeadController::class, 'routing'])->middleware('organization.permission:leads.manage')->name('routing');
        Route::get('/{lead}', [OrganizationLeadController::class, 'show'])->name('show');
        Route::put('/{lead}/assignment', [OrganizationLeadController::class, 'assign'])->middleware('organization.permission:leads.manage')->name('assign');
        Route::post('/{lead}/calls', [OrganizationLeadController::class, 'logCall'])->middleware('organization.permission:leads.manage')->name('calls.store');
    });

Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureOrganizationMembership::class, 'organization.permission:editorial.view'])
    ->prefix('/workspace/{organization:slug}/editorial')->name('organization.editorial.')
    ->controller(\App\Http\Controllers\EditorialArticleController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('organization.permission:editorial.draft')->name('store');
        Route::put('/{article}', 'update')->whereNumber('article')->middleware('organization.permission:editorial.draft')->name('update');
        Route::post('/{article}/submit', 'submit')->whereNumber('article')->middleware('organization.permission:editorial.draft')->name('submit');
        Route::post('/{article}/approve', 'approve')->whereNumber('article')->middleware('organization.permission:editorial.review')->name('approve');
        Route::post('/{article}/reject', 'reject')->whereNumber('article')->middleware('organization.permission:editorial.review')->name('reject');
        Route::post('/{article}/publish', 'publish')->whereNumber('article')->middleware('organization.permission:editorial.review')->name('publish');
    });

Route::get('/', HomeController::class)->name('home');
Route::get('/appointments/{organization:slug}/{clinic:slug}/slots', [PublicAppointmentRequestController::class, 'slots'])->name('appointments.slots');
Route::get('/appointments/{organization:slug}/{clinic:slug}/calendar', [\App\Http\Controllers\AvailabilityCalendarController::class,'public'])->name('appointments.calendar');
Route::get('/appointments/{organization:slug}/{clinic:slug}/calendar/events', [\App\Http\Controllers\AvailabilityCalendarController::class,'events'])->name('appointments.calendar.events');
Route::get('/workspace/{organization:slug}/clinics/{clinic:slug}/calendar', [\App\Http\Controllers\AvailabilityCalendarController::class,'workspace'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,\App\Http\Middleware\EnsureOrganizationMembership::class])->name('organization.calendar');
Route::get('/about/', [ContentPageController::class, 'about'])->name('about');
Route::get('/services/', [ContentPageController::class, 'services'])->name('services');
Route::get('/service/{slug}/', [ContentPageController::class, 'service'])->name('service.show');
Route::get('/gallery/', [ContentPageController::class, 'gallery'])->name('gallery');
Route::get('/locations/', [ContentPageController::class, 'locations'])->name('locations');
Route::get('/location/{slug}/', [ContentPageController::class, 'location'])->name('location.show');
Route::get('/blog/', [ContentPageController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}/', [ContentPageController::class, 'guide'])->where('slug', '[a-z0-9-]+')->name('blog.guides.show');
Route::get('/blog/reels/{slug}', [ContentPageController::class, 'reel'])->name('reels.show');
Route::get('/our-products/', \App\Http\Controllers\PublicProductController::class)->name('products.public');
Route::get('/contact/', [ContentPageController::class, 'contact'])->name('contact');
Route::get('/robots.txt', [\App\Http\Controllers\PublicSeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [\App\Http\Controllers\PublicSeoController::class, 'sitemap'])->name('sitemap');
Route::middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:seo.view'])->prefix('/workspace/{organization:slug}/seo')->name('seo.pipeline.')->group(function(){Route::get('/',[\App\Http\Controllers\SeoPipelineController::class,'index'])->name('index');Route::post('/keywords',[\App\Http\Controllers\SeoPipelineController::class,'keyword'])->middleware('organization.permission:seo.manage')->name('keyword');Route::post('/signals',[\App\Http\Controllers\SeoPipelineController::class,'signal'])->middleware('organization.permission:seo.manage')->name('signal');Route::put('/signals/{signal}',[\App\Http\Controllers\SeoPipelineController::class,'review'])->whereNumber('signal')->middleware('organization.permission:seo.manage')->name('review');});
Route::put('/workspace/{organization:slug}/seo/keywords/{keyword}', [\App\Http\Controllers\SeoPipelineController::class, 'updateKeyword'])
    ->middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureOrganizationMembership::class, 'organization.permission:seo.manage'])
    ->whereNumber('keyword')->name('seo.pipeline.keyword.update');
Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureOrganizationMembership::class, 'organization.permission:seo.propose'])
    ->prefix('/workspace/{organization:slug}/seo/proposals')->name('seo.proposals.')->group(function () {
        Route::post('/', [\App\Http\Controllers\SeoPageProposalController::class, 'store'])->name('store');
        Route::put('/{proposal}', [\App\Http\Controllers\SeoPageProposalController::class, 'update'])->whereNumber('proposal')->name('update');
        Route::post('/{proposal}/submit', [\App\Http\Controllers\SeoPageProposalController::class, 'submit'])->whereNumber('proposal')->name('submit');
        Route::post('/{proposal}/review', [\App\Http\Controllers\SeoPageProposalController::class, 'review'])->whereNumber('proposal')->name('review');
        Route::post('/{proposal}/publish', [\App\Http\Controllers\SeoPageProposalController::class, 'publish'])->whereNumber('proposal')->name('publish');
        Route::post('/{proposal}/revert', [\App\Http\Controllers\SeoPageProposalController::class, 'revert'])->whereNumber('proposal')->name('revert');
        Route::put('/{proposal}/outcome', [\App\Http\Controllers\SeoPageProposalController::class, 'outcome'])->whereNumber('proposal')->name('outcome');
    });



Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureOrganizationMembership::class, 'organization.permission:payments.view'])
    ->prefix('/workspace/{organization:slug}/payments')->name('payments.')->controller(\App\Http\Controllers\VisitPaymentController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/visits/{visit}/charge', 'charge')->whereNumber('visit')->middleware('organization.permission:payments.collect')->name('charge');
        Route::post('/visits/{visit}', 'store')->whereNumber('visit')->middleware('organization.permission:payments.collect')->name('store');
        Route::get('/receipts/{receipt}', 'receipt')->whereUuid('receipt')->name('receipt');
        Route::post('/day-close', [\App\Http\Controllers\PaymentClosingController::class, 'close'])->middleware('organization.permission:payments.collect')->name('day-close');
    });
Route::post('/workspace/{organization:slug}/payments/visits/{visit}/simulate-counter', [\App\Http\Controllers\CounterPaymentSimulationController::class, 'store'])
    ->whereNumber('visit')->middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class,
        EnsureOrganizationMembership::class, 'organization.permission:payments.view',
        'organization.permission:payments.collect', 'throttle:10,1'])->name('payments.simulate-counter');
Route::post('/patient/visits/{visit}/checkout', [\App\Http\Controllers\GatewayController::class, 'checkout'])
    ->whereNumber('visit')->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,
        EnsureWorkspaceRole::class.':patient','throttle:8,1'])->name('patient.checkout');
Route::get('/patient/simulated-checkout/{reference}', [\App\Http\Controllers\GatewayController::class, 'showSimulationCheckout'])
    ->whereUuid('reference')->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,
        EnsureWorkspaceRole::class.':patient'])->name('patient.checkout.simulation.show');
Route::post('/patient/simulated-checkout/{reference}', [\App\Http\Controllers\GatewayController::class, 'simulateCheckout'])
    ->whereUuid('reference')->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,
        EnsureWorkspaceRole::class.':patient','throttle:8,1'])->name('patient.checkout.simulation');
Route::post('/gateway/razorpay/{clinic}', [\App\Http\Controllers\GatewayController::class, 'webhook'])
    ->whereNumber('clinic')->middleware('throttle:120,1')->name('gateway.webhook');
Route::post('/workspace/{organization:slug}/payments/visits/{visit}/reconcile', [\App\Http\Controllers\GatewayController::class, 'reconcile'])
    ->whereNumber('visit')->middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class,
        EnsureOrganizationMembership::class, 'organization.permission:payments.view',
        'organization.permission:payments.collect', 'throttle:10,1'])->name('payments.reconcile');
Route::get('/workspace/{organization:slug}/payments/export', \App\Http\Controllers\PaymentExportController::class)
    ->middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class,
        EnsureOrganizationMembership::class, 'organization.permission:payments.export', 'throttle:10,1'])
    ->name('payments.export');
Route::middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:loyalty.view'])->prefix('/workspace/{organization:slug}/loyalty')->name('loyalty.')->group(function(){Route::get('/',[\App\Http\Controllers\LoyaltyController::class,'index'])->name('index');Route::put('/',[\App\Http\Controllers\LoyaltyController::class,'update'])->middleware('organization.permission:loyalty.manage')->name('update');});
Route::get('/unsubscribe/{token}', [\App\Http\Controllers\MessageController::class,'unsubscribe'])->whereUuid('token')->name('messages.unsubscribe');
Route::middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:messages.view'])->prefix('/workspace/{organization:slug}/messages')->name('messages.')->group(function(){Route::get('/',[\App\Http\Controllers\MessageController::class,'index'])->name('index');Route::post('/templates',[\App\Http\Controllers\MessageController::class,'template'])->middleware('organization.permission:messages.manage')->name('template');Route::post('/templates/{template}/queue',[\App\Http\Controllers\MessageController::class,'queue'])->whereNumber('template')->middleware('organization.permission:messages.manage')->name('queue');});
Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class,
    EnsureOrganizationMembership::class, 'organization.permission:products.view'])
    ->prefix('/workspace/{organization:slug}/products')->name('organization.products.')
    ->controller(\App\Http\Controllers\ProductController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/purchases', 'purchases')->name('purchases');
        Route::get('/stock', 'stock')->name('stock.index');
        Route::get('/suppliers', 'suppliers')->name('suppliers');
        Route::post('/', 'store')->middleware('organization.permission:products.manage')->name('store');
        Route::put('/{product}', 'update')->whereNumber('product')->middleware('organization.permission:products.manage')->name('update');
        Route::post('/{product}/stock', 'adjustStock')->whereNumber('product')->middleware('organization.permission:products.manage')->name('stock');
    });
Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class,
    EnsureOrganizationMembership::class, 'organization.permission:payments.view'])
    ->prefix('/workspace/{organization:slug}/product-invoices')->name('product-invoices.')
    ->controller(\App\Http\Controllers\ProductInvoiceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('organization.permission:payments.collect')->name('store');
        Route::get('/{reference}', 'show')->whereUuid('reference')->name('show');
        Route::post('/{reference}/refund', 'refund')->whereUuid('reference')->middleware('organization.permission:payments.collect')->name('refund');
    });
Route::post('/workspace/{organization:slug}/loyalty/redeem',[\App\Http\Controllers\LoyaltyController::class,'redeem'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:loyalty.manage'])->name('loyalty.redeem');
Route::post('/workspace/{organization:slug}/products/purchase',[\App\Http\Controllers\ProductController::class,'purchase'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:products.manage'])->name('organization.products.purchase');
Route::post('/workspace/{organization:slug}/products/count',[\App\Http\Controllers\ProductController::class,'count'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:products.manage'])->name('organization.products.count');
Route::post('/workspace/{organization:slug}/products/count/{count}/approve',[\App\Http\Controllers\ProductController::class,'approveCount'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:products.manage'])->name('organization.products.count.approve');
Route::post('/workspace/{organization:slug}/products/wastage',[\App\Http\Controllers\ProductController::class,'wastage'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:products.manage'])->name('organization.products.wastage');
Route::get('/workspace/{organization:slug}/product-invoices/export',[\App\Http\Controllers\ProductInvoiceController::class,'export'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:payments.export'])->name('product-invoices.export');
Route::middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:clinics.manage'])->prefix('/workspace/{organization:slug}/content')->name('organization.content.')->group(function(){Route::get('/',[\App\Http\Controllers\OrganizationContentController::class,'index'])->name('index');Route::get('/{section}',[\App\Http\Controllers\OrganizationContentController::class,'index'])->whereIn('section',['pages','services','gallery','locations','blog','products','theme','media','reviews','seo'])->name('section');Route::post('/',[\App\Http\Controllers\OrganizationContentController::class,'save'])->name('save');Route::post('/media',[\App\Http\Controllers\OrganizationContentController::class,'upload'])->name('media.upload');Route::delete('/media/{media}',[\App\Http\Controllers\OrganizationContentController::class,'deleteMedia'])->name('media.delete');});
Route::middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:clinics.manage'])->prefix('/workspace/{organization:slug}/reviews')->name('organization.reviews.')->group(function(){Route::post('/',[\App\Http\Controllers\OrganizationReviewController::class,'store'])->name('store');Route::put('/{review}',[\App\Http\Controllers\OrganizationReviewController::class,'moderate'])->name('moderate');});
Route::get('/workspace/{organization:slug}/reviews',[\App\Http\Controllers\OrganizationReviewController::class,'index'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:clinics.manage'])->name('organization.reviews.index');
Route::post('/workspace/{organization:slug}/content/revisions/{revision}/rollback',[\App\Http\Controllers\CmsRevisionController::class,'rollback'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:clinics.manage'])->name('organization.content.revisions.rollback');
Route::put('/workspace/{organization:slug}/content/media/{media}',[\App\Http\Controllers\OrganizationContentController::class,'updateMedia'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:clinics.manage'])->name('organization.content.media.update');
Route::post('/workspace/{organization:slug}/content/theme/publish',[\App\Http\Controllers\CmsRevisionController::class,'publishTheme'])->middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:clinics.manage'])->name('organization.content.theme.publish');
Route::get('/patient/consultations/{consultation}/print', [\App\Http\Controllers\Patient\DashboardController::class, 'printConsultation'])
    ->whereNumber('consultation')->middleware(['auth', 'auth.session', \App\Http\Middleware\RequirePasswordChange::class, EnsureWorkspaceRole::class.':patient'])->name('patient.consultation.print');
Route::middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,\App\Http\Middleware\EnsureWorkspaceRole::class.':patient'])->group(function () {
    Route::match(['get','post'],'/patient/cart',[\App\Http\Controllers\Patient\OrderController::class,'cart'])->name('patient.cart');
    Route::post('/patient/orders/{reference}/{action}',[\App\Http\Controllers\Patient\OrderController::class,'change'])->whereUuid('reference')->whereIn('action',['pay','refund','cancel'])->name('patient.orders.change');
});
Route::middleware(['auth','auth.session',\App\Http\Middleware\RequirePasswordChange::class,EnsureOrganizationMembership::class,'organization.permission:payments.view'])
    ->prefix('/workspace/{organization:slug}/finance')->group(function () {
        Route::get('/export', \App\Http\Controllers\ConsolidatedBillingController::class)->middleware(['organization.permission:payments.export','throttle:10,1'])->name('finance.export');
        Route::get('/', [\App\Http\Controllers\FinanceSummaryController::class,'index'])->name('finance.summary');
        Route::put('/rates', [\App\Http\Controllers\FinanceSummaryController::class,'configure'])->name('finance.rates');
    });
