<?php

require_once __DIR__ . '/db.php';



function formats_all(): array
{
    $pdo = get_pdo();
    $stmt = $pdo->prepare("
        SELECT * 
        FROM formats
        ORDER BY name DESC
    ");

    $stmt->execute();
    return $stmt->fetchAll();
}

function records_all(): array
{
    $pdo = get_pdo();
    $stmt = $pdo->prepare("
        SELECT r.title, r.artist, r.price, f.name, r.id
        FROM records AS r
        JOIN formats AS f ON f.id = r.format_id
    ");

    $stmt->execute();
    return $stmt->fetchAll();
}

function record_insert(string $title, string $artist, float $price, int $format_id): void
{
    $pdo = get_pdo();
    $stmt = $pdo->prepare("
        INSERT INTO records (title, artist, price, format_id)
        VALUES (:title, :artist, :price, :format_id)
    ");
    $stmt->execute([
        ':title'     => $title,
        ':artist'    => $artist,
        ':price'     => $price,
        ':format_id' => $format_id
    ]);
}

function formats_all_query(): array
{
    $pdo = get_pdo();
    return $pdo->query("SELECT id, name FROM formats ORDER BY name")->fetchAll();
}

function record_delete(int $id): int
{
    $pdo = get_pdo();
    $stmt = $pdo->prepare("DELETE FROM records WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount();
}

function record_get(int $id): ?array
{
    $pdo = get_pdo();
    $sql = "SELECT r.id, r.title, r.artist, r.price, r.format_id, f.name AS format_name
                FROM records r
                JOIN formats f ON f.id = r.format_id
                WHERE r.id = :id
                LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}


function record_update(int $id, string $title, string $artist, float $price, int $format_id): int
{
    $pdo = get_pdo();
    $sql = "UPDATE records
                SET title = :title,
                artist = :artist,
                price = :price,
                format_id = :format_id
                WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':title'     => $title,
        ':artist'    => $artist,
        ':price'     => $price,
        ':format_id' => $format_id,
        ':id'        => $id
    ]);
    return $stmt->rowCount();
}

// This function creates the user and inserts them into our SQL database
// This function takes 3 parameters all of which being strings. One is for the username, one is for the user's full name, and one is for the password hash key.
// I think that this function might return the username and fullname strings to the user but not their password hash key.
function user_create(string $username, string $full_name, string $hash): void {
    $pdo = get_pdo();
    $sql = "INSERT INTO users (username, full_name, password_hash)
            VALUES (:u, :f, :p)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':u'=>$username, ':f'=>$full_name, ':p'=>$hash]);
}

// This function fetches all of the usernames from the database to make sure that there's no duplicate usernames inside of the database.
// This function only takes the username parameter since that's the only chunk that it needs
// This one should return the username and tell if it's already been used in the database or not. 
function user_find_by_username(string $username): ?array {
    $pdo = get_pdo();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :u");
    $stmt->execute([':u'=>$username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// This function is grabbing all of the records we have in our database by their ID number
// This function takes the array ID parameter which would show us all of the albums that we have in an array
// This one should return all of the records that we have inside of our database
function records_by_ids(array $ids): array {
    if (empty($ids)) return [];
    $pdo = get_pdo();
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT r.id, r.title, r.artist, r.price, f.name
            FROM records r
            JOIN formats f ON r.format_id = f.id
            WHERE r.id IN ($ph)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($ids);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// This function inserts all of the records inside of a user's cart according to their user_id number and grabbing all of the records they have inside of their cart and adding them to a new table for purchases
// The parameters that this function takes are the user_id and record_id numbers to make sure that whatever the user has in their cart only correlates to them.
function purchase_create(int $user_id, int $record_id): void {
    $pdo = get_pdo();
    $sql = "INSERT INTO purchases (user_id, record_id, purchase_date)
            VALUES (:u, :r, NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':u'=>$user_id, ':r'=>$record_id]);
}