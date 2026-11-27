<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\InvAbItemController;
// use App\Http\Controllers\PracticeCompanyController;

// Login routes only on a local development machine: LOCAL_DEV_AUTH_BYPASS=true
// (see config/app.php) and laravel/ui installed (a dev package, not on the
// server). Production signs users in through IIS Windows Authentication.
// APP_ENV is not used - it is not reliable on the server (it said "local").
// (2026-10-12: before, this line was switched by hand and routes/web.php was
// excluded from git with "skip-worktree", so no route change reached the server.)
if (config('app.local_dev_auth_bypass') === true && class_exists(\Laravel\Ui\UiServiceProvider::class)) {
    Auth::routes();
}

Route::get('city/{city}/tickets/pdf', 'TicketController@generateCityTicketsPdf')->name('city.tickets.pdf');

// Standort Tickets / Sondertickets (/special-tickets + special comments) removed 2026-10-08.



//! Korso aufgaben //
Route::resource('onlinemarketing_items', 'OnlinemarketingItemController');
Route::resource('zertifizierung_items', 'ZertifizierungItemController');
Route::get('korso', 'KorsoController@index')->name('korso_index');  // index
Route::get('/korso/{id}', 'KorsoController@show')->name('korso.show');  //show
// Route::delete('/korso/delete/{id}', 'KorsoController@destroy')->name('korso.delete'); // delete
Route::delete('/korso/{korso}', 'KorsoController@destroy')->name('korso.delete'); // delete
Route::post('/korso/assign', 'KorsoController@assignUser')->name('korso.assign'); // assignto ajax
Route::get('printmarketing', 'KorsoController@printmarketing')->name('printmarketing');
Route::get('onlinemarketing', 'KorsoController@onlinemarketing')->name('onlinemarketing');
Route::get('zertifizierung', 'KorsoController@zertifizierung')->name('zertifizierung');
Route::post('form_store_korso', 'KorsoController@form_store_korso')->name('form_store_korso')->middleware('single.submit:ticket.usertickets,korso');
Route::get('/dashboard/filter-tickets', 'KorsoController@filterTickets')->name('dashboard.filterTickets');
Route::post('/korso/{korso}/done', 'KorsoController@markAsDone')->name('korso.markDone');  //softDelete ticket
Route::post('/korso/{korso}/restore', 'KorsoController@restore')->name('korso.restore');  //restore softDeleted ticket
Route::get('/korso/{id}/details', 'KorsoController@getTicketDetails'); // Sideslide
Route::get('/user-management', 'KorsoController@userManagement')->name('user.management');
Route::post('/assign-role', 'KorsoController@assignRole')->name('assign.role');
Route::post('/remove-role', 'KorsoController@removeRole')->name('remove.role');
Route::post('/korso/update-status/{id}', 'KorsoController@updateStatus')->name('korso.updateStatus');
Route::post('/korso/force_delete/{id}', 'KorsoController@fullDestroy')->name('korso.forceDelete');
Route::post('korso/{id}/upload-attachment', 'KorsoController@uploadAttachment')
  ->name('korso.attachment.upload'); // korso ma upload 
Route::delete('/korso/{korso}/attachment/{attachment}', 'KorsoController@deleteAttachment')
  ->name('korso.attachment.delete');
Route::get('/korso/{id}/download-pdf', 'KorsoController@downloadPdf')->name('korso.download.pdf'); //download pdf
Route::get('korso/printmarketing/pdf','KorsoController@exportPrintmarketingPdf')->name('printmarketing.pdf'); // download printmanagement

//! Onlinemanagement
Route::get('printmarketing-management', 'KorsoController@printmarketingManagement')
  ->name('printmarketing.management');
// Versandtaschen in the order form on / off (role Printmarketing, checked in the controller, 2026-10-30)
Route::put('printmarketing-management/versandtaschen', 'KorsoController@setVersandtaschen')
  ->name('printmarketing.versandtaschen');
Route::post('korso-item/{korsoItem}/toggle-ordered', 'KorsoController@toggleOrdered')
  ->name('korso-item.toggleOrdered');
Route::post('korso-items/set-ordered', 'KorsoController@setOrdered')
  ->name('korso-items.setOrdered');

//! Korso Internal Comments //
Route::post('/korso/comments/store', 'KorsoInternalCommentController@store')->name('korso.comments.store');
Route::patch('/korso/comments/{internalComment}', 'KorsoInternalCommentController@update')
  ->name('korso.comments.update');
Route::patch('/korso/comments/{internalComment}/delete', 'KorsoInternalCommentController@softDelete')
  ->name('korso.comments.softDelete');
Route::patch('/korso/comments/{internalComment}/restore', 'KorsoInternalCommentController@restore')
  ->name('korso.comments.restore');

