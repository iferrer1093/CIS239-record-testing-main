<?php
include __DIR__ . "/data/db.php";
include __DIR__ . "/data/functions.php";

session_start();

$view   = filter_input(INPUT_GET, 'view') ?: 'list';
$action = filter_input(INPUT_POST, 'action');

// I think that the require_login() function runs whenever we first land on the page and it shows us the login page so that way someone can create a user to use the website.
// I think that this require_login() function is here because we don't want to display the page to somebody that isn't a user.

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ?view=login');
        exit;
    }
}

$public_views   = ['login', 'register'];
$public_actions = ['login', 'register'];

if ($action && !in_array($action, $public_actions, true)) {
    require_login();
}

if (!$action && !in_array($view, $public_views, true)) {
    require_login();
}



switch ($action) {


    // The differences between login and register is the amount of information that we are giving the page since login only requires two inputs from the user, with those being the username and password chunks. 
    // This login case is also checking for if the user even exists within the database whereas the register only checks if the username exists within the database
    case 'login':
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username && $password) {
        $user = user_find_by_username($username);
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $view = 'list';
        } else {
            $login_error = "Invalid username or password.";
            $view = 'login';
        }
    } else {
        $login_error = "Enter both fields.";
        $view = 'login';
    }
    break;

case 'logout':
    $_SESSION = [];
    session_destroy();
    session_start();
    $view = 'login';
    break;

    // The register case prompts the user for 4 different inputs and checks if the username is the same as any other ones in the database
    // The register case also creates a hash for whatever password the user enters and saves all of that information within the database.
case 'register':
    $username  = trim((string)($_POST['username'] ?? ''));
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $password  = (string)($_POST['password'] ?? '');
    $confirm   = (string)($_POST['confirm_password'] ?? '');

    if ($username && $full_name && $password && $password === $confirm) {
        $existing = user_find_by_username($username);
        if ($existing) {
            $register_error = "That username already exists.";
            $view = 'register';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            user_create($username, $full_name, $hash);

            $user = user_find_by_username($username);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $view = 'list';
        }
    } else {
        $register_error = "Complete all fields and match passwords.";
        $view = 'register';
    }
    break;


    // The cart contains the record_id mixed variable here that was defined in purchase_create from the functions page.
    // If the record_id isn't set then the cart is blank but if it isn't then it'll add the record into the cart and display the list page.
    // The data inside of the $_SESSION['cart'] array would be things like the title and whatever else would be called from the record_id wherever it matches an album. 

    case 'add_to_cart':
    require_login();
    $record_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($record_id) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $_SESSION['cart'][] = $record_id;
    }
    $view = 'list';
    break;

    // On checkout it creates the mixed variable cart_ids and sets it equal to the $_SESSION['cart'] that we had defined from the add to cart section
    // The checkout uses the purchaes_create() function to match the user id to the session as well as using a for loop to grab whatever albums we have in our cart and adding it to the purchase.
case 'checkout':
    require_login();
    $cart_ids = $_SESSION['cart'] ?? [];

    if ($cart_ids) {
        foreach ($cart_ids as $rid) {
            purchase_create((int)$_SESSION['user_id'], (int)$rid);
        }
        $_SESSION['cart'] = [];
    }
    $view = 'checkout_success';
    break;

    case 'create':
        $ids = (array)
        $title    = trim((string)(filter_input(INPUT_POST, 'title') ?? ''));
        $artist   = trim((string)(filter_input(INPUT_POST, 'artist') ?? ''));
        $price    = (float)(filter_input(INPUT_POST, 'price') ?? 0);
        $format_id = (int)(filter_input(INPUT_POST, 'format_id') ?? 0);

        if ($ids && $title && $artist && $format_id) {
            records_by_ids($ids, $title, $artist, $price, $format_id);
            $view = 'created';
        } else {
            $view = 'create';
        }
        break;

    case 'delete':
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $deleted = record_delete($id);
        }
        $view = 'deleted';
        break;

    case 'edit':
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $record = record_get($id);
        }
        $view = 'create';
        break;

    case 'update':
        $id        =         filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $title     = (string)filter_input(INPUT_POST, 'title',  FILTER_UNSAFE_RAW);
        $artist    = (string)filter_input(INPUT_POST, 'artist', FILTER_UNSAFE_RAW);
        $price_in  =         filter_input(INPUT_POST, 'price',   FILTER_UNSAFE_RAW);
        $format_id =         filter_input(INPUT_POST, 'format_id', FILTER_VALIDATE_INT);

        $price = is_numeric($price_in) ? (float)$price_in : null;

        if ($id && $title !== '' && $artist !== '' && $price !== null && $format_id) {
            record_update($id, $title, $artist, $price, (int)$format_id);
        }
        $view = 'updated';
        break;

}

if ($view === 'cart') {
    $cart_ids = $_SESSION['cart'] ?? [];
    $records_in_cart = record_get($cart_ids);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>W. Viktor Gray - Record Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
</head>

<body class="container py-4">
    <?php include __DIR__ . '/components/nav.php'; ?>
    <br>
    <?php 
if ($view === 'login') {
    include __DIR__ . '/partials/login_form.php';
}
elseif ($view === 'register') {
    include __DIR__ . '/partials/register_form.php';
}
elseif ($view === 'cart') {
    include __DIR__ . '/partials/cart.php';
}
elseif ($view === 'checkout_success') {
    include __DIR__ . '/partials/checkout_success.php';
}
elseif ($view === 'list') {
    include __DIR__ . '/partials/records-list.php';
}
elseif ($view === 'create') {
    include __DIR__ . '/partials/record-form.php';
}
elseif ($view === 'created') {
    include __DIR__ . '/partials/record-created.php';
}
elseif ($view === 'deleted') {
    include __DIR__ . '/partials/record-deleted.php';
}?>

</body>

</html>