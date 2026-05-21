<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/utils.php';
require_once __DIR__ . '/lib/queries.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/actions.php';

session_start();
db(); // bootstrap DB

$path = currentPath();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// --- Routes POST (actions) -------------------------------------------------
if ($method === 'POST') {
    $action = (string) ($_POST['_action'] ?? '');
    $slug = (string) ($_POST['_slug'] ?? '');

    switch ($action) {
        case 'create_trip':         actionCreateTrip();
        // Espace organisateur
        case 'admin_login':         actionAdminLogin($slug);
        case 'admin_claim':         actionAdminClaim($slug);
        case 'admin_set_pin':       actionAdminSetPin($slug);
        case 'admin_logout':        actionAdminLogout($slug);
        case 'edit_trip':           actionEditTrip($slug);
        case 'delete_trip':         actionDeleteTrip($slug);
        // Structure (organisateur uniquement, vérifié dans les actions)
        case 'add_participant':     actionAddParticipant($slug);
        case 'remove_participant':  actionRemoveParticipant($slug);
        case 'add_category':        actionAddCategory($slug);
        case 'remove_category':     actionRemoveCategory($slug);
        // Contenu (équipage + organisateur)
        case 'update_diet':         actionUpdateDiet($slug);
        case 'toggle_attendance':   actionToggleAttendance($slug);
        case 'add_meal':            actionAddMeal($slug);
        case 'remove_meal':         actionRemoveMeal($slug);
        case 'update_meal_cook':    actionUpdateMealCook($slug);
        case 'add_meal_item':       actionAddMealItem($slug);
        case 'remove_meal_item':    actionRemoveMealItem($slug);
        case 'add_category_item':   actionAddCategoryItem($slug);
        case 'remove_category_item':actionRemoveCategoryItem($slug);
        case 'toggle_purchased':    actionTogglePurchased($slug);
    }
    http_response_code(400);
    exit('Unknown action');
}

// --- Routes GET (vues) -----------------------------------------------------
if ($path === '/' || $path === '') {
    require __DIR__ . '/views/home.php';
    exit;
}

// Lien admin secret : /t/<slug>/admin/<token>
if (preg_match('#^/t/([a-z0-9-]+)/admin/([a-f0-9]+)$#', $path, $m)) {
    $trip = tripBySlug($m[1]);
    if ($trip && (string) $trip['ownerToken'] !== '' && hash_equals((string) $trip['ownerToken'], $m[2])) {
        grantOwner($trip);
        redirect('/t/' . $trip['slug']);
    }
    http_response_code(404);
    require __DIR__ . '/views/404.php';
    exit;
}

if (preg_match('#^/t/([a-z0-9-]+)(/(.*))?$#', $path, $m)) {
    $slug = $m[1];
    $sub = $m[3] ?? '';
    $trip = tripBySlug($slug);
    if (!$trip) {
        http_response_code(404);
        require __DIR__ . '/views/404.php';
        exit;
    }
    $owner = isOwner($trip);
    switch ($sub) {
        case '':             require __DIR__ . '/views/trip.php'; exit;
        case 'participants': require __DIR__ . '/views/participants.php'; exit;
        case 'repas':        require __DIR__ . '/views/meals.php'; exit;
        case 'categories':   require __DIR__ . '/views/categories.php'; exit;
        case 'courses':      require __DIR__ . '/views/shopping.php'; exit;
        case 'admin':
            if ($owner) redirect('/t/' . $slug);
            require __DIR__ . '/views/admin.php';
            exit;
    }
}

http_response_code(404);
require __DIR__ . '/views/404.php';
