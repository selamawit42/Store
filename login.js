document.getElementById('loginForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value.trim();
    const errorEl  = document.getElementById('error');

    errorEl.textContent = '';
    errorEl.style.color = 'red';

    if (!username) { errorEl.textContent = 'Please enter your username.'; return; }
    if (!password) { errorEl.textContent = 'Please enter your password.'; return; }

    const formData = new FormData();
    formData.append('username', username);
    formData.append('password', password);

    try {
        const res  = await fetch('php/login.php', { method: 'POST', body: formData });
        const text = await res.text();

        let data;
        try {
            data = JSON.parse(text);
        } catch {
            errorEl.textContent = 'Server error: ' + text.substring(0, 200);
            return;
        }

        if (data.success) {
            errorEl.style.color  = '#16a34a';
            errorEl.textContent  = 'Login successful, redirecting…';
            window.location.href = data.redirect;
        } else {
            errorEl.textContent = data.message || 'Invalid username or password.';
        }

    } catch (err) {
        errorEl.textContent = 'Network error: ' + err.message;
    }
});