//! Sekretariat Groupe
Route::resource('sek-groups', 'SekGroupController');
Route::get('sek-groups/{group}/members', 'SekGroupController@editMembers')->name('sek-groups.members.edit');
Route::post('sek-groups/{group}/members', 'SekGroupController@updateMembers')->name('sek-groups.members.update');

// Add members
Route::post('sek-groups/{group}/members/add','SekGroupController@addMembers')->name('sek-groups.members.add');
// Remove a single member
Route::post('sek-groups/{group}/members/remove','SekGroupController@removeMember')->name('sek-groups.members.remove');


//! Handwerk aufgaben //
//! PDF download
Route::get('handwerk/{city}/open-tickets-pdf', 'HandwerkController@openTicketsPDF')->name('handwerk.city.openTicketsPDF');

Route::get('handwerk', 'HandwerkController@index')->name('handwerk_index');  // index
Route::get('/handwerk/{myHandwerkTicket}', 'HandwerkController@show')->name('handwerk_show');  // show
Route::get('/handwerk/{myHandwerkTicket}/pdf', 'HandwerkController@exportTicketPdf')->name('handwerk.ticket.pdf');

Route::get('einrichtungsgegenstände', 'HandwerkController@einrichtungsgegenstände')->name('einrichtungsgegenstände'); //
Route::get('elektro', 'HandwerkController@elektro')->name('elektro');
Route::get('neustandort', 'HandwerkController@neustandort')->name('neustandort');
// reparatur
Route::get('reparatur_elektro', 'HandwerkController@reparatur_elektro')->name('reparatur_elektro');
Route::get('reparatur_mobiliar', 'HandwerkController@reparatur_mobiliar')->name('reparatur_mobiliar');
// modifikation
Route::get('modifikation', 'HandwerkController@modifikation')->name('modifikation');

Route::post('form_store_handwerk', 'HandwerkController@form_store_handwerk')->name('form_store_handwerk')->middleware('single.submit:ticket.usertickets,handwerk');

Route::get('/my-handwerks-tickets', 'HandwerkController@myHandwerks')->name('my_handwerks');

// Delete  / restore
Route::post('/handwerk.delete/{myhandwerk}', 'HandwerkController@destroy')->name('handwerk.delete');
Route::post('/handwerk.restore/{myhandwerk}', 'HandwerkController@restore')->name('handwerk.restore');
//! ajax delete
Route::post('/handwerk/ajax-destroy/{id}', 'HandwerkController@ajaxDestroy')->name('handwerk.ajaxDestroy');


// Handwerk History
Route::get('/usertHandwerkicketshistory', 'HandwerkController@userhandwerkticketshistory')->name('handwerk.userhandwerkticketsdone');

// Assigned to 
Route::post('/handwerk/assignTo', 'HandwerkController@assignedTo')->name('handwerk.assignedTo');

// Handwerk Admin Notice
Route::post('/handwerk/admin_notes', 'HandwerkController@admin_notes')->name('handwerk.admin_notes');

// city route
Route::get('/handwerker/{city}', 'HandwerkController@showCity')->name('handwerk.city');
Route::post('/handwerker/{city}/todos', 'HandwerkController@storeTodo')->name('handwerk.city.todos.store');
Route::get('/handwerker/{city}/todos/{todo}/edit', 'HandwerkTodoController@edit')->name('handwerk.city.todos.edit');
Route::put('/handwerker/{city}/todos/{id}', 'HandwerkTodoController@updateTodo')->name('handwerk.city.todos.update');
Route::Delete('/handwerker/{city}/todos/{id}', 'HandwerkTodoController@destroy')->name('handwerk.city.todos.destroy');


// location ajax
Route::get('/room/list/{city?}', 'HandwerkController@room_list')->name('room_list');


// Route::patch('/handwerker/{city}/todos/{todo}/done', 'HandwerkTodoController@done')->name('handwerk.city.todos.done');

// (duplicate of the 'handwerk_show' route above - removed 2026-10-12, it made "php artisan optimize" / route:cache fail)
// room list ajax request
Route::get('/room/lists', 'HandwerkController@roomsList')->name('rooms.lists');




