<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { http_response_code(403); exit('Access denied'); }

$type = sanitize($_GET['type'] ?? 'bookings');
$from = sanitize($_GET['from'] ?? date('Y-m-01'));
$to   = sanitize($_GET['to']   ?? date('Y-m-d'));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $type . '_' . $from . '_to_' . $to . '.csv"');
$out = fopen('php://output', 'w');

if ($type === 'bookings') {
    fputcsv($out, ['Booking Ref','Customer Name','Phone','Email','Package/Hotel','Travel Date','Adults','Children','Total (₹)','Paid (₹)','Due (₹)','Payment Status','Booking Status','Source','Booked On']);
    $stmt = db()->prepare("
        SELECT b.booking_ref, b.lead_name, b.lead_phone, b.lead_email,
               COALESCE(p.name, h.name) AS item_name,
               b.travel_date, b.num_adults, b.num_children,
               b.total_amount, b.paid_amount, b.due_amount,
               b.payment_status, b.booking_status, b.source, b.created_at
        FROM bookings b
        LEFT JOIN packages p ON b.package_id=p.id
        LEFT JOIN hotels h ON b.hotel_id=h.id
        WHERE DATE(b.created_at) BETWEEN ? AND ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$from, $to]);
    while ($row = $stmt->fetch()) {
        fputcsv($out, [
            $row['booking_ref'], $row['lead_name'], $row['lead_phone'], $row['lead_email'],
            $row['item_name'] ?? '-', $row['travel_date'] ?? '-',
            $row['num_adults'], $row['num_children'],
            $row['total_amount'], $row['paid_amount'], $row['due_amount'],
            $row['payment_status'], $row['booking_status'], $row['source'],
            $row['created_at']
        ]);
    }
} elseif ($type === 'leads') {
    fputcsv($out, ['ID','Name','Phone','Email','Destination','Budget','Travel Date','Adults','Children','Source','Status','Follow-up Date','Received On']);
    $stmt = db()->prepare("SELECT * FROM enquiries WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC");
    $stmt->execute([$from, $to]);
    while ($row = $stmt->fetch()) {
        fputcsv($out, [
            $row['id'], $row['name'], $row['phone'], $row['email'] ?? '',
            $row['destination'] ?? '', $row['budget'] ?? '', $row['travel_date'] ?? '',
            $row['adults'], $row['children'], $row['source'],
            $row['lead_status'], $row['follow_up_date'] ?? '', $row['created_at']
        ]);
    }
}
fclose($out);
