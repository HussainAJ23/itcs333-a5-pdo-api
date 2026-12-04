<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;


function respond(int $code, $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}


function findProduct(PDO $pdo, $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}


function validate(array $data): array
{
    $errors = [];
    $name = $data['name'] ?? '';
    if (!is_string($name) || strlen(trim($name)) < 1 || strlen(trim($name)) > 100) {
        $errors['name'] = 'name is required (1-100 chars)';
    }
    if (!isset($data['price']) || !is_numeric($data['price']) || $data['price'] < 0) {
        $errors['price'] = 'price is required and must be >= 0';
    }
    if (isset($data['stock']) && (!is_int($data['stock']) || $data['stock'] < 0)) {
        $errors['stock'] = 'stock must be an integer >= 0';
    }
    return $errors;
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];


if ($method === 'GET') {
    if ($id === null) {
        $stmt = $pdo->prepare('SELECT * FROM products ORDER BY id');
        $stmt->execute();
        respond(200, $stmt->fetchAll());
    }
    $product = findProduct($pdo, $id);
    if (!$product) respond(404, ['error' => 'not found']);
    respond(200, $product);
}


if ($method === 'POST') {
    $errors = validate($body);
    if ($errors) respond(422, ['error' => 'validation', 'fields' => $errors]);

    $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
    $stmt->execute([trim($body['name']), $body['price'], $body['stock'] ?? 0]);
    respond(201, findProduct($pdo, $pdo->lastInsertId()));
}


if ($method === 'PUT') {
    if (!findProduct($pdo, $id)) respond(404, ['error' => 'not found']);

    $errors = validate($body);
    if ($errors) respond(422, ['error' => 'validation', 'fields' => $errors]);

    $stmt = $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?');
    $stmt->execute([trim($body['name']), $body['price'], $body['stock'] ?? 0, $id]);
    respond(200, findProduct($pdo, $id));
}


if ($method === 'DELETE') {
    if (!findProduct($pdo, $id)) respond(404, ['error' => 'not found']);

    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$id]);
    respond(200, ['deleted' => true]);
}