// Route::get('/', 'TicketController@index')->name('home');
Route::get('/', 'DashboardController@index')->name('home'); // unified Dashboard (was TicketController@landing)
Route::get('/notifications/summary', 'NotificationController@summary')->name('notifications.summary');
Route::post('/notifications/read-all', 'NotificationController@readAll')->name('notifications.readAll'); // "Alle gelesen"
Route::get('/notifications/{id}/open', 'NotificationController@open')->name('notifications.open');
Route::get('/ad-inventory', 'AdInventoryController@index')->name('ad_inventory.index'); // AD Räume & Computer - IT admin (route_access)
Route::post('/ad-inventory/import', 'AdInventoryController@import')->name('ad_inventory.import'); // "Jetzt aktualisieren"
Route::get('/ad-inventory/zuordnung', 'AdInventoryController@links')->name('ad_inventory.links'); // old inventory <-> AD
Route::put('/ad-inventory/zuordnung/room/{id}', 'AdInventoryController@linkRoom')->name('ad_inventory.link_room');
Route::put('/ad-inventory/zuordnung/item/{id}', 'AdInventoryController@linkItem')->name('ad_inventory.link_item');
// rooms that are not in AD (kitchen, WC, ...), kept in ad_ous with source 'app'
Route::post('/ad-inventory/rooms', 'AdInventoryController@storeRoom')->name('ad_inventory.rooms.store');
Route::put('/ad-inventory/rooms/{id}', 'AdInventoryController@updateRoom')->name('ad_inventory.rooms.update');
Route::delete('/ad-inventory/rooms/{id}', 'AdInventoryController@destroyRoom')->name('ad_inventory.rooms.destroy');
// AD pickers of the ticket forms (AD switch step 4) - every logged-in user
Route::get('/ad-locations', 'AdLocationController@index')->name('ad_locations.index');
Route::get('/ad-locations/items', 'AdLocationController@items')->name('ad_locations.items');
Route::post('/ad-locations/devices', 'AdLocationController@storeDevice')->name('ad_locations.devices.store'); // "Gerät hinzufügen" in the forms
Route::get('/email-forwardings', 'DashboardController@emailForwardings')->name('email_forwardings.index'); // Super_Admin (route_access)
Route::get('/dashboard/mitarbeiter-suche', 'DashboardController@employeeSearch')->name('dashboard.employeeSearch'); // Mitarbeiter Info box
Route::redirect('/dashboard', '/')->name('dashboard'); // was LicenseController@index - everything is on the unified Dashboard now
Route::get('/korso-dashboard', 'KorsoController@dashboard')->name('korso.dashboard');



Route::group(['middleware' => ['auth', 'role:Super_Admin']], function () {
  Route::resource('roles', 'RoleController');
  Route::resource('users', 'UserController'); //add to User Modal protected $guard_name = 'web';
  Route::resource('permissions', 'PermissionController');
  // Rollen & Berechtigungen > Handwerk (App\Support\HandwerkResponsibility, 2026-10-02)
  Route::get('handwerk-zustaendigkeiten', 'HandwerkResponsibilityController@index')->name('handwerk.responsibilities');
  Route::put('handwerk-zustaendigkeiten/{user}', 'HandwerkResponsibilityController@update')->name('handwerk.responsibilities.update');
  Route::delete('handwerk-zustaendigkeiten/{user}', 'HandwerkResponsibilityController@destroy')->name('handwerk.responsibilities.destroy');
  // Rollen & Berechtigungen > Korso + add/remove members of RoleMembers::MANAGED roles
  Route::get('korso-zustaendigkeiten', 'KorsoResponsibilityController@index')->name('korso.responsibilities');
  // Rollen & Berechtigungen > IT: members of Controlling (2026-11-26)
  Route::get('it-zustaendigkeiten', 'ItResponsibilityController@index')->name('it.responsibilities');
  Route::get('rollen-uebersicht', 'RoleOverviewController@index')->name('roles.overview'); // Rollen & Berechtigungen > Übersicht (2026-10-11)
  Route::get('benutzer-suche', 'UserSearchController@index')->name('users.search'); // Rollen & Berechtigungen > Benutzer-Suche (2026-10-12)
  Route::post('role-members/{role}', 'RoleMemberController@store')->name('role-members.store');
  Route::delete('role-members/{role}/{user}', 'RoleMemberController@destroy')->name('role-members.destroy');
});


// one time query from temp to inv_ab_item table
Route::get('/sync', 'TempInvAbItemController@index')->name('sync');
// query last InvNumber
Route::get('/auto', 'InvLastNumberController@index')->name('auto');
Route::get('/search_missing_label', 'InvAbItemController@missing_search')->name('search_missing');

//*************************************************   Inventory Index  *********************************************************************/
Route::get('/inventory', 'InvAbItemController@index')->name('inventory');

//***********************  machinelist Items   *********************************/
Route::get('/machinelist', 'InvAbItemController@machinelist')->name('machine_list');
Route::get('/machinelistall', 'InvAbItemController@machinelistall')->name('machine_list_all');

//***********************  Create Items   *********************************/
// create Address and room lists
Route::get('/item/create', 'InvAbItemController@create')->name('item.create');
Route::post('/item', 'InvAbItemController@store')->name('item.store');
//*********  PDF Upload   ***********/
Route::post('dropzone/upload_pdf', 'InvAbItemController@upload_pdf')->name('dropzone.upload_pdf');
Route::get('dropzone/fetch_pdf', 'InvAbItemController@fetch_pdf')->name('dropzone.fetch_pdf');
Route::get('dropzone/delete_pdf', 'InvAbItemController@delete_pdf')->name('dropzone.delete_pdf');

