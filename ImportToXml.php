<?php
$message = "";

//kas vorm saadeti ja fail on olemas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['jsonFile'])) {
    //kas faili üleslaadimine õnnestus
    if ($_FILES['jsonFile']['error'] === UPLOAD_ERR_OK) {

        $jsonContent = file_get_contents($_FILES['jsonFile']['tmp_name']);
        //JSON -> PHP massiiv
        $arrayData = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            die("Viga: vale JSON");
        }
        //PHP massiiv -> XML
        function arrayToXml($data, $rootElement = 'root', $level = 0) {
            $indent = str_repeat("    ", $level);
            $xml = "";

            // kui on numbrilise indeksiga massiiv
            if (is_array($data) && array_keys($data) === range(0, count($data) - 1)) {
                foreach ($data as $subValue) {
                    $xml .= arrayToXml($subValue, $rootElement, $level);
                }
                return $xml;
            }
            // XML atribuutide
            $attributes = "";
            if (is_array($data) && isset($data['@attributes'])) {
                foreach ($data['@attributes'] as $attrKey => $attrValue) {
                    $attributes .= " $attrKey=\"" . htmlspecialchars($attrValue) . "\"";
                }
                unset($data['@attributes']);
            }
            //kas andmed massiivis
            if (is_array($data)) {
                $xml .= "$indent<$rootElement$attributes>\n";
                foreach ($data as $key => $value) {
                    $xml .= arrayToXml($value, $key, $level + 1);
                }
                $xml .= "$indent</$rootElement>\n";
            } else {
                $xml .= "$indent<$rootElement$attributes>" . htmlspecialchars($data) . "</$rootElement>\n";
            }

            return $xml;
        }

        
        $xmlData = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<eksamid>\n";

        if (isset($arrayData['eksam'])) {
            $xmlData .= arrayToXml($arrayData['eksam'], 'eksam', 1);
        }

        $xmlData .= "</eksamid>\n";

        //salvestan XML faili
        file_put_contents(__DIR__ . "/XML/eksamid.xml", $xmlData);
         // edukas teade kasutajale
        $message = "Fail <b>eksamid.xml</b> edukalt uuendatud!";
    } 
    else {
        //kui faili üleslaadimine ebaõnnestus
        $message = "Faili üleslaadimise viga!";
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>JSON -> XML</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f9f9f9;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        h1 {
            text-align: center;
            color: #4CAF50;
        }
        .export-button {
            display: block;
            margin: 20px auto;
            padding: 12px 24px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: background-color 0.3s ease;
        }
        .export-button:hover {
            background-color: #45a049;
        }
        form {
            text-align: center;
            margin-bottom: 20px;
        }
        .back-button {
            display: block;
            margin: 20px auto;
            padding: 12px 24px;
            background-color: #B3B3B3;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: background-color 0.3s ease;
        }
        .back-button:hover {
            background-color: #A8A8A8;
        }
        .message {
            text-align: center;
            font-weight: bold;
            color: green;
        }
    </style>
</head>
<body>

<h1>XML teisendamiseks laadi üles JSON</h1>

<?php if (!empty($message)): ?>
    <p class="message"><?= $message ?></p>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <input class="export-button" type="file" name="jsonFile" accept="application/json" required>
    <button class="export-button" type="submit">Teisenda</button>
</form>

<button class="back-button" onclick="history.back()">Tagasi</button>

</body>
</html>
