<?php
require_once '../config.php';
header('Content-Type: application/json');


$query = isset($_GET['query']) ? trim($_GET['query']) : '';
$results = [];

if (strlen($query) >= 2) {
    $search_term = "%" . $query . "%";


    $sql = "SELECT c.content_id, c.title, c.type, u.fName, u.lName 
            FROM content c
            JOIN users u ON c.user_id = u.user_id
            WHERE c.title LIKE ? OR u.fName LIKE ? OR u.lName LIKE ?
            ORDER BY c.views DESC
            LIMIT 5";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $search_term, $search_term, $search_term);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        $results = $result->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
}


echo json_encode($results);

$conn->close();
?>