///***********************  Create Items Manuall   *************************/
Route::get('/item/create_man', 'InvAbItemController@create_man')->name('item.create_man');
Route::post('/item_man', 'InvAbItemController@storeMan')->name('item.storeMan');
//*******************  PDF Upload Man  ********************/
Route::post('dropzone/upload_pdf_man', 'InvAbItemController@upload_pdf_man')->name('dropzone.upload_pdf_man');
Route::get('dropzone/fetch_pdf_man', 'InvAbItemController@fetch_pdf_man')->name('dropzone.fetch_pdf_man');
Route::get('dropzone/delete_pdf_man', 'InvAbItemController@delete_pdf_man')->name('dropzone.delete_pdf_man');

//*********************  Edit Items   **************************************/
Route::get('/search_edit', 'InvAbItemController@search_edit')->name('search_edit');
Route::post('search_check_edit', 'InvAbItemController@searchCheckEdit')->name('search_check_edit');
Route::patch('/item/update', 'InvAbItemController@update')->name('item.update');

//*********************  Rename Items   **************************************/
Route::get('/search_rename', 'InvAbItemController@search_rename')->name('search_rename');
Route::post('search_check_rename', 'InvAbItemController@searchCheckrename')->name('search_check_rename');
Route::patch('/item/updaterename', 'InvAbItemController@updateRename')->name('item.updaterename');


//Route::post('autocompleterename','InvAbItemController@autocompleteRename')->name('autocompleteRename');

//*********************  Move Items   **************************************/
Route::get('/search_move', 'InvAbItemController@search_move')->name('search_move');
Route::post('search_check_move', 'InvAbItemController@searchCheckMove')->name('search_check_move');
Route::post('/item_move_store', 'InvAbItemController@movestore')->name('item_move_store');
Route::get('/item_move_log_index', 'InvAbItemController@movelogindex')->name('item_move_log_index');
Route::get('/isClassRoom', 'InvAbItemController@isClassRoom')->name('isClassRoom');

//*********************  Move Items   **************************************/
Route::get('/item/move', 'InvAbItemController@move')->name('item.move');
Route::post('/moveToTeil', 'InvAbItemController@moveToTeil')->name('moveToTeil'); //move to teilnehmer folder

//*********************  Invalidation Items  Ausmusterung  *****************/
Route::get('/search', 'InvAbItemController@search')->name('search');
Route::post('search_check', 'InvAbItemController@searchCheck')->name('search_check');
Route::post('/invalid', 'InvAbItemController@invalid')->name('invalid');

//*****************************  PrintLabel  ****************************************/
Route::get('/print/{printinvnr}/{anzahl}', 'InvAbItemController@printlabel')->name('printlabel');
Route::get('/printmissing/{printinvnr}', 'InvAbItemController@printmissinglabel')->name('printmissinglabel');

//*****************************  Print Listen  **************************************/
Route::get('/item/listen', 'InvAbItemController@listen')->name('item.listen');
Route::post('/room_listen', 'InvAbItemController@items_in_room_listen')->name('items_in_room_listen');

//********************************    Items Inventory  ******************************/
Route::get('/item/inventur', 'InvAbItemController@inventur')->name('item.inventur');     //Item Inventur
Route::post('/room_inventur', 'InvAbItemController@roomInventur')->name('roomInventur'); //room Inventur
Route::get('room/inventur/{invnr?}', 'InvAbItemController@getinvnr')->name('getinvnr');  //list add item in Inventur room listlist
Route::post('/inventur_store_final', 'InvAbItemController@inventurStoreFinal')->name('inventurStoreFinal'); //store
Route::post('/auto_change_location', 'InvAbItemController@autoChangeLocation')->name('autoChangeLocation'); //auto change room

Route::post('/send_unordered_computers', 'InvAbItemController@sendUnorderedComputers')->name('sendUnorderedComputers'); //send unordered computers
Route::get('/print_inventur', 'InvAbItemController@printinventur')->name('printinventur');


Route::get('/inventoryblade', 'InvAbItemController@inventoryblade')->name('inventoryblade');


