/**
 * profile-loader.js
 * Loads profile data into sidebar + header avatar on every page.
 * Include this after the page HTML.
 *
 * Expects these IDs on the page:
 *   - sideAvatar      (img in sidebar)
 *   - sideUserName    (span in sidebar)
 *   - headerAvatar    (img in header top-right)
 *
 * Usage:
 *   <script src="../assets/js/profile-loader.js"></script>
 * or for pages one level up:
 *   <script src="assets/js/profile-loader.js"></script>
 */

(function () {
    // Default avatar — always works
    const DEFAULT = '../php/default_avatar.php';

    // Set safe fallback on all avatar images right away
    // so they show something even before fetch completes
    function setDefault(id) {
        var el = document.getElementById(id);
        if (el) {
            el.onerror = function () {
                this.onerror = null;          // prevent infinite loop
                this.src = DEFAULT;
                this.style.display = 'block'; // ensure visible
            };
            if (!el.src || el.src.includes('default')) {
                el.src = DEFAULT;
                el.style.display = 'block';
            }
        }
    }

    setDefault('sideAvatar');
    setDefault('headerAvatar');

    // Detect path depth (admin vs employee pages)
    const phpBase = '../php/';

    fetch(phpBase + 'get_profile.php')
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (!d.success) return;

            // Update name
            var nameEl = document.getElementById('sideUserName');
            if (nameEl) nameEl.textContent = d.name || d.username;

            // Update avatars only if a real photo exists
            if (d.photo) {
                var src = '../' + d.photo;
                ['sideAvatar', 'headerAvatar'].forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) {
                        el.style.display = 'block';
                        el.src = src;
                    }
                });
            }
        })
        .catch(function () {
            // Network error — default avatars already set above
        });
})();
