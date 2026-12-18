<?php
header("Content-Type: application/json");
require_once "db.php";

// Replace with your free Paystack Test Secret Key from https://paystack.com
define("PAYSTACK_SECRET_KEY", "sk_test_your_paystack_secret_key_here");

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents("php://input"), true);

// FEATURE 1: Organizer Creates Event
if ($action === "create_event" && $_SERVER["REQUEST_METHOD"] === "POST") {
    $stmt = $pdo->prepare("INSERT INTO events (title, venue, event_date, price, capacity) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $input["title"],
        $input["venue"],
        $input["event_date"],
        $input["price"],
        $input["capacity"]
    ]);
    echo json_encode(["message" => "Event created successfully!"]);
    exit;
}

// FEATURE 2: Buy Ticket + External Service (Paystack Sandbox) + Issue QR Code
if ($action === "buy_ticket" && $_SERVER["REQUEST_METHOD"] === "POST") {
    $event_id = (int)$input["event_id"];
    $name = trim($input["student_name"]);
    $email = trim($input["student_email"]);
    $reference = $input["reference"] ?? ("UG-" . strtoupper(bin2hex(random_bytes(4))));

    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event || $event["capacity"] <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "Event unavailable or sold out."]);
        exit;
    }

    // External Service Verification (Paystack Sandbox API)
    if (PAYSTACK_SECRET_KEY !== "sk_test_your_paystack_secret_key_here") {
        $ch = curl_init("https://paystack.co" . rawurlencode($reference));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer " . PAYSTACK_SECRET_KEY]);
        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);

        if (!isset($response["data"]["status"]) || $response["data"]["status"] !== "success") {
            http_response_code(400);
            echo json_encode(["error" => "Paystack sandbox verification failed."]);
            exit;
        }
    }

    // Generate unique single-use ticket code
    $ticket_code = "UNIGATE-" . strtoupper(bin2hex(random_bytes(5)));

    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO tickets (ticket_code, event_id, student_name, student_email) VALUES (?, ?, ?, ?)")
        ->execute([$ticket_code, $event_id, $name, $email]);
    $pdo->prepare("INSERT INTO payments (reference, ticket_code, amount) VALUES (?, ?, ?)")
        ->execute([$reference, $ticket_code, $event["price"]]);
    $pdo->prepare("UPDATE events SET capacity = capacity - 1 WHERE id = ?")
        ->execute([$event_id]);
    $pdo->commit();

    echo json_encode([
        "message" => "Payment confirmed!",
        "ticket_code" => $ticket_code,
        "event_title" => $event["title"],
        "qr_url" => "https://qrserver.com" . urlencode($ticket_code)
    ]);
    exit;
}

// FEATURE 3: Gate Check-In Scanner (Prevents Screenshot Reuse)
if ($action === "checkin" && $_SERVER["REQUEST_METHOD"] === "POST") {
    $code = trim($input["ticket_code"] ?? "");

    $stmt = $pdo->prepare("
        SELECT t.*, e.title AS event_title 
        FROM tickets t 
        JOIN events e ON t.event_id = e.id 
        WHERE t.ticket_code = ?
    ");
    $stmt->execute([$code]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {
        http_response_code(404);
        echo json_encode(["valid" => false, "message" => "INVALID TICKET: Code not found."]);
        exit;
    }

    if ($ticket["status"] === "USED") {
        http_response_code(400);
        echo json_encode(["valid" => false, "message" => "REJECTED: Ticket already used by {$ticket['student_name']}!"]);
        exit;
    }

    $pdo->prepare("UPDATE tickets SET status = 'USED' WHERE ticket_code = ?")->execute([$code]);
    echo json_encode([
        "valid" => true,
        "message" => "ENTRY APPROVED: Welcome {$ticket['student_name']} ({$ticket['event_title']})"
    ]);
    exit;
}
?>
