document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector(".login-form");
  const message = document.getElementById("login-message");
  const button = form.querySelector(".btn-login");
  const username = form.elements.namedItem("username");
  const password = form.elements.namedItem("password");

  function hideMessage() {
    message.hidden = true;
    message.textContent = "";
    message.classList.remove("is-error", "is-info");
  }

  function showMessage(text, type) {
    message.textContent = text;
    message.classList.remove("is-error", "is-info");
    message.classList.add(`is-${type}`);
    message.hidden = false;
  }

  form.addEventListener("submit", (event) => {
    hideMessage();

    if (!username.value.trim()) {
      event.preventDefault();
      showMessage("NIM atau Username wajib diisi.", "error");
      username.focus();
      return;
    }

    if (!password.value) {
      event.preventDefault();
      showMessage("Password wajib diisi.", "error");
      password.focus();
      return;
    }

    button.disabled = true;
    button.textContent = "Memproses...";
  });

  form.querySelectorAll("input").forEach((input) => {
    input.addEventListener("input", hideMessage);
  });
});
