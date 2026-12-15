    <?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ==============================
// ROUTE WEB UTAMA
// ==============================

// Halaman utama
$routes->get('health', static fn () => service('response')->setJSON(['status' => 'ok']));
$routes->get('api/network/overview', 'NetworkIntegration::overview', ['filter' => 'apiToken']);
$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::login');
$routes->post('logout', 'Auth::logout', ['filter' => 'operatorAuth']);
$routes->get('opensky-test', 'FlightOperations::openSkyTestPage', ['filter' => 'operatorAuth']);
$routes->get('opensky-test/run', 'FlightOperations::runOpenSkyTest', ['filter' => 'operatorAuth']);
$routes->get('/', 'Home::index', ['filter' => 'operatorAuth']);

$routes->get('flight-source/live', 'FlightOperations::liveAircraft', ['filter' => 'operatorAuth']);
$routes->post('aircraft', 'FlightOperations::createAircraft', ['filter' => 'operatorAuth']);
$routes->post('aircraft/(:num)/update', 'FlightOperations::updateAircraft/$1', ['filter' => 'operatorAuth']);
$routes->post('aircraft/(:num)/delete', 'FlightOperations::deleteAircraft/$1', ['filter' => 'operatorAuth']);
$routes->post('schedules', 'FlightOperations::createSchedule', ['filter' => 'operatorAuth']);
$routes->post('schedules/import', 'FlightOperations::importAirLabsSchedule', ['filter' => 'operatorAuth']);
$routes->post('schedules/(:num)/update', 'FlightOperations::updateSchedule/$1', ['filter' => 'operatorAuth']);
$routes->post('schedules/(:num)/delete', 'FlightOperations::deleteSchedule/$1', ['filter' => 'operatorAuth']);


$routes->group('api', ['filter' => 'apiToken'], static function ($routes): void {
    $routes->resource('pilots', [
        'controller'  => 'Api\Pilots',
        'only'        => ['index', 'show', 'create', 'update', 'delete'],
        'placeholder' => '[0-9]+',
    ]);

    $routes->resource('countries', [
        'controller'  => 'Api\Countries',
        'only'        => ['index', 'show', 'create', 'update', 'delete'],
        'placeholder' => '[0-9]+',
    ]);

    $routes->resource('ranks', [
        'controller'  => 'Api\Ranks',
        'only'        => ['index', 'show', 'create', 'update', 'delete'],
        'placeholder' => '[0-9]+',
    ]);
});

$routes->group('api', ['filter' => 'apiKey'], static function ($routes): void {
    $routes->resource('places', [
        'controller'  => 'Api\Places',
        'only'        => ['index', 'show', 'create', 'update', 'delete'],
        'placeholder' => '[0-9]+',
    ]);

    $routes->resource('users', [
        'controller'  => 'Api\Users',
        'only'        => ['index', 'show', 'create', 'update', 'delete'],
        'placeholder' => '[0-9]+',
    ]);

    $routes->resource('ratings', [
        'controller'  => 'Api\Ratings',
        'only'        => ['index', 'show', 'create', 'update', 'delete'],
        'placeholder' => '[0-9]+',
    ]);
});