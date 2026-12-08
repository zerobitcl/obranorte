/**
 * Obra Norte — JS Vanilla mínimo
 * Menú accesible, FAQ, scroll a #contacto, fetch del formulario,
 * precarga de servicio por ruta / data-attribute.
 */
(function () {
  "use strict";

  var SERVICE_BY_PATH = {
    "/": "",
    "/construccion-casas/": "construccion-casas",
    "/ampliaciones-casas/": "ampliaciones-casas",
    "/reparacion-techos/": "reparacion-techos",
    "/remodelaciones/": "remodelaciones",
    "/quinchos-terrazas/": "quinchos-terrazas",
    "/radieres-cierres/": "radieres-cierres",
    "/estructuras-metalicas/": "estructuras-metalicas",
    "/obra-gruesa/": "obra-gruesa",
    "/estructura-metalcom/": "estructura-metalcom",
    "/terminaciones/": "terminaciones",
    "/cobertura/la-serena-coquimbo/": "cobertura-la-serena-coquimbo",
    "/cobertura/ovalle/": "cobertura-ovalle",
    "/cobertura/copiapo/": "cobertura-copiapo",
    "/cobertura/vallenar-caldera/": "cobertura-vallenar-caldera",
    "/la-serena/": "cobertura-la-serena-coquimbo",
    "/coquimbo/": "cobertura-la-serena-coquimbo",
    "/ovalle/": "cobertura-ovalle",
    "/vicuna/": "cobertura-la-serena-coquimbo",
    "/illapel/": "cobertura-ovalle",
    "/copiapo/": "cobertura-copiapo",
    "/caldera/": "cobertura-vallenar-caldera",
    "/vallenar/": "cobertura-vallenar-caldera",
    "/tierra-amarilla/": "cobertura-copiapo"
  };

  function qs(sel, root) {
    return (root || document).querySelector(sel);
  }

  function qsa(sel, root) {
    return Array.prototype.slice.call((root || document).querySelectorAll(sel));
  }

  function normalizePath(pathname) {
    var p = pathname || "/";
    if (p.length > 1 && p.charAt(p.length - 1) !== "/") {
      p += "/";
    }
    return p;
  }

  function initNav() {
    var toggle = qs("[data-nav-toggle]");
    var nav = qs("#site-nav");
    if (!toggle || !nav) return;

    var links = qsa("a", nav);

    function setOpen(open) {
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      toggle.setAttribute("aria-label", open ? "Cerrar menú" : "Abrir menú");
      nav.classList.toggle("is-open", open);
      document.body.style.overflow = open ? "hidden" : "";
      if (open) {
        var first = links[0];
        if (first) first.focus();
      } else if (document.activeElement && nav.contains(document.activeElement)) {
        toggle.focus();
      }
    }

    function isOpen() {
      return toggle.getAttribute("aria-expanded") === "true";
    }

    toggle.addEventListener("click", function () {
      setOpen(!isOpen());
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && isOpen()) {
        e.preventDefault();
        setOpen(false);
      }
    });

    links.forEach(function (link) {
      link.addEventListener("click", function () {
        if (window.matchMedia("(max-width: 767px)").matches && isOpen()) {
          setOpen(false);
        }
      });
    });
  }

  function initFaq() {
    qsa("[data-faq-item]").forEach(function (item) {
      var btn = qs("[data-faq-trigger]", item);
      var panel = qs("[data-faq-panel]", item);
      if (!btn || !panel) return;

      btn.setAttribute("aria-expanded", "false");
      panel.hidden = true;

      btn.addEventListener("click", function () {
        var open = btn.getAttribute("aria-expanded") === "true";
        btn.setAttribute("aria-expanded", open ? "false" : "true");
        item.classList.toggle("is-open", !open);
        panel.hidden = open;
      });
    });
  }

  function initContactScroll() {
    var form = qs("#form-contacto");
    var contact = qs("#contacto");
    if (!contact) return;

    qsa('a[href="#contacto"]').forEach(function (anchor) {
      anchor.addEventListener("click", function (e) {
        e.preventDefault();
        var reduce =
          window.matchMedia &&
          window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        contact.scrollIntoView({ behavior: reduce ? "auto" : "smooth", block: "start" });
        if (form) {
          window.setTimeout(function () {
            var first = qs("input:not([type=hidden]), select, textarea", form);
            if (first) first.focus({ preventScroll: true });
          }, reduce ? 0 : 350);
        }
        if (history.replaceState) {
          history.replaceState(null, "", "#contacto");
        }
      });
    });
  }

  function preloadService() {
    var select = qs("#servicio");
    if (!select) return;

    var fromData = document.body.getAttribute("data-servicio");
    var path = normalizePath(window.location.pathname);
    var mapped = SERVICE_BY_PATH[path] || "";
    var value = fromData || mapped;

    if (!value) return;

    var option = qsa("option", select).some(function (opt) {
      return opt.value === value;
    });
    if (option) {
      select.value = value;
    }
  }

  function isEmail(v) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
  }

  function isPhone(v) {
    var digits = v.replace(/\D/g, "");
    return digits.length >= 8 && digits.length <= 15;
  }

  function setStatus(el, type, message) {
    if (!el) return;
    el.className = "form__status is-visible is-" + type;
    el.textContent = message;
    el.setAttribute("role", type === "error" ? "alert" : "status");
  }

  function initForm() {
    var form = qs("#form-contacto");
    if (!form) return;

    var status = qs("#form-status", form);
    var submitBtn = qs('[type="submit"]', form);
    var endpoint = form.getAttribute("action") || "/contacto.php";

    form.addEventListener("submit", function (e) {
      e.preventDefault();

      var nombre = (qs("#nombre", form).value || "").trim();
      var contacto = (qs("#contacto-dato", form).value || "").trim();
      var servicio = (qs("#servicio", form).value || "").trim();
      var detalles = (qs("#detalles", form).value || "").trim();
      var hp = (qs("#empresa_web", form).value || "").trim();

      if (hp) {
        setStatus(status, "success", "Solicitud enviada. Te contactaremos pronto.");
        form.reset();
        preloadService();
        return;
      }

      if (nombre.length < 2 || nombre.length > 120) {
        setStatus(status, "error", "Ingresa un nombre válido (2 a 120 caracteres).");
        qs("#nombre", form).focus();
        return;
      }

      if (!contacto || (!isEmail(contacto) && !isPhone(contacto))) {
        setStatus(
          status,
          "error",
          "Ingresa un teléfono o correo electrónico válido."
        );
        qs("#contacto-dato", form).focus();
        return;
      }

      if (!servicio) {
        setStatus(status, "error", "Selecciona un servicio o comuna.");
        qs("#servicio", form).focus();
        return;
      }

      if (detalles.length > 1000) {
        setStatus(status, "error", "El detalle es demasiado largo (máx. 1000 caracteres).");
        qs("#detalles", form).focus();
        return;
      }

      var payload = {
        nombre: nombre,
        contacto: contacto,
        servicio: servicio,
        detalles: detalles,
        empresa_web: hp
      };

      if (submitBtn) submitBtn.disabled = true;
      setStatus(status, "sending", "Enviando solicitud…");

      fetch(endpoint, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json"
        },
        body: JSON.stringify(payload),
        credentials: "same-origin"
      })
        .then(function (res) {
          return res.json().then(function (data) {
            return { ok: res.ok, status: res.status, data: data };
          });
        })
        .then(function (result) {
          if (result.ok && result.data && result.data.ok) {
            setStatus(
              status,
              "success",
              result.data.message ||
                "Solicitud enviada. Te contactaremos a la brevedad."
            );
            form.reset();
            preloadService();
          } else {
            setStatus(
              status,
              "error",
              (result.data && result.data.message) ||
                "No se pudo enviar. Intenta nuevamente."
            );
          }
        })
        .catch(function () {
          setStatus(
            status,
            "error",
            "Error de conexión. Revisa tu red e intenta de nuevo."
          );
        })
        .finally(function () {
          if (submitBtn) submitBtn.disabled = false;
        });
    });
  }

  function initWebMcp() {
    var form = qs("#form-contacto");
    var ctx =
      (document.modelContext) ||
      (navigator.modelContext) ||
      null;
    if (!ctx || typeof ctx.registerTool !== "function") return;

    var inputSchema = {
      type: "object",
      properties: {
        nombre: { type: "string", description: "Nombre del solicitante" },
        contacto: {
          type: "string",
          description: "Teléfono o correo electrónico"
        },
        servicio: {
          type: "string",
          description: "Slug de servicio o comuna (select del formulario)"
        },
        detalles: {
          type: "string",
          description: "Detalles / m² aproximados (opcional)"
        }
      },
      required: ["nombre", "contacto", "servicio"],
      additionalProperties: false
    };

    try {
      ctx.registerTool({
        name: "solicitar_presupuesto",
        description:
          "Solicita un presupuesto referencial a Obra Norte vía el formulario web.",
        inputSchema: inputSchema,
        execute: function (args) {
          return new Promise(function (resolve) {
            var payload = {
              nombre: (args && args.nombre) || "",
              contacto: (args && args.contacto) || "",
              servicio: (args && args.servicio) || "",
              detalles: (args && args.detalles) || "",
              empresa_web: ""
            };
            var endpoint =
              (form && form.getAttribute("action")) || "/contacto.php";

            fetch(endpoint, {
              method: "POST",
              headers: {
                "Content-Type": "application/json",
                Accept: "application/json"
              },
              body: JSON.stringify(payload),
              credentials: "same-origin"
            })
              .then(function (res) {
                return res.json().then(function (data) {
                  return { ok: res.ok, data: data };
                });
              })
              .then(function (result) {
                var msg =
                  (result.data && result.data.message) ||
                  (result.ok
                    ? "Solicitud enviada."
                    : "No se pudo enviar la solicitud.");
                resolve({
                  content: [{ type: "text", text: msg }],
                  isError: !(result.ok && result.data && result.data.ok)
                });
              })
              .catch(function () {
                resolve({
                  content: [
                    {
                      type: "text",
                      text: "Error de conexión al enviar la solicitud."
                    }
                  ],
                  isError: true
                });
              });
          });
        }
      });
    } catch (err) {
      /* WebMCP no disponible o schema rechazado: el form annotated basta */
    }
  }

  function boot() {
    initNav();
    initFaq();
    initContactScroll();
    preloadService();
    initForm();
    initWebMcp();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
