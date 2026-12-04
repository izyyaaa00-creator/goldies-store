document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;
    const pesan = document.getElementById('pesanLogin');

    try {
        const response = await fetch('auth.php?aksi=login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                username: username,
                password: password
            })
        });

        const hasil = await response.json();

        if (hasil.status) {
            window.location.href = 'admin.php';
        } else {
            pesan.textContent = hasil.pesan;
        }

    } catch (error) {
        pesan.textContent = 'Terjadi kesalahan saat login.';
        console.error(error);
    }
});