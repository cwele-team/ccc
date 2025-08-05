<?php
header('Content-Type: application/json');

// Włącz pełne raportowanie błędów PHP
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection file
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Handle GET request for categories
    $categories = [];
    try {
        $sql = "SELECT string_techniczna FROM Kategorie_problemow";
        $result = $conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row['string_techniczna'];
            }
            $result->free();
        } else {
            // Logowanie błędu zapytania SQL
            error_log("Błąd zapytania do bazy danych (GET): " . $conn->error);
            http_response_code(500);
            echo json_encode(['error' => 'Błąd serwera podczas pobierania kategorii: ' . $conn->error]);
            exit();
        }
    } catch (Exception $e) {
        // Logowanie ogólnego wyjątku
        error_log("Wyjątek podczas pobierania kategorii (GET): " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Wystąpił nieoczekiwany błąd podczas pobierania kategorii: ' . $e->getMessage()]);
        exit();
    } finally {
        // Zamknięcie połączenia tylko jeśli nie jest to POST request, który będzie używał tego samego połączenia
        // W tym przypadku, ponieważ GET i POST są oddzielnie, można zamknąć.
        if ($conn) {
            $conn->close();
        }
    }
    echo json_encode($categories);

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle POST request for form submission
    $categoryName = $_POST['category'] ?? '';
    $email = $_POST['email'] ?? '';
    $description = $_POST['description'] ?? '';

    // Logowanie otrzymanych danych POST
    error_log("Otrzymane dane POST: " . print_r($_POST, true));

    if (empty($categoryName) || empty($email) || empty($description)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Wszystkie pola są wymagane.']);
        exit();
    }

    try {
        // 1. Get category ID from Kategorie_problemow
        $stmt = $conn->prepare("SELECT id FROM Kategorie_problemow WHERE string_techniczna = ?");
        if (!$stmt) {
            // Logowanie błędu przygotowania zapytania
            error_log("Błąd przygotowania zapytania (SELECT category ID): " . $conn->error);
            throw new Exception("Błąd przygotowania zapytania (SELECT category ID): " . $conn->error);
        }
        $stmt->bind_param("s", $categoryName);
        $stmt->execute();
        $result = $stmt->get_result();
        $categoryRow = $result->fetch_assoc();
        $stmt->close();

        if (!$categoryRow) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Wybrana kategoria nie istnieje.']);
            exit();
        }
        $categoryId = $categoryRow['id'];
        error_log("Znaleziono categoryId: " . $categoryId);

        // 2. Insert data into Zgloszenia table
        $stmt = $conn->prepare("INSERT INTO Zgloszenia (kat_problemu, email, opis, data_zgloszenia) VALUES (?, ?, ?, NOW())");
        if (!$stmt) {
            // Logowanie błędu przygotowania zapytania
            error_log("Błąd przygotowania zapytania (INSERT Zgloszenia): " . $conn->error);
            throw new Exception("Błąd przygotowania zapytania (INSERT Zgloszenia): " . $conn->error);
        }
        $stmt->bind_param("iss", $categoryId, $email, $description);

        if ($stmt->execute()) {
            error_log("Zgłoszenie zostało wysłane pomyślnie.");
            echo json_encode(['success' => true, 'message' => 'Zgłoszenie zostało wysłane pomyślnie.']);
        } else {
            // Logowanie błędu wykonania zapytania
            error_log("Błąd wykonania zapytania (INSERT Zgloszenia): " . $stmt->error);
            throw new Exception("Błąd wykonania zapytania (INSERT Zgloszenia): " . $stmt->error);
        }
        $stmt->close();

    } catch (Exception $e) {
        // Logowanie ogólnego wyjątku podczas przetwarzania zgłoszenia
        error_log("Wyjątek podczas przetwarzania zgłoszenia (POST): " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Wystąpił błąd serwera podczas wysyłania zgłoszenia: ' . $e->getMessage()]);
    } finally {
        if ($conn) {
            $conn->close();
        }
    }
} else {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Metoda niedozwolona.']);
}
?>