//******************************************  Settings  ******************************************************/
Route::get('/settings', 'SettingController@index')->name('setting_index');
Route::get('/settings/legacy', 'SettingController@legacyIndex')->name('setting_index.legacy');
// Einstellungen > Standorte & Adressen: app-only settings on the AD OUs (2026-10-09, Super_Admin)
Route::get('/settings/ad-standorte', 'AdLocationSettingsController@index')->name('settings.ad_locations');
// Einstellungen > Neuer Mitarbeiter: default Windows password of the mail (Super_Admin via 'settings/*', 2026-10-11)
Route::get('/settings/neuer-mitarbeiter', 'NewEmployeeSettingsController@index')->name('settings.new_employee');
Route::put('/settings/neuer-mitarbeiter', 'NewEmployeeSettingsController@update')->name('settings.new_employee.update');
Route::put('/settings/ad-standorte/{id}/state', 'AdLocationSettingsController@updateState')->name('settings.ad_locations.state');
Route::put('/settings/ad-standorte/{id}/hidden', 'AdLocationSettingsController@updateHidden')->name('settings.ad_locations.hidden');
Route::post('/settings/ad-standorte/addresses', 'AdLocationSettingsController@storeAddress')->name('settings.ad_locations.addresses');
Route::post('/settings/ad-standorte/rooms', 'AdLocationSettingsController@storeRoom')->name('settings.ad_locations.rooms');
Route::post('/settings/ad-standorte/{id}/flure', 'AdLocationSettingsController@storeHallways')->name('settings.ad_locations.hallways');
Route::post('/settings/ad-standorte/devices', 'AdLocationSettingsController@storeDevice')->name('settings.ad_locations.devices.store');
Route::put('/settings/ad-standorte/devices/{id}/check', 'AdLocationSettingsController@checkDevice')->name('settings.ad_locations.devices.check');
Route::delete('/settings/ad-standorte/devices/{id}', 'AdLocationSettingsController@destroyDevice')->name('settings.ad_locations.devices.destroy');
Route::get('/settings/ad-standorte/alt-inventar', 'AdLocationSettingsController@adoptPreview')->name('settings.ad_locations.adopt_preview');
Route::post('/settings/ad-standorte/alt-inventar', 'AdLocationSettingsController@adopt')->name('settings.ad_locations.adopt');
Route::put('/settings/ad-standorte/app/{id}', 'AdLocationSettingsController@updateApp')->name('settings.ad_locations.app.update');
Route::delete('/settings/ad-standorte/app/{id}', 'AdLocationSettingsController@destroyApp')->name('settings.ad_locations.app.destroy');
/* Add City */
Route::post('/create_city', 'PlaceController@addCity')->name('addCity');
/* Add Location City list *AJAX* */
Route::get('/settings/cityList', 'LocationController@cityList')->name('settings.cityList');
Route::get('/settings/cityAddressList', 'InvRoomController@cityAddressList')->name('settings.cityAddressList');
/* Add Location City ROOM  (Add - Save )*/
Route::post('/create_address', 'LocationController@addLocation')->name('addLocation');
Route::post('/create_room', 'InvRoomController@addRoom')->name('addRoom');

/* Role index / users index - Super_Admin only. These were previously
   unauthenticated duplicate routes to RoleController@index / UserController@index
   (the same actions already gated above); wrapped here to close that gap. */
Route::group(['middleware' => ['auth', 'role:Super_Admin']], function () {
  Route::get('/settings/roleList', 'RoleController@index')->name('settings.roleList');
  Route::get('/settings/usersList', 'UserController@index')->name('settings.usersList');
});
/* first page */
Route::get('/settings/firstpage/{id}/edit', 'SettingController@firstpage')->name('settings.firstpage');
Route::patch('/settings/firstpage/{id}', 'SettingController@firstupdate')->name('settings.firstupdate');
/* Publish News */
//******************************************  News  ******************************************************/
Route::get('/settings/publish/popup/1', 'NewsController@show')->name('popup.show');
Route::PUT('/popup_update/1', 'NewsController@update')->name('popup.update');
Route::get('/news.popup.checks', 'NewsController@news_check')->name('news.popup.check');

//******************************************  News BAR ******************************************************/
Route::get('/newsbar.check', 'NewsBarController@news_bar_check')->name('newsbar.check');
Route::get('/settings/publish/newsbar/1', 'NewsBarController@show')->name('newsbar.show');
Route::PUT('/newsbar_update/1', 'NewsBarController@update')->name('newsbar.update');

//****************************************** Standortbesuch ******************************************************/
Route::get('/settings/standortbesuch', 'StandortbesuchController@index')->name('standortbesuch');
Route::post('/settings/standortbesuch/berlin', 'StandortbesuchController@standortbesuch_berlin')->name('standortbesuch_berlin');
Route::post('/settings/standortbesuch/berlinii', 'StandortbesuchController@standortbesuch_berlinii')->name('standortbesuch_berlinii');
Route::post('/settings/standortbesuch/chemnitz', 'StandortbesuchController@standortbesuch_chemnitz')->name('standortbesuch_chemnitz');
Route::post('/settings/standortbesuch/dresden', 'StandortbesuchController@standortbesuch_dresden')->name('standortbesuch_dresden');
Route::post('/settings/standortbesuch/leipzig', 'StandortbesuchController@standortbesuch_leipzig')->name('standortbesuch_leipzig');
Route::post('/settings/standortbesuch/suhl', 'StandortbesuchController@standortbesuch_suhl')->name('standortbesuch_suhl');


//! License // 
Route::resource('licenses', 'LicenseController');


