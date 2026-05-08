(function () {
  const body = document.body;
  const menuButton = document.querySelector("[data-menu-button]");
  const mobilePanel = document.querySelector("[data-mobile-panel]");
  const mobileBackdrop = document.querySelector("[data-mobile-backdrop]");

  function renderMenuIcon(open) {
    return "<span class='visually-hidden'>" + (open ? "Закрыть меню" : "Открыть меню") + "</span><span class='menu-icon " + (open ? "menu-icon--close" : "menu-icon--open") + "' aria-hidden='true'></span>";
  }

  function setMenuState(open) {
    if (!menuButton || !mobilePanel || !mobileBackdrop) {
      return;
    }

    menuButton.setAttribute("aria-expanded", String(open));
    menuButton.setAttribute("aria-label", open ? "Закрыть меню" : "Открыть меню");
    menuButton.innerHTML = renderMenuIcon(open);
    menuButton.classList.toggle("is-open", open);
    mobilePanel.classList.toggle("is-open", open);
    mobileBackdrop.classList.toggle("is-open", open);
    body.style.overflow = open ? "hidden" : "";
  }

  if (menuButton && mobilePanel && mobileBackdrop) {
    menuButton.innerHTML = renderMenuIcon(false);
    menuButton.addEventListener("click", function () {
      const open = menuButton.getAttribute("aria-expanded") !== "true";
      setMenuState(open);
    });

    mobileBackdrop.addEventListener("click", function () {
      setMenuState(false);
    });

    mobilePanel.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () {
        setMenuState(false);
      });
    });
  }

  const revealItems = document.querySelectorAll(".reveal");
  if ("IntersectionObserver" in window && revealItems.length) {
    const revealObserver = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            revealObserver.unobserve(entry.target);
          }
        });
      },
      {
        threshold: 0.18,
      }
    );

    revealItems.forEach(function (item) {
      revealObserver.observe(item);
    });
  } else {
    revealItems.forEach(function (item) {
      item.classList.add("is-visible");
    });
  }

  const yearNode = document.querySelector("[data-current-year]");
  if (yearNode) {
    yearNode.textContent = String(new Date().getFullYear());
  }

  const bookingForm = document.querySelector("[data-booking-form]");
  if (bookingForm) {
    const fields = {
      name: bookingForm.querySelector("[name='name']"),
      phone: bookingForm.querySelector("[name='phone']"),
      service: bookingForm.querySelector("[name='service']"),
      barber: bookingForm.querySelector("[name='barber']"),
      comment: bookingForm.querySelector("[name='comment']"),
    };
    const statusNode = bookingForm.querySelector("[data-form-status]");

    function formatPhoneValue(rawValue) {
      let digits = rawValue.replace(/\D/g, "");

      if (digits.startsWith("8")) {
        digits = "7" + digits.slice(1);
      }

      let localDigits = digits.startsWith("7") ? digits.slice(1) : digits;
      localDigits = localDigits.slice(0, 10);

      if (!localDigits.length && !digits.startsWith("7")) {
        return "";
      }

      let formatted = "+7";

      if (localDigits.length > 0) {
        formatted += " " + localDigits.slice(0, 3);
      }

      if (localDigits.length >= 4) {
        formatted += " " + localDigits.slice(3, 6);
      }

      if (localDigits.length >= 7) {
        formatted += "-" + localDigits.slice(6, 8);
      }

      if (localDigits.length >= 9) {
        formatted += "-" + localDigits.slice(8, 10);
      }

      return formatted;
    }

    function setFieldError(field, message) {
      if (!field) {
        return;
      }

      const errorNode = bookingForm.querySelector("[data-error-for='" + field.name + "']");
      field.classList.toggle("is-invalid", Boolean(message));
      if (errorNode) {
        errorNode.textContent = message || "";
      }
    }

    function setStatus(message, isError) {
      if (!statusNode) {
        return;
      }

      statusNode.textContent = message || "";
      statusNode.classList.toggle("is-error", Boolean(isError));
      statusNode.classList.toggle("is-success", Boolean(message) && !isError);
    }

    function clearErrors() {
      Object.keys(fields).forEach(function (fieldName) {
        setFieldError(fields[fieldName], "");
      });
    }

    function validateForm() {
      let hasError = false;
      const nameValue = fields.name.value.trim();
      const phoneValue = fields.phone.value.trim();
      const serviceValue = fields.service.value.trim();
      const phoneDigits = phoneValue.replace(/\D/g, "");

      clearErrors();
      setStatus("", false);

      if (nameValue.length < 2) {
        setFieldError(fields.name, "Введите имя не короче 2 символов.");
        hasError = true;
      }

      if (phoneDigits.length < 11) {
        setFieldError(fields.phone, "Введите корректный номер телефона.");
        hasError = true;
      }

      if (!serviceValue) {
        setFieldError(fields.service, "Выберите услугу.");
        hasError = true;
      }

      return !hasError;
    }

    if (fields.phone) {
      fields.phone.addEventListener("input", function () {
        fields.phone.value = formatPhoneValue(fields.phone.value);
      });

      fields.phone.addEventListener("keydown", function (event) {
        const allowedKeys = [
          "Backspace",
          "Delete",
          "Tab",
          "ArrowLeft",
          "ArrowRight",
          "Home",
          "End",
        ];

        if (allowedKeys.indexOf(event.key) !== -1 || event.ctrlKey || event.metaKey) {
          return;
        }

        if (!/^\d$/.test(event.key)) {
          event.preventDefault();
        }
      });

      fields.phone.addEventListener("paste", function (event) {
        event.preventDefault();
        const pastedText = (event.clipboardData || window.clipboardData).getData("text");
        fields.phone.value = formatPhoneValue(pastedText);
      });
    }

    bookingForm.addEventListener("submit", async function (event) {
      event.preventDefault();

      if (!validateForm()) {
        return;
      }

      const submitButton = bookingForm.querySelector("[type='submit']");
      const endpoint = bookingForm.getAttribute("action") || "backend/submit-booking.php";
      const payload = new FormData(bookingForm);

      if (submitButton) {
        submitButton.disabled = true;
      }

      setStatus("Сохраняем заявку в системе записи…", false);

      try {
        const response = await fetch(endpoint, {
          method: "POST",
          body: payload,
          headers: {
            Accept: "application/json",
          },
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
          clearErrors();

          if (data.errors) {
            Object.keys(data.errors).forEach(function (fieldName) {
              if (fields[fieldName]) {
                setFieldError(fields[fieldName], data.errors[fieldName]);
              }
            });
          }

          setStatus(data.message || "Не удалось сохранить заявку. Попробуйте ещё раз.", true);
          return;
        }

        bookingForm.reset();
        setStatus(data.message || "Заявка сохранена. Для подтверждения времени с вами свяжутся по телефону.", false);
      } catch (error) {
        setStatus("Не удалось отправить заявку на сервер. Проверьте работу PHP и подключение к базе данных.", true);
      } finally {
        if (submitButton) {
          submitButton.disabled = false;
        }
      }
    });
  }
})();
