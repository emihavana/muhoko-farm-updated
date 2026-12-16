<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Scan page</title>
</head>

<body style="font-family: sans-serif; padding: 16px;">
    <h2>Scan a page</h2>

    <input type="file" id="photo" accept="image/*" capture="environment">
    <br><br>
    <img id="preview" style="max-width:100%; display:none;">
    <br>
    <button id="send" disabled>Read with AI</button>

    <pre id="result" style="white-space: pre-wrap; margin-top:16px;"></pre>

    <script>
        const photo = document.getElementById('photo');
        const preview = document.getElementById('preview');
        const send = document.getElementById('send');
        const result = document.getElementById('result');

        photo.addEventListener('change', () => {
            const f = photo.files[0];
            if (!f) return;
            preview.src = URL.createObjectURL(f);
            preview.style.display = 'block';
            send.disabled = false;
        });

        send.addEventListener('click', async () => {
            result.textContent = 'Reading...';
            send.disabled = true;

            const form = new FormData();
            form.append('image', photo.files[0]);

            try {
                const res = await fetch('/scan', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json',
                    },
                    body: form,
                });
                const text = await res.text();
                try {
                    result.textContent = JSON.stringify(JSON.parse(text), null, 2);
                } catch {
                    result.textContent = text;
                }
            } catch (e) {
                result.textContent = 'Error: ' + e.message;
            }
            send.disabled = false;
        });
    </script>
</body>

</html>