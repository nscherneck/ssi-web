<?php

use App\Test;
use App\System;
use App\Customer;
use Illuminate\Http\Request;

// AUTH ROUTES
// These replace Auth::routes() so that public registration is turned off.
// New users are added by an admin from Admin Dashboard > Users.
Route::get('login', 'Auth\LoginController@showLoginForm')->name('login');
Route::post('login', 'Auth\LoginController@login');
Route::post('logout', 'Auth\LoginController@logout')->name('logout');
Route::get('password/reset', 'Auth\ForgotPasswordController@showLinkRequestForm')->name('password.request');
Route::post('password/email', 'Auth\ForgotPasswordController@sendResetLinkEmail')->name('password.email');
Route::get('password/reset/{token}', 'Auth\ResetPasswordController@showResetForm')->name('password.reset');
Route::post('password/reset', 'Auth\ResetPasswordController@reset');

// Everything below requires a logged-in user.
Route::middleware('auth')->group(function () {

// BASE NAV ROUTES
Route::get('/', 'PagesController@home')->name('home');
Route::get('customer', 'PagesController@customer')->name('customer');
Route::get('sales', 'PagesController@sales')->name('sales');
Route::get('engineering', 'PagesController@engineering')->name('engineering');
Route::get('service/home', 'PagesController@serviceHome')->name('service');
Route::get('service/metrics', 'PagesController@serviceMetrics')->name('servicemetrics');
Route::get('service/metrics/systemtypes/{systemType}', 'PagesController@systemsByType')->name('servicemetrics.systemtype');
Route::get('docs', 'PagesController@docs')->name('docs');
Route::get('fleet', 'PagesController@fleet')->name('fleet');
Route::get('team', 'PagesController@team')->name('team');
Route::get('admin', 'PagesController@admin')->middleware('auth', 'permission:Admin Dashboard')->name('admin');

// Test report as a PDF (dompdf; wkhtmltopdf isn't available on Laravel Cloud).
Route::get('/tests/report/{test}', function (Test $test) {
    return \Barryvdh\DomPDF\Facade\Pdf::loadView('tests.pdf.show', ['test' => $test])
        ->download('test-report.pdf');
})->middleware('permission:View System');

// ADMIN DASHBOARD ROUTES
// Same permission that the Admin Dashboard page itself already requires.
Route::middleware('permission:Admin Dashboard')->group(function () {
Route::resource('admin/branchoffices', 'Admin\BranchOfficeController');
Route::resource('admin/users', 'Admin\UserController');
Route::patch('admin/users/{user}/password', 'Admin\UserController@updatePassword')->name('admin.users.password');
Route::resource('admin/roles', 'Admin\RoleController');
Route::post('admin/roleuser/{role}', 'Admin\RoleUserController@store');
Route::post('admin/permissionrole/{role}', 'Admin\PermissionRoleController@store');
Route::resource('admin/permissions', 'Admin\PermissionController');
Route::resource('admin/employeetypes', 'Admin\EmployeeTypeController');
Route::resource('admin/sitecategories', 'Admin\SiteCategoryController');
Route::resource('admin/systemtypes', 'Admin\SystemTypeController');
Route::resource('admin/testtypes', 'Admin\TestTypeController');
Route::resource('admin/testresults', 'Admin\TestResultController');
Route::get('admin/jobcategories', 'Admin\JobCategoryController@index');
Route::post('admin/jobcategories', 'Admin\JobCategoryController@store');
Route::put('admin/jobcategories/{jobcategory}', 'Admin\JobCategoryController@update');
Route::delete('admin/jobcategories/{jobcategory}', 'Admin\JobCategoryController@destroy');
Route::get('admin/jobdocumentcategories', 'Admin\JobDocumentCategoryController@index');
Route::post('admin/jobdocumentcategories', 'Admin\JobDocumentCategoryController@store');
Route::put('admin/jobdocumentcategories/{category}', 'Admin\JobDocumentCategoryController@update');
Route::delete('admin/jobdocumentcategories/{category}', 'Admin\JobDocumentCategoryController@destroy');
Route::get('admin/jobstatuses', 'Admin\JobStatusController@index');
Route::post('admin/jobstatuses', 'Admin\JobStatusController@store');
Route::put('admin/jobstatuses/{jobstatus}', 'Admin\JobStatusController@update');
Route::put('admin/jobstatuses/{jobstatus}/move', 'Admin\JobStatusController@move');
Route::delete('admin/jobstatuses/{jobstatus}', 'Admin\JobStatusController@destroy');
// Design, Fire Permit and Electrical Permit Statuses (one controller, {kind} picks the list)
Route::pattern('trackingKind', 'designstatuses|firepermitstatuses|electricalpermitstatuses');
Route::get('admin/{trackingKind}', 'Admin\JobTrackingStatusController@index');
Route::post('admin/{trackingKind}', 'Admin\JobTrackingStatusController@store');
Route::put('admin/{trackingKind}/{id}', 'Admin\JobTrackingStatusController@update')->whereNumber('id');
Route::put('admin/{trackingKind}/{id}/move', 'Admin\JobTrackingStatusController@move')->whereNumber('id');
Route::delete('admin/{trackingKind}/{id}', 'Admin\JobTrackingStatusController@destroy')->whereNumber('id');
});

// USER ROUTES
Route::get('profile', 'UsersController@profile')->name('profile');
Route::get('changepassword', 'UsersController@changePasswordView')->name('change_password');
Route::post('changepassword', 'UsersController@changePassword');

// PIN ROUTES (pinned customers, sites, systems, manufacturers and components on the activity page)
Route::post('pins', 'PinsController@store')->name('pins.store');
Route::delete('pins/{pin}', 'PinsController@destroy')->name('pins.destroy');
Route::post('pins/{pin}/move', 'PinsController@move')->name('pins.move');

// CUSTOMER ROUTES
Route::get('customers/{customer}', 'CustomerController@show')
    ->middleware('auth', 'permission:View Customer');
Route::get('customers', 'CustomerController@index')
    ->middleware('auth', 'permission:View Customer')->name('customers.index');
Route::post('customers', 'CustomerController@store')
    ->middleware('auth', 'permission:Create Customer');
Route::put('customers/{customer}', 'CustomerController@update')
    ->middleware('auth', 'permission:Edit Customer');
Route::delete('customers/{customer}', 'CustomerController@destroy')
    ->middleware('auth', 'permission:Delete Customer');

// SITE ROUTES
Route::get('sites/nearest', 'SiteController@nearest')->middleware('auth', 'permission:View Site')
    ->name('sites.nearest');
Route::get('sites/{site}', 'SiteController@show')->middleware('auth', 'permission:View Site');
Route::get('sites', 'SiteController@index')->middleware('auth', 'permission:View Site')
    ->name('sites.index');
Route::post('customers/{customer}/sites', 'SiteController@store')->middleware('auth', 'permission:Create Site');
Route::put('sites/{site}', 'SiteController@update')->middleware('auth', 'permission:Edit Site');
Route::delete('sites/{site}', 'SiteController@destroy')->middleware('auth', 'permission:Delete Site');

// SYSTEM ROUTES
Route::get('systems/{system}', 'SystemController@show')->middleware('auth', 'permission:View System');
Route::get('systems', 'SystemController@index')->middleware('auth', 'permission:View System')
    ->name('systems.index');
Route::post('sites/{site}/systems', 'SystemController@store')->middleware('auth', 'permission:Create System');
Route::put('systems/{system}', 'SystemController@update')->middleware('auth', 'permission:Edit System');
Route::delete('systems/{system}', 'SystemController@destroy')->middleware('auth', 'permission:Delete System');

// SYSTEM NEXT TEST DATE ROUTES
Route::put('system/{system}/update_next_test_date', 'SystemController@updateNextTestDate')
    ->middleware('permission:Edit System');
Route::put('system/{system}/nullify_next_test_date', 'SystemController@nullifyNextTestDate')
    ->middleware('permission:Edit System');

// SYSTEM DOCUMENT ROUTES
Route::post('systems/{system}/document', 'Documents\SystemDocumentsController@store')
    ->middleware('permission:Create System Document');
Route::get('systems/document/{document}', 'Documents\SystemDocumentsController@show')
    ->middleware('permission:View System');
Route::put('systems/document/{document}', 'Documents\SystemDocumentsController@update')
    ->middleware('permission:Edit System');
Route::delete('systems/document/{document}', 'Documents\SystemDocumentsController@destroy')
    ->middleware('permission:Edit System');

// SYSTEM TYPES ROUTES (older duplicate of Admin > System Types)
Route::get('createsystemtype', 'SystemTypesController@create')->middleware('permission:Admin Dashboard');
Route::post('createsystemtype', 'SystemTypesController@store')->middleware('permission:Admin Dashboard');

// MANUFACTURER ROUTES
Route::post('manufacturers', 'ManufacturersController@store')->middleware('permission:Edit Manufacturer');
Route::get('manufacturers', 'ManufacturersController@index');
Route::get('manufacturer/{manufacturer}', 'ManufacturersController@show')->name('manufacturer_show');
Route::put('manufacturers/{manufacturer}', 'ManufacturersController@update')->middleware('permission:Edit Manufacturer');

// COMPONENT ROUTES
Route::post('manufacturers/{manufacturer}/component', 'ComponentController@store')
    ->middleware('auth', 'permission:Create Component');
Route::get('components/{component}', 'ComponentController@show')
    ->middleware('auth', 'permission:View Component')->name('component_show');
Route::put('component/{component}', 'ComponentController@update')
    ->middleware('auth', 'permission:Edit Component');
Route::delete('components/{component}', 'ComponentController@destroy')
    ->middleware('auth', 'permission:Delete Component');

// ATTACH & DETACH COMPONENTS
Route::post('update_component_form', 'ComponentController@getModelForAttachComponentModal')
    ->middleware('auth', 'permission:Attach Component');
Route::post('systems/{system}/component/attach', 'ComponentController@attach')
    ->middleware('auth', 'permission:Attach Component');
Route::post('systems/{system}/component/{attachedComponentPivotId}/detach', 'ComponentController@detach')
    ->middleware('auth', 'permission:Detach Component');

// COMPONENT DOCUMENTS
Route::post('component/{component}/document', 'Documents\ComponentDocumentsController@store')
    ->middleware('permission:Create Component Document');
Route::get('components/document/{document}', 'Documents\ComponentDocumentsController@show')
    ->middleware('permission:View Component Document');
Route::delete('components/document/{document}', 'Documents\ComponentDocumentsController@destroy')
    ->middleware('permission:Delete Component Document');

// WORK ORDER ROUTES ({workOrder} is the number, e.g. 261201-0001)
Route::middleware('permission:View Work Order')->group(function () {
    Route::get('workorders', 'WorkOrdersController@index');
    Route::get('workorders/create', 'WorkOrdersController@create')->middleware('permission:Create Work Order');
    Route::post('workorders', 'WorkOrdersController@store')->middleware('permission:Create Work Order');
    Route::get('workorders/documents/{document}', 'Documents\WorkOrderDocumentsController@show');
    Route::get('workorders/{workOrder}', 'WorkOrdersController@show');

    Route::middleware('permission:Edit Work Order')->group(function () {
        Route::get('workorders/{workOrder}/edit', 'WorkOrdersController@edit');
        Route::put('workorders/{workOrder}', 'WorkOrdersController@update');
        Route::put('workorders/{workOrder}/status', 'WorkOrdersController@updateStatus');
        Route::post('workorders/{workOrder}/photos', 'Photos\WorkOrderPhotosController@store');
        Route::put('workorders/photos/{photo}', 'Photos\WorkOrderPhotosController@update');
        Route::delete('workorders/photos/{photo}', 'Photos\WorkOrderPhotosController@destroy');
        Route::post('workorders/{workOrder}/documents', 'Documents\WorkOrderDocumentsController@store');
        Route::put('workorders/documents/{document}', 'Documents\WorkOrderDocumentsController@update');
        Route::delete('workorders/documents/{document}', 'Documents\WorkOrderDocumentsController@destroy');
    });

    Route::delete('workorders/{workOrder}', 'WorkOrdersController@destroy')->middleware('permission:Delete Work Order');
});

// JOB ROUTES (user-entered job number; URLs use the id: /jobs/12)
Route::middleware('permission:View Job')->group(function () {
    Route::get('jobs', 'JobsController@index');
    Route::get('jobs/create', 'JobsController@create')->middleware('permission:Create Job');
    Route::post('jobs', 'JobsController@store')->middleware('permission:Create Job');
    Route::get('jobs/{job}', 'JobsController@show')->whereNumber('job');
    Route::get('jobs/documents/{document}', 'Documents\JobDocumentsController@show');
    Route::middleware('permission:Edit Job')->group(function () {
        Route::get('jobs/{job}/edit', 'JobsController@edit')->whereNumber('job');
        Route::put('jobs/{job}', 'JobsController@update')->whereNumber('job');
        Route::put('jobs/{job}/status', 'JobsController@updateStatus')->whereNumber('job');
        Route::post('jobs/{job}/documents', 'Documents\JobDocumentsController@store')->whereNumber('job');
        Route::put('jobs/documents/{document}', 'Documents\JobDocumentsController@update');
        Route::delete('jobs/documents/{document}', 'Documents\JobDocumentsController@destroy');
    });
    Route::delete('jobs/{job}', 'JobsController@destroy')->whereNumber('job')->middleware('permission:Delete Job');
});

// CONTRACTOR ROUTES ({contractor} is the five-digit number, e.g. 00001)
Route::middleware('permission:View Contractor')->group(function () {
    Route::get('contractors', 'ContractorsController@index');
    Route::get('contractors/create', 'ContractorsController@create')->middleware('permission:Create Contractor');
    Route::post('contractors', 'ContractorsController@store')->middleware('permission:Create Contractor');
    Route::get('contractors/{contractor}', 'ContractorsController@show');
    Route::get('contractors/{contractor}/edit', 'ContractorsController@edit')->middleware('permission:Edit Contractor');
    Route::put('contractors/{contractor}', 'ContractorsController@update')->middleware('permission:Edit Contractor');
    Route::delete('contractors/{contractor}', 'ContractorsController@destroy')->middleware('permission:Delete Contractor');
});

// CONTACT ROUTES ({contact} is the five-digit number, e.g. 00001)
Route::middleware('permission:View Contact')->group(function () {
    Route::get('contacts', 'ContactsController@index');
    Route::get('contacts/create', 'ContactsController@create')->middleware('permission:Create Contact');
    Route::post('contacts', 'ContactsController@store')->middleware('permission:Create Contact');
    Route::get('contacts/{contact}', 'ContactsController@show');
    Route::middleware('permission:Edit Contact')->group(function () {
        Route::get('contacts/{contact}/edit', 'ContactsController@edit');
        Route::put('contacts/{contact}', 'ContactsController@update');
        // Link a contact to (or unlink it from) a contractor, customer, site or work order.
        Route::post('contactlinks', 'ContactsController@link');
        Route::delete('contacts/{contact}/links/{type}/{id}', 'ContactsController@unlink')->whereNumber('id');
    });
    Route::delete('contacts/{contact}', 'ContactsController@destroy')->middleware('permission:Delete Contact');
});

// TEST ROUTES
// Each change needs the same permission that shows its button on the test and system pages.
Route::get('tests/{test}', 'TestsController@show')->name('test_show');
Route::get('tests', 'TestsController@index')->name('tests');
Route::post('system/{system}/tests/store', 'TestsController@store')->middleware('permission:Create Test');
Route::put('tests/{test}/update', 'TestsController@update')->middleware('permission:Edit Test');
Route::delete('tests/{test}/delete', 'TestsController@destroy')->middleware('permission:Delete Test');

Route::post('tests/search', 'TestsController@search');

Route::post('tests/{test}/deficiencies/store', 'TestDeficienciesController@store')
    ->middleware('permission:Create Test Deficiency');
Route::delete('tests/{test}/deficiencies/{testDeficiency}/delete', 'TestDeficienciesController@destroy')
    ->middleware('permission:Delete Test Deficiency');
Route::put('tests/{test}/deficiencies/{testDeficiency}/update', 'TestDeficienciesController@update')
    ->middleware('permission:Edit Test Deficiency');

Route::post('tests/{test}/testnotes/store', 'TestNotesController@store')
    ->middleware('permission:Create Test Note');
Route::delete('tests/{test}/testnotes/{testNote}/delete', 'TestNotesController@destroy')
    ->middleware('permission:Delete Test Note');
Route::put('tests/{test}/testnotes/{testNote}/update', 'TestNotesController@update')
    ->middleware('permission:Edit Test Note');

Route::post('tests/{test}/document', 'Documents\TestDocumentsController@store')
    ->middleware('permission:Create Test Document');
Route::get('tests/document/{document}', 'Documents\TestDocumentsController@show');
Route::put('tests/document/{document}', 'Documents\TestDocumentsController@update')
    ->middleware('permission:Edit Test Document');
Route::delete('tests/document/{document}', 'Documents\TestDocumentsController@destroy')
    ->middleware('permission:Delete Test Document');

// PHOTO ROUTES
Route::post('systems/{system}/photos', 'Photos\SystemPhotosController@store')
    ->middleware('permission:Create System Photo');
Route::prefix('systems')->group(function () {
    Route::resource('photos', 'Photos\SystemPhotosController', [
        'only' => ['index', 'show'],
    ]);
    Route::resource('photos', 'Photos\SystemPhotosController', [
        'only' => ['update', 'destroy'],
    ])->middleware('permission:Edit System');
});
Route::put('systems/photos/{photo}/primary', 'Photos\SystemPhotosController@makePrimary')
    ->middleware('auth', 'permission:Edit System');
Route::put('systems/photos/{photo}/rotateleft', 'Photos\SystemPhotosController@rotateLeft')
    ->middleware('permission:Edit System');
Route::put('systems/photos/{photo}/rotateright', 'Photos\SystemPhotosController@rotateRight')
    ->middleware('permission:Edit System');

// COMPONENT PHOTO ROUTES (stored like system photos, under customer-data/component_photos)
Route::post('components/{component}/photos', 'Photos\ComponentPhotosController@store')
    ->middleware('auth', 'permission:Edit Component');
Route::get('components/photos/{photo}', 'Photos\ComponentPhotosController@show')
    ->middleware('auth', 'permission:View Component');
Route::put('components/photos/{photo}', 'Photos\ComponentPhotosController@update')
    ->middleware('auth', 'permission:Edit Component');
Route::delete('components/photos/{photo}', 'Photos\ComponentPhotosController@destroy')
    ->middleware('auth', 'permission:Edit Component');
Route::put('components/photos/{photo}/rotateleft', 'Photos\ComponentPhotosController@rotateLeft')
    ->middleware('auth', 'permission:Edit Component');
Route::put('components/photos/{photo}/rotateright', 'Photos\ComponentPhotosController@rotateRight')
    ->middleware('auth', 'permission:Edit Component');

Route::get('/home', 'HomeController@index');

}); // end auth group
// Route::post('/register', 'HomeController@store');
// Route::get('login', function() {
//   return view('auth.login');
// });
