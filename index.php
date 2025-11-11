<?php
header("Content-Type: application/json");
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;
$input = json_decode(file_get_contents("php://input"), true);

switch($method) {

    // GET all users atau user by id
    case 'GET':
        if ($id) {
            $stmt = $conn->prepare("SELECT id, name, email, role, created_at, updated_at FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                echo json_encode(["success" => true, "data" => $user]);
            } else {
                echo json_encode(["success" => false, "message" => "User not found"]);
            }
        } else {
            $stmt = $conn->query("SELECT id, name, email, role, created_at, updated_at FROM users");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["success" => true, "data" => $users]);
        }
        break;

    // CREATE new user (POST)
    case 'POST':
        if (!isset($input['name'], $input['email'], $input['password'])) {
            echo json_encode(["success" => false, "message" => "Missing required fields"]);
            break;
        }
        $hashedPassword = password_hash($input['password'], PASSWORD_DEFAULT);
        $role = $input['role'] ?? 'user'; // default role
        $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$input['name'], $input['email'], $hashedPassword, $role])) {
            // Ambil ID user baru
            $newId = $conn->lastInsertId();

            // Ambil data lengkap user baru
            $stmt2 = $conn->prepare("SELECT id, name, email, role, created_at, updated_at FROM users WHERE id = ?");
            $stmt2->execute([$newId]);
            $newUser = $stmt2->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "message" => "User created",
                "data" => $newUser
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Failed to create user"]);
        }
        break;

    // UPDATE user (PUT) - ditambahkan menampilkan data terbaru setelah update
    case 'PUT':
        if (!$id) {
            echo json_encode(["success" => false, "message" => "User ID is required"]);
            break;
        }
        $fields = [];
        $values = [];

        if (isset($input['name'])) { $fields[] = "name = ?"; $values[] = $input['name']; }
        if (isset($input['email'])) { $fields[] = "email = ?"; $values[] = $input['email']; }
        if (isset($input['password'])) { $fields[] = "password_hash = ?"; $values[] = password_hash($input['password'], PASSWORD_DEFAULT); }
        if (isset($input['role'])) { $fields[] = "role = ?"; $values[] = $input['role']; }

        if (empty($fields)) {
            echo json_encode(["success" => false, "message" => "No fields to update"]);
            break;
        }

        $values[] = $id;
        $stmt = $conn->prepare("UPDATE users SET ".implode(", ", $fields)." WHERE id = ?");
        if ($stmt->execute($values)) {
            // Ambil data terbaru user setelah update
            $stmt2 = $conn->prepare("SELECT id, name, email, role, created_at, updated_at FROM users WHERE id = ?");
            $stmt2->execute([$id]);
            $updatedUser = $stmt2->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "message" => "User updated",
                "data" => $updatedUser
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Failed to update user"]);
        }
        break;

    // DELETE user
    case 'DELETE':
        if (!$id) {
            echo json_encode(["success" => false, "message" => "User ID is required"]);
            break;
        }
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        if ($stmt->execute([$id])) {
            echo json_encode(["success" => true, "message" => "User deleted"]);
        } else {
            echo json_encode(["success" => false, "message" => "Failed to delete user"]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Method Not Allowed"]);
        break;
}
?>
