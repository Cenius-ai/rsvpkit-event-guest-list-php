<?php

declare(strict_types=1);

/**
 * Rsvpkit front controller.
 *
 * The PHP built-in server serves real files inside public/ directly and hands
 * every other path to this file, so routing here is extensionless.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';

require_once __DIR__ . '/../src/controllers/AuthController.php';
require_once __DIR__ . '/../src/controllers/EventController.php';
require_once __DIR__ . '/../src/controllers/AttendeeController.php';
require_once __DIR__ . '/../src/controllers/PublicController.php';
require_once __DIR__ . '/../src/controllers/PageController.php';

$authController = new AuthController(App::$auth);
$eventController = new EventController(App::$events);
$attendeeController = new AttendeeController(App::$rsvp);
$publicController = new PublicController(App::$events, App::$attendees, App::$rsvp);
$pages = new PageController();

$router = new Router();

// --- Front door + health ---------------------------------------------------
$router->get('/', static function (): void {
    redirect(App::$auth->check() ? '/dashboard' : '/login', 302);
});
$router->get('/health', static function (): void {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'ok';
});

// --- Organiser auth --------------------------------------------------------
$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);
$router->post('/logout', [$authController, 'logout']);
$router->post('/api/login', [$authController, 'login']);
$router->post('/api/logout', [$authController, 'logout']);
$router->get('/api/session', [$authController, 'session']);

// --- Organiser screens -----------------------------------------------------
$router->get('/dashboard', [$pages, 'dashboard']);
$router->get('/events/new', [$pages, 'createForm']);
$router->get('/events/{id}/edit', [$pages, 'editForm']);
$router->get('/events/{id}/checkin', [$pages, 'checkin']);
$router->get('/events/{id}', [$pages, 'eventShow']);

// --- Organiser form posts (work without JavaScript) ------------------------
$router->post('/events', [$eventController, 'storePage']);
$router->post('/events/{id}/delete', [$eventController, 'destroyPage']);
$router->post('/events/{id}', [$eventController, 'updatePage']);
$router->post('/events/{eventId}/attendees/{attendeeId}/status', [$attendeeController, 'updateStatusPage']);
$router->post('/events/{eventId}/attendees/{attendeeId}/checkin', [$attendeeController, 'checkInPage']);

// --- Public RSVP -----------------------------------------------------------
$router->get('/e/{slug}', [$publicController, 'show']);
$router->post('/e/{slug}', [$publicController, 'submitPage']);

// --- JSON API --------------------------------------------------------------
$router->get('/api/events', [$eventController, 'index']);
$router->post('/api/events', [$eventController, 'store']);
$router->get('/api/events/{id}', [$eventController, 'show']);
$router->put('/api/events/{id}', [$eventController, 'update']);
$router->delete('/api/events/{id}', [$eventController, 'destroy']);
$router->patch('/api/events/{eventId}/attendees/{attendeeId}', [$attendeeController, 'update']);
$router->get('/api/public/events/{slug}', [$publicController, 'apiShow']);
$router->post('/api/public/events/{slug}/rsvp', [$publicController, 'apiRsvp']);

$method = current_method();
if ($method === 'HEAD') {
    $method = 'GET';
}
$path = current_path();

$match = $router->match($method, $path);

if ($match === null) {
    if (str_starts_with($path, '/api/')) {
        json_response(['ok' => false, 'error' => 'Unknown API endpoint.'], 404);
    }
    render_not_found();
}

$handler = $match['handler'];
$params = $match['params'];
$handler(...$params);
