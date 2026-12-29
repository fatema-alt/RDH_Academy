<?php

use App\Http\Controllers\Admin\AdminAssessmentController;
use App\Http\Controllers\Admin\AdminBackupController;
use App\Http\Controllers\Admin\AdminBatchController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminCertificateController;
use App\Http\Controllers\Admin\AdminCommerceController;
use App\Http\Controllers\Admin\AdminCommunicationController;
use App\Http\Controllers\Admin\AdminContentController;
use App\Http\Controllers\Admin\AdminCourseController;
use App\Http\Controllers\Admin\AdminCrmController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminFacilityController;
use App\Http\Controllers\Admin\AdminFinanceController;
use App\Http\Controllers\Admin\AdminLandingBuilderController;
use App\Http\Controllers\Admin\AdminMarketingController;
use App\Http\Controllers\Admin\AdminMediaController;
use App\Http\Controllers\Admin\AdminPageSeoController;
use App\Http\Controllers\Admin\AdminPeopleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\FreeSessionController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

// Language Switcher (bn / en)
Route::get('/locale/{locale}', function (string $locale) {
    session(['locale' => $locale]);
    return back()->withCookie(cookie('rdh_locale', $locale, 60 * 24 * 365));
})->whereIn('locale', ['bn', 'en'])->name('locale.switch');

// Public Website
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/about', [PublicController::class, 'about'])->name('about');
Route::get('/courses', [PublicController::class, 'courses'])->name('courses.index');
Route::get('/courses/{course:slug}', [PublicController::class, 'courseShow'])->name('courses.show');
Route::get('/blog', [PublicController::class, 'blog'])->name('blog.index');
Route::get('/blog/{post:slug}', [PublicController::class, 'blogShow'])->name('blog.show');
Route::get('/contact', [PublicController::class, 'contact'])->name('contact');
Route::post('/contact', [PublicController::class, 'submitEnquiry'])->name('contact.submit');
Route::get('/certificates/verify', [PublicController::class, 'verifyCertificate'])->name('certificates.verify');
Route::get('/pages/{page:slug}', [PublicController::class, 'page'])->name('pages.show');

// Dedicated Free Session Booking Landing Page
Route::get('/free-session', [FreeSessionController::class, 'show'])->name('free-session.show');
Route::post('/free-session', [FreeSessionController::class, 'book'])->name('free-session.book');
Route::get('/free-session/confirmed', [FreeSessionController::class, 'confirmation'])->name('free-session.confirmation');

// Cart (Guest + Authenticated)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{course}', [CartController::class, 'add'])->name('cart.add');
Route::delete('/cart/remove/{cart}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.apply');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

// Password Reset (accessible regardless of current browser session)
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// New Device Email OTP Verification
Route::get('/device/verify', [AuthController::class, 'showDeviceVerify'])->name('device.verify.show');
Route::post('/device/verify', [AuthController::class, 'verifyDeviceOtp'])->name('device.verify.submit');
Route::post('/device/verify/resend', [AuthController::class, 'resendDeviceOtp'])->name('device.verify.resend');
Route::delete('/device/verify/{registeredDevice}', [AuthController::class, 'removeDeviceDuringVerify'])->name('device.verify.remove');
Route::post('/device/verify/assist', [AuthController::class, 'requestDeviceAssistance'])->name('device.verify.assist');

// Checkout & Server-Verified Payments
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');
Route::post('/checkout/abandoned-capture', [CheckoutController::class, 'captureAbandoned'])->name('checkout.abandoned.capture');
Route::middleware('auth')->group(function () {
    Route::get('/payment/gateway/{payment}', [CheckoutController::class, 'gateway'])->name('payment.gateway');
    Route::post('/payment/callback', [CheckoutController::class, 'callback'])->name('payment.callback');
});
Route::match(['get', 'post'], '/payment/eps/success', [CheckoutController::class, 'epsSuccess'])->name('payment.eps.success');
Route::match(['get', 'post'], '/payment/eps/fail', [CheckoutController::class, 'epsFail'])->name('payment.eps.fail');
Route::match(['get', 'post'], '/payment/eps/cancel', [CheckoutController::class, 'epsCancel'])->name('payment.eps.cancel');