//! Adress book // 
//******************************************  Address Book  ******************************************************/
Route::get('/settings/addressbook', 'InvAbItemController@addressbook')->name('settings.addressbook');
Route::get('/settings/addressbook/{id}/edit/', 'InvAbItemController@addressbook_edit')->name('settings.addressbook_edit');
Route::patch('/settings/addressbook/addressbook_update/{id}', 'InvAbItemController@addressbook_update')->name('settings.addressbook_update');


//******************************************  Profile  ******************************************************/
Route::get('/profile', 'UserController@profile')->name('profile');

//******************************************  Matrix  ******************************************************/
Route::get('/matrix/berlin', 'Matrix\BerlinController@index')->name('matrix.berlin');

// MIQR Mitarbeiter (/contacts, ContactController) removed 2026-10-05 -
// replaced by the Mitarbeiter Info box on the Dashboard.


//******************************************  Ticket  ******************************************************/
Route::get('/usertickets/{city?}', 'TicketController@usertickets')->name('ticket.usertickets');
Route::get('/userticketshistory', 'TicketController@userticketshistory')->name('ticket.userticketsdone');
Route::get('/ticket.index', 'TicketController@index')->name('ticket.index');
Route::get('/landingPage', 'TicketController@landingPage')->name('ticket.landingPage');
Route::post('/problem_type', 'TicketController@problem_type')->name('problem_type');
Route::post('/dependant_forms', 'TicketController@dependant_forms')->name('forms');
Route::post('/problem_type_machine', 'TicketController@problem_type_machine')->name('problem_type_machine');
Route::post('/form_store', 'TicketController@store')->name('form_store')->middleware('single.submit:ticket.usertickets'); // double click = 1 ticket (2026-10-12)
Route::get('/ticket/address', 'TicketController@address')->name('ticket.address');
Route::get('/ticket/allRead', 'TicketController@allRead')->name('allRead');
Route::get('/individual/{$id}', 'TicketController@individualtickets')->name('ticket.ownticket');
Route::get('/mammach', 'TicketController@mammach')->name('ticket.mammach');

Route::get('/tickets/{userId?}', 'TicketController@userTicketsAdmins')->name('userTicketsAdmins');  //! test merge admins
Route::get('/tickets/city/{cityName}', 'TicketController@cityTickets')->name('city.tickets');


// city "Hinweise" (notes) removed 2026-10-09 - table `notes` is on the db-cleanup list




Route::get('/basti', 'TicketController@basti')->name('ticket.basti');
Route::get('/ara', 'TicketController@ara')->name('ticket.ara');
Route::get('/rolf', 'TicketController@rolf')->name('ticket.rolf');
Route::get('/berlin', 'TicketController@berlin')->name('ticket.berlin');
Route::get('/chemnitz', 'TicketController@chemnitz')->name('ticket.chemnitz');
Route::get('/dresden', 'TicketController@dresden')->name('ticket.dresden');
Route::get('/leipzig', 'TicketController@leipzig')->name('ticket.leipzig');
Route::get('/suhl', 'TicketController@suhl')->name('ticket.suhl');
Route::get('/döbeln', 'TicketController@döbeln')->name('ticket.döbeln');





//****************************************  Ticket Computer  *************************************************/
Route::get('/ticket.software_request', 'TicketController@softwareRequest')->name('softwareRequest');
Route::get('/ticket.software_error', 'TicketController@softwareError')->name('softwareError');
Route::get('/ticket.software_install', 'TicketController@softwareInstall')->name('softwareInstall');
Route::get('/ticket.peripheral_request', 'TicketController@peripheralRequest')->name('peripheralRequest');
Route::get('/ticket.hardware_request', 'TicketController@hardwareRequest')->name('hardwareRequest');
Route::get('/ticket.pc_problems', 'TicketController@pc_problems')->name('pc_problems');
Route::get('/ticket.other', 'TicketController@other')->name('other');

//****************************************  Ticket Printer  *************************************************/
Route::get('/ticket.printer', 'TicketController@printer_in_out')->name('printer_in_out');
Route::post('/ticket.printer_search_inroom', 'TicketController@printer_in_room')->name('printer_in_room'); //! AJAX find the printer  
Route::get('/ticket.scanner', 'TicketController@scanner')->name('scanner');
Route::get('/ticket.scanner.new', 'TicketController@scannerNew')->name('scannerNew');
Route::get('/ticket.function', 'TicketController@functuality')->name('functuality');
Route::get('/ticket.errors', 'TicketController@errors')->name('errors');

//****************************************  Ticket Projectogr  *************************************************/
Route::get('/ticket.projector_problems', 'TicketController@projectorProblems')->name('projector_problems');
Route::post('/ticket.pro_search_inroom', 'TicketController@pro_in_room')->name('pro_in_room');      //! find the Projector 

