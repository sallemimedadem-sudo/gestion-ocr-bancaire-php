/**
 * integration.js — Unique point de branchement vers le backend réel.
 * ------------------------------------------------------------------
 * Rien d'autre dans login.html/login.js n'a besoin d'être modifié :
 * seule cette fonction change selon le backend utilisé.
 *
 * Branchement actif : backend PHP + session serveur (api/auth/login.php).
 */
let DASHBOARD_URL = 'dashboard-user.php';

const AppAuth = {
  async login(email, password, mode) {
    const res = await fetch('api/auth/login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password, mode, csrf_token: CSRF_TOKEN }),
    });
    const data = await res.json();
    if (data.ok && data.dashboard_url) {
      DASHBOARD_URL = data.dashboard_url;
    }
    return { success: !!data.ok, message: data.message };
  },
};