// Student Portal & Protected Learning
Route::middleware('auth')->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
    Route::get('/courses', [StudentController::class, 'courses'])->name('courses');
    Route::get('/orders', [StudentController::class, 'orders'])->name('orders');
    Route::post('/orders/{order}/verify-eps', [StudentController::class, 'verifyEpsOrder'])->name('orders.verify-eps');
    Route::get('/orders/{order}/invoice', [StudentController::class, 'invoice'])->name('invoice');
    Route::get('/profile', [StudentController::class, 'profile'])->name('profile');
    Route::put('/profile', [StudentController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/verify-contact', [StudentController::class, 'verifyContact'])->name('profile.verify');
    Route::get('/sessions', [StudentController::class, 'sessions'])->name('sessions');
    Route::delete('/sessions/{deviceSession}', [StudentController::class, 'revokeSession'])->name('sessions.revoke');
    Route::delete('/devices/{registeredDevice}', [StudentController::class, 'removeRegisteredDevice'])->name('devices.remove');
    Route::post('/playback/{activePlaybackSession}/end', [StudentController::class, 'endPlaybackSession'])->name('playback.end');
    Route::get('/notifications', [StudentController::class, 'notifications'])->name('notifications');
    Route::get('/notifications/poll', [StudentController::class, 'pollNotifications'])->name('notifications.poll');
    Route::post('/notifications/read', [StudentController::class, 'markNotificationsRead'])->name('notifications.read');
    Route::get('/tickets', [StudentController::class, 'tickets'])->name('tickets');
    Route::post('/tickets', [StudentController::class, 'storeTicket'])->name('tickets.store');
});

// Protected Video Player, Tokenized Streaming & Private Resources
Route::middleware('auth')->prefix('learn')->name('learn.')->group(function () {
    Route::get('/drive/{course:slug}', [LearningController::class, 'openCourseDrive'])->name('course.drive');
    Route::get('/{course:slug}/{lesson:slug?}', [LearningController::class, 'player'])->name('player');
    Route::post('/lesson/{lesson}/progress', [LearningController::class, 'saveProgress'])->name('progress');
    Route::post('/session/{playbackSession}/heartbeat', [LearningController::class, 'heartbeat'])->name('session.heartbeat');
    Route::post('/session/{playbackSession}/end', [LearningController::class, 'endPlaybackSession'])->name('session.end');
    Route::get('/resource/{resource}/download', [LearningController::class, 'downloadResource'])->name('resource.download');
});
Route::get('/stream/lesson/{lesson}', [LearningController::class, 'stream'])->name('learn.stream');