//****************************************  Ticket Telephone  *************************************************/
Route::get('/ticket.tel_problems', 'TicketController@tel_problems')->name('tel_problems');
Route::get('/ticket.tel_changes', 'TicketController@tel_changes')->name('tel_changes');
Route::get('/ticket.tel_changes_location', 'TicketController@tel_changes_location')->name('tel_changes_location');
Route::get('/ticket.tel_changes_name', 'TicketController@tel_changes_name')->name('tel_changes_name');
Route::get('/ticket.tel_changes_number', 'TicketController@tel_changes_number')->name('tel_changes_number');
Route::get('/ticket.pc_changes_location', 'TicketController@pc_changes_location')->name('pc_changes_location');
Route::get('/ticket.printer_changes_location', 'TicketController@printer_changes_location')->name('printer_changes_location');
Route::post('/ticket.tel_search_inroom', 'TicketController@tel_in_room')->name('tel_in_room');      //! find the Telephone 
Route::post('/ticket.pc_search_inroom', 'TicketController@pc_in_room')->name('pc_in_room');      //! find PCs and Laptops

//****************************************  Ticket Users  *************************************************/
Route::get('/ticket.employee', 'TicketController@employee')->name('users_employee');
Route::get('/ticket.users_namechange', 'TicketController@users_namechange')->name('users_namechange');
Route::get('/ticket.users_loginProblem', 'TicketController@users_loginProblem')->name('users_loginProblem');
Route::get('/ticket.participant', 'TicketController@participant')->name('users_participant');
Route::get('/ticket.forward', 'TicketController@emailForward')->name('users_email_forward');
Route::post('/ticket.participant.store', 'TicketController@store_participant')->name('store_participant'); //! store participant dynamic table 
Route::get('donwload_muster', 'TicketController@download_muster')->name('download_muster');
Route::post('/participant.username', 'TicketController@participant_username_update')->name('participant_username_update'); //! ajax update usernames in participant table
Route::post('/ticket.force_delete/{id}', 'TicketController@forceDelete')->name('ticket.forceDelete');

//****************************************  Ticket Admins  *************************************************/
Route::get('/opentickets', 'TicketController@opentickets')->name('ticket.opentickets');
Route::get('/unassignedtickets', 'TicketController@unassignedtickets')->name('ticket.unassigned');
Route::get('/tickethistory', 'TicketController@tickethistory')->name('ticket.history');
Route::get('/ticket/{myTicket}', 'TicketController@show')->name('ticket.show');
Route::post('/ticket.delete/{myTicket}', 'TicketController@destroy')->name('ticket.delete');
Route::post('/ticket.delete2/{myTicket}', 'TicketController@mitarbeitersave')->name('ticket.delete2');
Route::post('/ticket.restore/{myTicket}', 'TicketController@restore')->name('ticket.restore');
// IT-Tickets je Standort: role Controlling + Super_Admin (route_access, 2026-11-26)
Route::get('/controlling/it-tickets', 'ControllingController@itTickets')->name('controlling.it_tickets');
Route::get('/controlling/it-tickets/ticket/{ticket}', 'ControllingController@showTicket')->name('controlling.it_tickets.ticket'); // mail links
// internal comments Controlling <-> IT (IT staff + Controlling, route_access + controller)
Route::post('/controlling/tickets/{ticket}/comments', 'ControllingCommentController@store')->name('controlling.comments.store');
Route::post('/controlling/comments/{comment}/delete', 'ControllingCommentController@destroy')->name('controlling.comments.destroy');
// E-Mail-Weiterleitung "Bis: unbekannt": enter the Bis date later (creator / Sekretariat / Super_Admin, 2026-11-27)
Route::post('/ticket/{ticket}/forward-end', 'ForwardingEndController@update')->name('ticket.forward_end');
// Beteiligte of an IT ticket, creator only (2026-11-12)
Route::post('/ticket/{ticket}/watchers', 'TicketWatcherController@update')->name('ticket.watchers');
Route::post('/ticket/assignTo', 'TicketController@assignedTo')->name('ticket.assignedTo');
Route::post('/ticket/priority', 'TicketController@ticketPriority')->name('ticket.ticketPriority');
Route::post('/ticket/status', 'TicketController@ticketStatus')->name('ticket.ticketStatus');
Route::post('/ticket/{ticketId}/forwarding-removed', 'TicketController@markForwardingRemoved')->name('ticket.forwarding_removed');
Route::post('/ticket/admin_notes', 'TicketController@admin_notes')->name('ticket.admin_notes');
Route::post('/ticket/employee_username', 'TicketController@employee_username')->name('ticket.employee_username'); //! employee username ajax 
Route::post('/ticket/employee_password', 'TicketController@employee_password')->name('ticket.employee_password'); //! employee password ajax 
Route::post('/ticket/employee_email', 'TicketController@employee_email')->name('ticket.employee_email'); //! employee email ajax 
Route::post('/ticket/employee_ISusername', 'TicketController@employee_ISusername')->name('ticket.employee_ISusername');  //! employee ISusername ajax 

