<!DOCTYPE html>
<html>
<head>
    <title>CSV Upload Test</title>
</head>
<body>
    <h2>CSV Upload Test</h2>
    <form method="post" enctype="multipart/form-data">
        <input type="file" name="csvfile" accept=".csv">
        <button type="submit">Upload</button>
    </form>
    <pre>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "FILES:\n";
    print_r($_FILES);

    if (isset($_FILES['csvfile']) && $_FILES['csvfile']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['csvfile']['tmp_name'];
        echo "\nFirst 5 lines of uploaded file:\n";
        $lines = file($tmp);
        for ($i = 0; $i < min(5, count($lines)); $i++) {
            echo htmlspecialchars($lines[$i]);
        }
    } else {
        echo "\nNo file uploaded or upload error.\n";
    }
}
?>
    </pre>
</body>
            $uploadDir = __DIR__ . '/../src/upload/';
