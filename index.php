<?php
require_once "db.php";
$events = $pdo->query("SELECT * FROM events ORDER BY event_date ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniGate | Campus Event Ticketing</title>
    <link href="https://jsdelivr.net" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container">
        <span class="navbar-brand fw-bold">🎟️ UniGate Campus Event Ticketing</span>
    </div>
</nav>

<div class="container">
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#store">1. Buy Tickets</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#gate">2. Gate Check-In Scanner</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#organizer">3. Organizer Portal</button></li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: STUDENT TICKET STORE -->
        <div class="tab-pane fade show active" id="store">
            <div class="row">
                <?php foreach ($events as $ev): ?>
                <div class="col-md-4 mb-3">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($ev['title']) ?></h5>
                            <p class="text-muted mb-1">📍 <?= htmlspecialchars($ev['venue']) ?></p>
                            <p class="text-muted mb-1">🗓️ <?= htmlspecialchars($ev['event_date']) ?></p>
                            <p class="fw-bold text-success">GHS <?= number_format($ev['price'], 2) ?> (<?= $ev['capacity'] ?> left)</p>
                            <button class="btn btn-primary w-100" onclick="buyTicket(<?= $ev['id'] ?>, '<?= addslashes($ev['title']) ?>', <?= $ev['price'] ?>)">
                                Buy Ticket
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Generated QR Ticket Display -->
            <div id="ticketBox" class="card mt-4 p-4 text-center border-success d-none">
                <h4 class="text-success">✅ Payment Successful! Your Entry Pass:</h4>
                <p id="passEvent" class="fw-bold mb-2"></p>
                <img id="passQr" class="mx-auto my-2" alt="QR Ticket" style="width: 200px;">
                <p id="passCode" class="font-monospace bg-dark text-white p-2 rounded mx-auto" style="max-width: 320px;"></p>
                <small class="text-muted">Test this code in the <strong>Gate Check-In Scanner</strong> tab.</small>
            </div>
        </div>

        <!-- TAB 2: GATE CHECK-IN SCANNER -->
        <div class="tab-pane fade" id="gate">
            <div class="card p-4 shadow-sm" style="max-width: 500px;">
                <h5>Gate QR / Ticket Verification</h5>
                <p class="text-muted small">Scanning a valid ticket marks it as USED so screenshots cannot be reused.</p>
                <input type="text" id="gateInput" class="form-control mb-3" placeholder="Enter or scan UNIGATE-XXXX">
                <button class="btn btn-dark w-100" onclick="verifyTicket()">Verify Entry</button>
                <div id="gateResult" class="alert mt-3 d-none"></div>
            </div>
        </div>

        <!-- TAB 3: ORGANIZER PORTAL -->
        <div class="tab-pane fade" id="organizer">
            <div class="card p-4 shadow-sm" style="max-width: 500px;">
                <h5>Publish New Campus Event</h5>
                <input type="text" id="evTitle" class="form-control mb-2" placeholder="Event Title (e.g., Hall Dinner)">
                <input type="text" id="evVenue" class="form-control mb-2" placeholder="Venue">
                <input type="datetime-local" id="evDate" class="form-control mb-2">
                <input type="number" id="evPrice" class="form-control mb-2" placeholder="Ticket Price (GHS)">
                <input type="number" id="evCap" class="form-control mb-3" placeholder="Capacity">
                <button class="btn btn-success w-100" onclick="createEvent()">Create Event</button>
            </div>
        </div>
    </div>
</div>

<script src="https://jsdelivr.net"></script>
<script>
async function buyTicket(eventId, title, price) {
    const studentName = prompt(`Buying ticket for ${title} (GHS ${price}).\nEnter Student Full Name:`);
    if (!studentName) return;
    const studentEmail = prompt("Enter Student Email:");
    if (!studentEmail) return;

    const res = await fetch("api.php?action=buy_ticket", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify({ event_id: eventId, student_name: studentName, student_email: studentEmail })
    });
    const data = await res.json();

    if (res.ok) {
        document.getElementById("ticketBox").classList.remove("d-none");
        document.getElementById("passEvent").innerText = data.event_title;
        document.getElementById("passQr").src = data.qr_url;
        document.getElementById("passCode").innerText = data.ticket_code;
        document.getElementById("gateInput").value = data.ticket_code;
    } else {
        alert(data.error);
    }
}

async function verifyTicket() {
    const code = document.getElementById("gateInput").value;
    const res = await fetch("api.php?action=checkin", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify({ ticket_code: code })
    });
    const data = await res.json();
    const alertBox = document.getElementById("gateResult");
    alertBox.className = `alert mt-3 ${data.valid ? 'alert-success' : 'alert-danger'}`;
    alertBox.innerText = data.message;
    alertBox.classList.remove("d-none");
}

async function createEvent() {
    const payload = {
        title: document.getElementById("evTitle").value,
        venue: document.getElementById("evVenue").value,
        event_date: document.getElementById("evDate").value,
        price: document.getElementById("evPrice").value,
        capacity: document.getElementById("evCap").value
    };
    const res = await fetch("api.php?action=create_event", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify(payload)
    });
    if (res.ok) {
        alert("Event published!");
        location.reload();
    }
}
</script>
</body>
</html>