Route::post('ticket/update-remark/{city}', 'TicketController@updateRemark')->name('ticket.updateRemark');


Route::post('/ticket/on_location', 'TicketController@on_location')->name('ticket.on_location');
Route::post('/ticket/on_location_reverse', 'TicketController@on_location_reverse')->name('ticket.on_location_reverse');


//****************************************  Ticket Web  *************************************************/
Route::get('/ticket.terminal_tn', 'TicketController@terminal_tn')->name('terminal_tn');
Route::get('/ticket.bbb', 'TicketController@bbb')->name('bbb');
Route::get('/ticket.vtiger', 'TicketController@vtiger')->name('vtiger');
Route::get('/ticket.firmenvz', 'TicketController@firmenvz')->name('firmenvz');
Route::get('/ticket.smt', 'TicketController@smt')->name('smt');

//! Participant table
Route::get('participants/test', 'ParticipantTicketTableController@index2');
// Must stay above Route::resource('participants') so they aren't caught by participants/{participant}.
Route::get('participants/export-rows', 'ParticipantTicketTableController@exportRows')->name('participants.exportRows');
Route::get('participants/export/{type}', 'ParticipantTicketTableController@export')->name('participants.export');
// Teilnehmer Liste row actions, Super_Admin only (route_access + controller), 2026-11-03.
Route::post('participants/{participant}/swap-names', 'ParticipantTicketTableController@swapNames')->name('participants.swapNames');
Route::post('participants/{participant}/username', 'ParticipantTicketTableController@updateUsername')->name('participants.updateUsername');
Route::resource('participants', 'ParticipantTicketTableController');

// Bedarf (/tasks) and Project (/projects incl. jobs and devices) removed 2026-10-06 - not needed anymore.



//******************************************  Termination  ******************************************************/
Route::POST('terminations.delete/{id}', 'TerminationController@destroyed')->name('termination_delete');
// Kündigungen Excel upload (terminations/upload, terminations/upload_terminations) removed 2026-10-09
Route::GET('terminations/history', 'TerminationController@history')->name('termination_history');
Route::match(['get', 'post'], 'terminations/restore/{id}', 'TerminationController@restore')->name('termination.restore');
Route::POST('terminations/{id}/remove', 'TerminationController@remove')->name('termination.remove'); // Entfernen (not needed anymore)

Route::POST('terminations/{termination}/toggle', 'TerminationController@toggleStatus')->name('terminations.toggle');
Route::resource('terminations', 'TerminationController');

//! Employees
Route::resource('employees', 'EmployeeController');


//! Reminder
Route::post('/ticket/set-reminder', 'TicketController@setReminder')->name('ticket.setReminder');
Route::get('/mark-notification-read/{id}', 'ReminderController@markAsReadAjax')->name('reminder.markReadAjax');
Route::patch('/reminders/{reminder}/toggle-remind', 'ReminderController@toggleRemind')->name('reminders.toggle-remind');
Route::resource('reminders', 'ReminderController');






// Evaluationen (umfrages / umcategories) removed 2026-10-06 - not needed anymore.



//! PracticeController
use App\Http\Controllers\StandortbesuchController;
use App\Http\Controllers\PracticeCompanyController;
use App\Http\Controllers\KorsoInternalCommentController;

// Übungsfirmen: one page PracticeCompanies/Index.vue (2026-10-12). View: Terminal (route_access);
// add / change / delete / export: Super_Admin only (checked in the controller).
// The old per-city pages redirect to /practice-companies?stadt=…&art=windows|lexware.
Route::get('practice-companies/city/{city}', 'PracticeCompanyController@viewByCity')->name('practice-companies.city');
Route::get('practice-companies/lex/{city}', 'PracticeCompanyController@viewByLex')->name('practice-companies.lex');
Route::get('practice-companies/export', 'PracticeCompanyController@export')->name('practice-companies.export');
Route::resource('practice-companies', 'PracticeCompanyController')->only(['index', 'store', 'update', 'destroy']);




// Dokumente (documents / document_variables) removed 2026-10-06 - not needed anymore.

//! comments (first-party replacement for the abandoned laravelista/comments package)
Route::model('comment', \App\Comment::class);
Route::post('comments', 'CommentController@store')->name('comments.store');
Route::delete('comments/{comment}', 'CommentController@destroy')->name('comments.destroy');
Route::put('comments/{comment}', 'CommentController@update')->name('comments.update');
Route::post('comments/{comment}', 'CommentController@reply')->name('comments.reply');
// comment pictures / attachments (CommentFileController, access = ticket access, 2026-10-13)
Route::post('comment-files', 'CommentFileController@store')->name('comment-files.store');
Route::get('comment-files/{commentFile}/{name?}', 'CommentFileController@show')->where('name', '.*')->name('comment-files.show');
Route::delete('comment-files/{commentFile}', 'CommentFileController@destroy')->name('comment-files.destroy');