// Admin Panel (Role & Permission Restricted)
Route::middleware(['auth', 'staff:admin.dashboard'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/account', [AdminDashboardController::class, 'account'])->name('account.edit');
    Route::put('/account/password', [AdminDashboardController::class, 'updatePassword'])->name('account.password.update');
    Route::get('/notifications/poll', [AdminDashboardController::class, 'pollNotifications'])->name('notifications.poll');
    Route::post('/notifications/read', [AdminDashboardController::class, 'markNotificationsRead'])->name('notifications.read');

    Route::middleware('staff:courses.view|courses.manage')->group(function () {
        Route::get('/courses', [AdminCourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{course}/edit', [AdminCourseController::class, 'edit'])->name('courses.edit');
    });

    Route::middleware('staff:courses.create|courses.manage')->group(function () {
        Route::get('/courses/create', [AdminCourseController::class, 'create'])->name('courses.create');
        Route::post('/courses', [AdminCourseController::class, 'store'])->name('courses.store');
    });

    Route::middleware('staff:courses.update|courses.manage')->group(function () {
        Route::put('/courses/{course}', [AdminCourseController::class, 'update'])->name('courses.update');
        Route::post('/courses/{course}/variants', [AdminCourseController::class, 'storeVariant'])->name('courses.variants.store');
        Route::post('/courses/{course}/variants/generate', [AdminCourseController::class, 'generateVariants'])->name('courses.variants.generate');
        Route::put('/courses/{course}/variants/{variant}', [AdminCourseController::class, 'updateVariant'])->name('courses.variants.update');
        Route::delete('/courses/{course}/variants/{variant}', [AdminCourseController::class, 'destroyVariant'])->name('courses.variants.destroy');
        Route::post('/courses/{course}/modules', [AdminCourseController::class, 'storeModule'])->name('courses.modules.store');
        Route::post('/courses/{course}/drive-link', [AdminCourseController::class, 'updateDriveLink'])->name('courses.drive-link.update');
        Route::post('/courses/{course}/modules/reorder', [AdminCourseController::class, 'reorderModules'])->name('courses.modules.reorder');
        Route::put('/courses/{course}/modules/{module}', [AdminCourseController::class, 'updateModule'])->name('courses.modules.update');
        Route::delete('/courses/{course}/modules/{module}', [AdminCourseController::class, 'destroyModule'])->name('courses.modules.destroy');
        Route::post('/courses/{course}/modules/{module}/lessons', [AdminCourseController::class, 'storeLesson'])->name('courses.lessons.store');
        Route::post('/courses/{course}/modules/{module}/lessons/reorder', [AdminCourseController::class, 'reorderLessons'])->name('courses.lessons.reorder');
        Route::put('/courses/{course}/lessons/{lesson}', [AdminCourseController::class, 'updateLesson'])->name('courses.lessons.update');
        Route::delete('/courses/{course}/lessons/{lesson}', [AdminCourseController::class, 'destroyLesson'])->name('courses.lessons.destroy');
        Route::post('/lessons/{lesson}/resources', [AdminCourseController::class, 'storeResource'])->name('lessons.resources.store');
        Route::put('/lessons/{lesson}/resources/{resource}', [AdminCourseController::class, 'updateResource'])->name('lessons.resources.update');
        Route::delete('/lessons/{lesson}/resources/{resource}', [AdminCourseController::class, 'destroyResource'])->name('lessons.resources.destroy');
    });

    Route::middleware('staff:media.manage|courses.manage')->group(function () {
        Route::get('/media', [AdminMediaController::class, 'index'])->name('media.index');
        Route::post('/media', [AdminMediaController::class, 'store'])->name('media.store');
        Route::delete('/media/{media}', [AdminMediaController::class, 'destroy'])->name('media.destroy');
    });

    Route::middleware('staff:batches.update|batches.manage')->group(function () {
        Route::post('/courses/{course}/batches', [AdminCourseController::class, 'storeBatch'])->name('courses.batches.store');
        Route::delete('/courses/{course}/batches/{batch}', [AdminCourseController::class, 'destroyBatch'])->name('courses.batches.destroy');
        Route::post('/batches/{batch}/attendance', [AdminCourseController::class, 'markAttendance'])->name('batches.attendance');

        Route::get('/batches', [AdminBatchController::class, 'index'])->name('batches.index');
        Route::post('/batches', [AdminBatchController::class, 'store'])->name('batches.store');
        Route::get('/batches/{batch}', [AdminBatchController::class, 'show'])->name('batches.show');
        Route::put('/batches/{batch}', [AdminBatchController::class, 'update'])->name('batches.update');
        Route::post('/batches/{batch}/schedules', [AdminBatchController::class, 'storeSchedule'])->name('batches.schedules.store');
        Route::post('/batches/{batch}/sessions', [AdminBatchController::class, 'storeSession'])->name('batches.sessions.store');
        Route::patch('/class-sessions/{classSession}/status', [AdminBatchController::class, 'updateSessionStatus'])->name('class-sessions.status');
        Route::post('/batches/{batch}/session-attendance', [AdminBatchController::class, 'markSessionAttendance'])->name('batches.session-attendance');
    });

    Route::middleware('staff:courses.update|courses.manage')->group(function () {
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/assessments', [AdminAssessmentController::class, 'index'])->name('assessments.index');
        Route::post('/assessments/assignments', [AdminAssessmentController::class, 'storeAssignment'])->name('assessments.assignments.store');
        Route::post('/assessments/assignments/{assignment}/submit', [AdminAssessmentController::class, 'submitAssignment'])->name('assessments.assignments.submit');
        Route::post('/assessments/submissions/{submission}/grade', [AdminAssessmentController::class, 'gradeSubmission'])->name('assessments.submissions.grade');
        Route::post('/assessments/exams', [AdminAssessmentController::class, 'storeExamination'])->name('assessments.exams.store');
        Route::post('/assessments/exams/{examination}/questions', [AdminAssessmentController::class, 'storeExamQuestion'])->name('assessments.exams.questions.store');
        Route::post('/assessments/exams/{examination}/attempt', [AdminAssessmentController::class, 'recordExamAttempt'])->name('assessments.exams.attempt');
        Route::post('/assessments/practicals', [AdminAssessmentController::class, 'storePractical'])->name('assessments.practicals.store');

        Route::get('/facilities', [AdminFacilityController::class, 'index'])->name('facilities.index');
        Route::post('/facilities/rooms', [AdminFacilityController::class, 'storeRoom'])->name('facilities.rooms.store');
        Route::post('/facilities/materials', [AdminFacilityController::class, 'storeMaterial'])->name('facilities.materials.store');
        Route::post('/facilities/distribute', [AdminFacilityController::class, 'distributeKit'])->name('facilities.distribute');
    });

    Route::middleware('staff:certificates.manage|courses.manage')->group(function () {
        Route::get('/certificates', [AdminCertificateController::class, 'index'])->name('certificates.index');
        Route::post('/certificates/issue/{enrollment}', [AdminCertificateController::class, 'issue'])->name('certificates.issue');
        Route::post('/certificates/{certificate}/revoke', [AdminCertificateController::class, 'revoke'])->name('certificates.revoke');
    });

    Route::get('/orders', [AdminCommerceController::class, 'orders'])
        ->middleware('staff:payments.view|orders.manage')
        ->name('orders.index');
    Route::get('/orders/{order}', [AdminFinanceController::class, 'showOrder'])
        ->middleware('staff:payments.view|orders.manage')
        ->name('orders.show');
    Route::get('/finance/payments', [AdminFinanceController::class, 'payments'])
        ->middleware('staff:payments.view|orders.manage')
        ->name('finance.payments');
    Route::post('/finance/offline-payments', [AdminFinanceController::class, 'storeOfflinePayment'])
        ->middleware('staff:payments.verify|orders.manage')
        ->name('finance.offline.store');
    Route::get('/finance/reconciliation', [AdminFinanceController::class, 'reconciliation'])
        ->middleware('staff:payments.reconcile|orders.manage')
        ->name('finance.reconciliation');
    Route::post('/finance/reconciliation/{payment}', [AdminFinanceController::class, 'reconcilePayment'])
        ->middleware('staff:payments.reconcile|orders.manage')
        ->name('finance.reconcile');
    Route::get('/finance/refunds', [AdminFinanceController::class, 'refunds'])
        ->middleware('staff:payments.view|orders.manage')
        ->name('finance.refunds');
    Route::get('/finance/reports', [AdminFinanceController::class, 'financialReport'])
        ->middleware('staff:reports.view|payments.view|orders.manage')
        ->name('finance.reports');
    Route::get('/finance/payment-settings', [AdminFinanceController::class, 'paymentSettings'])
        ->middleware('staff:settings.manage|content.manage|payments.view')
        ->name('finance.payment-settings');
    Route::post('/finance/payment-settings', [AdminFinanceController::class, 'updatePaymentSettings'])
        ->middleware('staff:settings.manage|content.manage')
        ->name('finance.payment-settings.update');
    Route::post('/orders/{order}/status', [AdminCommerceController::class, 'updateOrderStatus'])
        ->middleware('staff:payments.verify|orders.manage')
        ->name('orders.status');
    Route::delete('/orders/{order}', [AdminCommerceController::class, 'destroyOrder'])
        ->middleware('staff:payments.verify|orders.manage')
        ->name('orders.destroy');
    Route::delete('/finance/payments/{payment}', [AdminCommerceController::class, 'destroyPayment'])
        ->middleware('staff:payments.verify|orders.manage')
        ->name('finance.payments.destroy');
    Route::delete('/finance/refunds/{refund}', [AdminCommerceController::class, 'destroyRefund'])
        ->middleware('staff:payments.refund.approve|orders.manage')
        ->name('finance.refunds.destroy');
    Route::post('/payments/{payment}/verify', [AdminCommerceController::class, 'verifyManualPayment'])
        ->middleware('staff:payments.verify|orders.manage')
        ->name('payments.verify');
    Route::post('/payments/{payment}/sync-eps', [AdminCommerceController::class, 'syncEpsPayment'])
        ->middleware('staff:payments.reconcile|orders.manage')
        ->name('payments.sync-eps');
    Route::post('/payments/{payment}/refund-initiate', [AdminCommerceController::class, 'initiateRefund'])
        ->middleware('staff:payments.refund.initiate|orders.manage')
        ->name('payments.refund.initiate');
    Route::post('/refunds/{refund}/approve', [AdminCommerceController::class, 'approveRefund'])
        ->middleware('staff:payments.refund.approve|orders.manage')
        ->name('refunds.approve');
    Route::post('/payments/{payment}/refund', [AdminCommerceController::class, 'refundPayment'])
        ->middleware('staff:payments.refund.approve|orders.manage')
        ->name('payments.refund');

    Route::middleware('staff:coupons.manage|orders.manage')->group(function () {
        Route::get('/coupons', [AdminCommerceController::class, 'coupons'])->name('coupons.index');
        Route::post('/coupons', [AdminCommerceController::class, 'storeCoupon'])->name('coupons.store');
        Route::put('/coupons/{coupon}', [AdminCommerceController::class, 'updateCoupon'])->name('coupons.update');
        Route::post('/coupons/{coupon}/toggle', [AdminCommerceController::class, 'toggleCoupon'])->name('coupons.toggle');
        Route::delete('/coupons/{coupon}', [AdminCommerceController::class, 'destroyCoupon'])->name('coupons.destroy');
    });

    Route::middleware('staff:crm.leads.view|orders.manage|content.manage')->group(function () {
        Route::get('/crm', [AdminCrmController::class, 'index'])->name('crm.index');
        Route::get('/crm/admissions', [AdminCrmController::class, 'admissions'])->name('crm.admissions');
        Route::get('/crm/leads/{lead}', [AdminCrmController::class, 'show'])->name('crm.show');
        Route::get('/abandoned-carts', [AdminCommerceController::class, 'abandonedCarts'])->name('abandoned-carts.index');
        Route::get('/abandoned-carts/export', [AdminCommerceController::class, 'exportAbandonedCarts'])->name('abandoned-carts.export');
    });
    Route::post('/crm/leads', [AdminCrmController::class, 'store'])
        ->middleware('staff:crm.leads.create|crm.leads.update|orders.manage')
        ->name('crm.store');
    Route::post('/crm/sync', [AdminCrmController::class, 'syncSources'])
        ->middleware('staff:crm.leads.create|crm.leads.update|orders.manage')
        ->name('crm.sync');
    Route::patch('/crm/leads/{lead}/stage', [AdminCrmController::class, 'updateStage'])
        ->middleware('staff:crm.leads.update|orders.manage|content.manage')
        ->name('crm.stage');
    Route::post('/crm/leads/{lead}/assign', [AdminCrmController::class, 'assign'])
        ->middleware('staff:crm.leads.assign|orders.manage')
        ->name('crm.assign');
    Route::post('/crm/leads/{lead}/follow-ups', [AdminCrmController::class, 'storeFollowUp'])
        ->middleware('staff:crm.leads.update|orders.manage|content.manage')
        ->name('crm.follow-ups.store');
    Route::post('/crm/follow-ups/{followUp}/complete', [AdminCrmController::class, 'completeFollowUp'])
        ->middleware('staff:crm.leads.update|orders.manage|content.manage')
        ->name('crm.follow-ups.complete');
    Route::post('/crm/leads/{lead}/convert', [AdminCrmController::class, 'convert'])
        ->middleware('staff:crm.leads.update|orders.manage')
        ->name('crm.convert');
    Route::delete('/crm/leads/{lead}', [AdminCrmController::class, 'destroy'])
        ->middleware('staff:crm.leads.delete|orders.manage')
        ->name('crm.destroy');
    Route::post('/crm/admissions/{admission}/confirm', [AdminCrmController::class, 'confirmAdmission'])
        ->middleware('staff:crm.leads.assign|orders.manage')
        ->name('crm.admissions.confirm');
    Route::post('/abandoned-carts/{abandonedCart}/status', [AdminCommerceController::class, 'updateAbandonedCartStatus'])
        ->middleware('staff:crm.leads.update|orders.manage')
        ->name('abandoned-carts.status');
    Route::delete('/abandoned-carts/{abandonedCart}', [AdminCommerceController::class, 'destroyAbandonedCart'])
        ->middleware('staff:crm.leads.delete|orders.manage')
        ->name('abandoned-carts.destroy');

    Route::get('/students', [AdminCommerceController::class, 'students'])
        ->middleware('staff:students.view|students.manage')
        ->name('students.index');
    Route::get('/students/{user}', [AdminPeopleController::class, 'showStudent'])
        ->middleware('staff:students.view|students.manage')
        ->name('students.show');
    Route::put('/students/{user}/notes', [AdminPeopleController::class, 'updateStudentNotes'])
        ->middleware('staff:students.update|students.manage')
        ->name('students.notes.update');
    Route::post('/students/{user}/enroll', [AdminPeopleController::class, 'grantEnrollment'])
        ->middleware('staff:students.update|students.manage')
        ->name('students.enroll');
    Route::get('/trainers', [AdminPeopleController::class, 'trainers'])
        ->middleware('staff:instructors.view|instructors.manage|courses.manage')
        ->name('trainers.index');
    Route::post('/trainers', [AdminPeopleController::class, 'storeTrainer'])
        ->middleware('staff:instructors.manage|courses.manage')
        ->name('trainers.store');
    Route::get('/staff', [AdminPeopleController::class, 'staff'])
        ->middleware('staff:security.roles.view|roles.manage')
        ->name('staff.index');
    Route::post('/staff', [AdminPeopleController::class, 'storeStaff'])
        ->middleware('staff:security.roles.manage|roles.manage')
        ->name('staff.store');
    Route::post('/students/{user}/toggle-status', [AdminCommerceController::class, 'toggleStudentStatus'])
        ->middleware('staff:students.status.manage|students.manage')
        ->name('students.toggle');
    Route::delete('/students/{user}', [AdminCommerceController::class, 'destroyStudent'])
        ->middleware('staff:students.delete|students.manage')
        ->name('students.destroy');
    Route::post('/devices/{registeredDevice}/revoke', [AdminCommerceController::class, 'revokeDevice'])
        ->middleware('staff:students.status.manage|students.manage')
        ->name('devices.revoke');
    Route::put('/enrollments/{enrollment}', [AdminCommerceController::class, 'updateEnrollment'])
        ->middleware('staff:students.update|students.manage')
        ->name('enrollments.update');

    Route::get('/tickets', [AdminCommerceController::class, 'tickets'])
        ->middleware('staff:support.view|support.manage')
        ->name('tickets.index');
    Route::post('/tickets/{ticket}/reply', [AdminCommerceController::class, 'replyTicket'])
        ->middleware('staff:support.reply|support.manage')
        ->name('tickets.reply');

    Route::middleware('staff:content.view|content.manage')->group(function () {
        Route::get('/content', [AdminContentController::class, 'index'])->name('content.index');
        Route::get('/landing-builder', [AdminLandingBuilderController::class, 'index'])->name('landing-builder');
        Route::get('/pages-seo', [AdminPageSeoController::class, 'index'])->name('pages.index');
    });

    Route::middleware('staff:content.manage')->group(function () {
        Route::post('/pages-seo/pages', [AdminPageSeoController::class, 'storePage'])->name('pages.store');
        Route::put('/pages-seo/pages/{page}', [AdminPageSeoController::class, 'updatePage'])->name('pages.update');
        Route::patch('/pages-seo/posts/{post}/status', [AdminPageSeoController::class, 'updatePostStatus'])->name('posts.status');
        Route::post('/pages-seo/redirects', [AdminPageSeoController::class, 'storeRedirect'])->name('redirects.store');
        Route::delete('/pages-seo/redirects/{redirect}', [AdminPageSeoController::class, 'destroyRedirect'])->name('redirects.destroy');
    });

    Route::middleware('staff:coupons.manage|content.manage|orders.manage')->group(function () {
        Route::get('/marketing', [AdminMarketingController::class, 'index'])->name('marketing.index');
        Route::post('/marketing/campaigns', [AdminMarketingController::class, 'storeCampaign'])->name('marketing.campaigns.store');
        Route::post('/marketing/banners', [AdminMarketingController::class, 'storeBanner'])->name('marketing.banners.store');
        Route::post('/marketing/referrals', [AdminMarketingController::class, 'storeReferral'])->name('marketing.referrals.store');
        Route::post('/marketing/subscribers', [AdminMarketingController::class, 'storeSubscriber'])->name('marketing.subscribers.store');
    });

    Route::middleware('staff:support.view|support.manage|content.manage')->group(function () {
        Route::get('/communications', [AdminCommunicationController::class, 'index'])->name('communications.index');
        Route::post('/communications/templates', [AdminCommunicationController::class, 'storeTemplate'])->name('communications.templates.store');
        Route::post('/communications/send', [AdminCommunicationController::class, 'send'])->name('communications.send');
        Route::put('/communications/preferences/{user}', [AdminCommunicationController::class, 'updatePreferences'])->name('communications.preferences');
    });

    Route::middleware('staff:content.manage')->group(function () {
        Route::post('/content/posts', [AdminContentController::class, 'storePost'])->name('content.posts.store');
        Route::post('/content/testimonials', [AdminContentController::class, 'storeTestimonial'])->name('content.testimonials.store');
        Route::post('/content/faqs', [AdminContentController::class, 'storeFaq'])->name('content.faqs.store');
        Route::put('/content/enquiries/{enquiry}', [AdminContentController::class, 'updateEnquiry'])->name('content.enquiries.update');
        Route::post('/landing-builder/preview', [AdminLandingBuilderController::class, 'preview'])->name('landing-builder.preview');
        Route::post('/landing-builder', [AdminLandingBuilderController::class, 'save'])->name('landing-builder.save');
        Route::post('/landing-builder/reset', [AdminLandingBuilderController::class, 'reset'])->name('landing-builder.reset');
        Route::post('/landing-builder/upload-media', [AdminLandingBuilderController::class, 'uploadMedia'])->name('landing-builder.upload');
    });

    Route::post('/content/settings', [AdminContentController::class, 'updateSettings'])
        ->middleware('staff:settings.manage|content.manage')
        ->name('content.settings.update');

    Route::get('/roles', [AdminCommerceController::class, 'staffRoles'])
        ->middleware('staff:security.roles.view|roles.manage')
        ->name('roles.index');
    Route::middleware('staff:security.roles.manage|roles.manage')->group(function () {
        Route::post('/roles', [AdminCommerceController::class, 'storeRole'])->name('roles.store');
        Route::put('/roles/{role}', [AdminCommerceController::class, 'updateRole'])->name('roles.update');
        Route::delete('/roles/{role}', [AdminCommerceController::class, 'destroyRole'])->name('roles.destroy');
        Route::post('/roles/assign/{user}', [AdminCommerceController::class, 'assignRole'])->name('roles.assign');
    });

    Route::get('/reports', [AdminDashboardController::class, 'reports'])
        ->middleware('staff:reports.view')
        ->name('reports');
    Route::get('/reports/export-sales', [AdminDashboardController::class, 'exportSalesCsv'])
        ->middleware('staff:reports.export|reports.view')
        ->name('reports.export');
    Route::get('/reports/export-students', [AdminDashboardController::class, 'exportStudentsCsv'])
        ->middleware('staff:reports.export')
        ->name('reports.students');

    Route::get('/logs', [AdminDashboardController::class, 'logs'])
        ->middleware('staff:security.audit.view|logs.view')
        ->name('logs');
    Route::middleware('staff:backups.manage|logs.view')->group(function () {
        Route::get('/backups', [AdminBackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [AdminBackupController::class, 'store'])->name('backups.store');
        Route::get('/backups/{filename}/download', [AdminBackupController::class, 'download'])->name('backups.download');
        Route::post('/backups/{filename}/verify', [AdminBackupController::class, 'verify'])->name('backups.verify');
        Route::post('/backups/{filename}/restore', [AdminBackupController::class, 'restore'])->name('backups.restore');
        Route::delete('/backups/{filename}', [AdminBackupController::class, 'destroy'])->name('backups.destroy');
    });
});
