(function () {
  const updateDisplayName = () => {
    const login = document.getElementById("user_login") ? document.getElementById("user_login").value.trim() : "";
    const firstName = document.getElementById("first_name") ? document.getElementById("first_name").value.trim() : "";
    const lastName = document.getElementById("last_name") ? document.getElementById("last_name").value.trim() : "";
    const secondLastName = document.getElementById("second_last_name") ? document.getElementById("second_last_name").value.trim() : "";
    const select = document.getElementById("user_display_name");

    if (!select) {
      return;
    }

    const currentVal = select.value;
    const options = [];

    if (login) {
      options.push(login);
    }
    if (firstName) {
      options.push(firstName);
    }
    if (lastName) {
      options.push(lastName);
    }
    if (firstName && lastName) {
      options.push(`${firstName} ${lastName}`);
      options.push(`${lastName} ${firstName}`);
    }
    if (secondLastName) {
      if (lastName) {
        options.push(`${lastName} ${secondLastName}`);
      }
      if (firstName && lastName) {
        options.push(`${firstName} ${lastName} ${secondLastName}`);
        options.push(`${lastName} ${secondLastName} ${firstName}`);
      }
    }

    const uniqueOptions = [...new Set(options.filter(Boolean))];
    if (uniqueOptions.length === 0) {
      uniqueOptions.push(login || "Usuario");
    }

    select.innerHTML = "";
    let matched = false;

    uniqueOptions.forEach((opt) => {
      const optionEl = document.createElement("option");
      optionEl.value = opt;
      optionEl.textContent = opt;
      if (opt === currentVal) {
        optionEl.selected = true;
        matched = true;
      }
      select.appendChild(optionEl);
    });

    if (!matched && select.options.length > 0) {
      select.selectedIndex = 0;
    }
  };

  document.addEventListener("DOMContentLoaded", function () {
    const trackedInputs = ["user_login", "first_name", "last_name", "second_last_name"];
    trackedInputs.forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener("input", updateDisplayName);
        el.addEventListener("change", updateDisplayName);
      }
    });
  });
})();
