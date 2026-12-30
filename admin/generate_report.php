<?php
require_once 'admin_auth.php';



$type = $_GET['type'] ?? '';

if ($type === 'users_pdf' || $type === 'users_excel') {
    $data = $conn->query("SELECT user_id, fName, lName, email, role, created_at FROM users ORDER BY user_id ASC")->fetch_all(MYSQLI_ASSOC);
    $headers = ['ID', 'First Name', 'Last Name', 'Email', 'Role', 'Date Joined'];
    $filename = 'postify_users_report';

    if ($type === 'users_pdf') {
        generate_pdf($headers, $data, $filename);
    } else {
        generate_excel($headers, $data, $filename);
    }
}


if ($type === 'content_pdf' || $type === 'content_excel') {
    $sql = "SELECT c.content_id, c.title, c.type, u.email as author, c.views, 
            (SELECT COUNT(*) FROM likes WHERE content_id = c.content_id) as total_likes,
            c.upload_date
            FROM content c JOIN users u ON c.user_id = u.user_id
            ORDER BY c.content_id ASC";
    $data = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
    $headers = ['ID', 'Title', 'Type', 'Author', 'Views', 'Likes', 'Upload Date'];
    $filename = 'postify_content_report';

    if ($type === 'content_pdf') {
        generate_pdf($headers, $data, $filename);
    } else {
        generate_excel($headers, $data, $filename);
    }
}



function generate_pdf($headers, $data, $filename) {
    require_once '../lib/tcpdf/tcpdf.php';
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Postify Admin');
    $pdf->SetTitle($filename);
    $pdf->SetSubject('Postify Data Report');
    
    $pdf->AddPage('L'); // Landscape
    $pdf->SetFont('helvetica', '', 8);

    // Header
    $html = '<h1>' . ucwords(str_replace('_', ' ', $filename)) . '</h1>';
    $html .= '<table border="1" cellpadding="4">';
    $html .= '<thead><tr style="background-color:#dddddd;font-weight:bold;">';
    foreach($headers as $header) {
        $html .= '<th>' . htmlspecialchars($header) . '</th>';
    }
    $html .= '</tr></thead>';
    
    // Body
    $html .= '<tbody>';
    foreach ($data as $row) {
        $html .= '<tr>';
        foreach ($row as $cell) {
            $html .= '<td>' . htmlspecialchars($cell) . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';

    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output($filename . '.pdf', 'I'); // 'I' for inline display, 'D' for download
}

function generate_excel($headers, $data, $filename) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="' . $filename . '.csv"');
    header('Cache-Control: max-age=0');
    
    $output = fopen('php://output', 'w');
    
    // Write headers
    fputcsv($output, $headers);
    
    // Write data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}