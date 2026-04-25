<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

$dataFile = __DIR__ . '/../../data/products.json';

// Helper: read products from JSON file
function readProducts($file) {
    if (!file_exists($file)) return [];
    $json = file_get_contents($file);
    return json_decode($json, true) ?? [];
}

// Helper: write products to JSON file
function writeProducts($file, $products) {
    file_put_contents($file, json_encode(array_values($products), JSON_PRETTY_PRINT));
}

$method = $_SERVER['REQUEST_METHOD'];

// -----------------------------------------------
// GET /api/products/?id=1 — Retrieve single product
// -----------------------------------------------
if ($method === 'GET' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $products = readProducts($dataFile);

    foreach ($products as $product) {
        if ($product['id'] === $id) {
            http_response_code(200);
            echo json_encode(["success" => true, "data" => $product]);
            exit;
        }
    }

    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Product not found"]);
    exit;
}

// -----------------------------------------------
// PUT /api/products/?id=1 — Update a product
// -----------------------------------------------
if ($method === 'PUT' && isset($_GET['id'])) {
    $id    = (int) $_GET['id'];
    $input = json_decode(file_get_contents("php://input"), true);

    $products = readProducts($dataFile);
    $found    = false;

    foreach ($products as &$product) {
        if ($product['id'] === $id) {
            if (!empty($input['product'])) {
                $product['product'] = htmlspecialchars(strip_tags($input['product']));
            }
            if (isset($input['price'])) {
                $product['price'] = (float) $input['price'];
            }
            $updated = $product;
            $found   = true;
            break;
        }
    }
    unset($product);

    if (!$found) {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Product not found"]);
        exit;
    }

    writeProducts($dataFile, $products);
    http_response_code(200);
    echo json_encode(["success" => true, "message" => "Product updated", "data" => $updated]);
    exit;
}

// -----------------------------------------------
// DELETE /api/products/?id=1 — Delete a product
// -----------------------------------------------
if ($method === 'DELETE' && isset($_GET['id'])) {
    $id       = (int) $_GET['id'];
    $products = readProducts($dataFile);
    $filtered = array_filter($products, fn($p) => $p['id'] !== $id);

    if (count($filtered) === count($products)) {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Product not found"]);
        exit;
    }

    writeProducts($dataFile, $filtered);
    http_response_code(200);
    echo json_encode(["success" => true, "message" => "Product deleted"]);
    exit;
}

// Fallback for unsupported methods
http_response_code(405);
echo json_encode(["success" => false, "message" => "Method not allowed"]);