<!DOCTYPE html>
<html lang="et">
<head>
    <meta charset="UTF-8">
    <title>JSON -> XML</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>XML teisendamiseks laadi üles JSON</h1>

<p id="message" class="message" style="text-align:center;"></p>

<!-- JSON faili üleslaadimine, mis saadetakse API-le. -->
<form id="import-form" enctype="multipart/form-data">
    <input class="export-button" type="file" name="jsonFile" accept="application/json" required>
    <button class="export-button" type="submit">Teisenda</button>
</form>

<button class="back-button" onclick="history.back()">Tagasi</button>

<script>
    // Saadame JSON faili API import endpointi ja kuvame sõnumi.
    const form = document.getElementById('import-form');
    const message = document.getElementById('message');

    form.addEventListener('submit', async event => {
        event.preventDefault();
        message.textContent = '';
        const formData = new FormData(form);
        try {
            const response = await fetch('api.php?action=import', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            if (!response.ok) {
                message.style.color = 'red';
                message.textContent = data.error || 'Viga importimisel.';
                return;
            }
            message.style.color = 'green';
            message.textContent = data.message || 'Fail uuendatud.';
        } catch (error) {
            message.style.color = 'red';
            message.textContent = 'Viga API päringus.';
        }
    });
</script>

</body>
</html>
