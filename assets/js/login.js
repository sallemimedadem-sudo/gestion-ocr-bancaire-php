/**
 * login.js — Comportement de la page de connexion.
 * La vérification des identifiants passe systématiquement par AppAuth.login()
 * défini dans integration.js : c'est le seul endroit à adapter à un backend réel.
 */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('loginForm');
  const errorBox = document.getElementById('formError');
  const errorMsg = document.getElementById('formErrorMsg');
  const submitBtn = document.getElementById('loginSubmit');
  const togglePwd = document.getElementById('togglePwd');
  const pwdInput = document.getElementById('password');

  togglePwd.addEventListener('click', () => {
    const isPwd = pwdInput.type === 'password';
    pwdInput.type = isPwd ? 'text' : 'password';
    togglePwd.innerHTML = isPwd ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
  });

  function showError(message) {
    errorMsg.textContent = message;
    errorBox.classList.add('show');
  }
  function hideError() {
    errorBox.classList.remove('show');
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideError();

    const email = document.getElementById('email').value.trim();
    const password = pwdInput.value;
    const remember = document.getElementById('remember').checked;

    if (!email || !password) {
      showError('Merci de renseigner votre email et votre mot de passe.');
      return;
    }

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Connexion...';

    try {
      const result = await AppAuth.login(email, password, typeof LOGIN_MODE !== 'undefined' ? LOGIN_MODE : null);
      if (result.success) {
        window.location.href = DASHBOARD_URL;
      } else {
        showError(result.message || 'Email ou mot de passe incorrect.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Connexion';
      }
    } catch (err) {
      showError("Impossible de se connecter au serveur. Merci de réessayer.");
      submitBtn.disabled = false;
      submitBtn.innerHTML = 'Connexion';
    }
  });
});
