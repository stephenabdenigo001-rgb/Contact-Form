<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Contact</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --ink: #0e0e0e;
      --ink-soft: #5a5a52;
      --ink-ghost: #a8a89e;
      --paper: #f5f3ee;
      --gold: #b89a6a;
      --gold-light: #d4b98a;
      --red: #c0392b;
      --red-bg: #fdf2f1;
      --line: rgba(14,14,14,0.12);
      --ease: cubic-bezier(0.16, 1, 0.3, 1);
    }

    html, body { height: 100%; }

    body {
      font-family: 'DM Sans', sans-serif;
      font-weight: 300;
      background: var(--paper);
      color: var(--ink);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem 1rem;
    }

    body::before {
      content: '';
      position: fixed;
      inset: 0;
      background:
        repeating-linear-gradient(0deg, transparent, transparent 79px, var(--line) 79px, var(--line) 80px),
        repeating-linear-gradient(90deg, transparent, transparent 79px, var(--line) 79px, var(--line) 80px);
      pointer-events: none;
      opacity: 0.45;
    }

    .wrapper {
      width: 100%;
      max-width: 560px;
      position: relative;
      z-index: 1;
    }

    .masthead {
      margin-bottom: 3rem;
      animation: fadeUp 0.8s var(--ease) both;
    }

    .eyebrow {
      font-family: 'DM Sans', sans-serif;
      font-size: 10px;
      font-weight: 500;
      letter-spacing: 0.25em;
      text-transform: uppercase;
      color: var(--gold);
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 0.75rem;
    }

    .eyebrow::after {
      content: '';
      flex: 1;
      height: 1px;
      background: var(--gold);
      opacity: 0.5;
    }

    h1 {
      font-family: 'Cormorant Garamond', serif;
      font-weight: 300;
      font-size: clamp(2.8rem, 6vw, 4rem);
      line-height: 1.05;
      letter-spacing: -0.02em;
    }

    h1 em {
      font-style: italic;
      color: var(--ink-soft);
    }

    .card {
      background: #fff;
      border: 1px solid var(--line);
      padding: 2.5rem;
      position: relative;
      animation: fadeUp 0.9s 0.1s var(--ease) both;
    }

    .card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--gold), var(--gold-light), transparent);
    }

    .field-group {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0 1.25rem;
    }

    .field {
      position: relative;
      margin-bottom: 1.5rem;
    }

    .field.full { grid-column: 1 / -1; }

    .field label {
      display: block;
      font-size: 10px;
      font-weight: 500;
      letter-spacing: 0.2em;
      text-transform: uppercase;
      color: var(--ink-ghost);
      margin-bottom: 0.45rem;
      transition: color 0.2s;
    }

    .field:focus-within label { color: var(--gold); }
    .field.has-error label   { color: var(--red) !important; }

    .field input,
    .field textarea {
      width: 100%;
      background: var(--paper);
      border: none;
      border-bottom: 1px solid var(--line);
      padding: 0.65rem 0;
      font-family: 'DM Sans', sans-serif;
      font-size: 15px;
      font-weight: 300;
      color: var(--ink);
      outline: none;
      transition: border-color 0.3s var(--ease), background 0.2s;
      -webkit-appearance: none;
      border-radius: 0;
    }

    .field input::placeholder,
    .field textarea::placeholder {
      color: var(--ink-ghost);
      font-style: italic;
      font-family: 'Cormorant Garamond', serif;
      font-size: 15px;
    }

    .field input:focus,
    .field textarea:focus {
      border-bottom-color: var(--gold);
      background: rgba(184,154,106,0.04);
    }

    /* Error state */
    .field.has-error input,
    .field.has-error textarea {
      border-bottom-color: var(--red);
      background: var(--red-bg);
    }

    .field textarea {
      resize: none;
      height: 96px;
      padding-top: 0.65rem;
    }

    /* Animated underline (gold on focus, hidden on error) */
    .field-line {
      position: absolute;
      bottom: 0; left: 0; right: 0;
      height: 1px;
      background: var(--gold);
      transform: scaleX(0);
      transform-origin: left;
      transition: transform 0.4s var(--ease);
      pointer-events: none;
    }

    .field:focus-within .field-line  { transform: scaleX(1); }
    .field.has-error    .field-line  { display: none; }

    /* Inline error message */
    .field-error {
      display: none;
      font-size: 11px;
      color: var(--red);
      margin-top: 5px;
      font-family: 'Cormorant Garamond', serif;
      font-style: italic;
      animation: errorIn 0.25s var(--ease) both;
    }

    .field.has-error .field-error { display: block; }

    @keyframes errorIn {
      from { opacity: 0; transform: translateY(-4px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* Shake animation for invalid submit attempt */
    @keyframes shake {
      0%, 100% { transform: translateX(0); }
      20%       { transform: translateX(-6px); }
      40%       { transform: translateX(6px); }
      60%       { transform: translateX(-4px); }
      80%       { transform: translateX(4px); }
    }

    .shake { animation: shake 0.4s var(--ease); }

    input[type="hidden"] { display: none; }

    .submit-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-top: 0.25rem;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .privacy-note {
      font-size: 11px;
      color: var(--ink-ghost);
      font-style: italic;
      font-family: 'Cormorant Garamond', serif;
    }

    #submitBtn {
      cursor: pointer;
      background: var(--ink);
      color: #fff;
      border: none;
      font-family: 'DM Sans', sans-serif;
      font-size: 11px;
      font-weight: 500;
      letter-spacing: 0.22em;
      text-transform: uppercase;
      padding: 0.9rem 2.2rem;
      position: relative;
      overflow: hidden;
      transition: transform 0.15s;
    }

    #submitBtn::after {
      content: '';
      position: absolute;
      inset: 0;
      background: var(--gold);
      transform: translateX(-100%);
      transition: transform 0.4s var(--ease);
    }

    #submitBtn:hover::after { transform: translateX(0); }
    #submitBtn span { position: relative; z-index: 1; }
    #submitBtn:active { transform: scale(0.98); }
    #submitBtn:disabled { opacity: 0.5; pointer-events: none; }

    .footer-note {
      margin-top: 1.5rem;
      text-align: center;
      font-size: 11px;
      color: var(--ink-ghost);
      font-family: 'Cormorant Garamond', serif;
      font-style: italic;
      animation: fadeUp 1s 0.2s var(--ease) both;
    }

    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(18px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 520px) {
      .card { padding: 1.75rem 1.25rem; }
      .field-group { grid-template-columns: 1fr; }
      h1 { font-size: 2.4rem; }
    }
  </style>
</head>

<body>

  <div class="wrapper">

    <div class="masthead">
      <div class="eyebrow">Get in touch</div>
      <h1>Let's start a<br><em>conversation.</em></h1>
    </div>

    <div class="card">

      <form id="contactForm" novalidate>

        <input type="hidden" name="csrf_token" value="<?php echo CSRF::generate(); ?>">
        <input type="hidden" name="recaptcha_token" id="recaptchaToken">
        <!-- Honeypot: must stay empty -->
        <input type="hidden" name="website" value="">

        <div class="field-group">

          <div class="field" id="field-name">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" placeholder="Your name" autocomplete="name">
            <div class="field-line"></div>
            <span class="field-error" id="err-name"></span>
          </div>

          <div class="field" id="field-email">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" autocomplete="email">
            <div class="field-line"></div>
            <span class="field-error" id="err-email"></span>
          </div>

          <div class="field" id="field-phone">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone" placeholder="+1 (000) 000-0000" autocomplete="tel">
            <div class="field-line"></div>
            <span class="field-error" id="err-phone"></span>
          </div>

          <div class="field" id="field-subject">
            <label for="subject">Subject</label>
            <input type="text" id="subject" name="subject" placeholder="How can we help?">
            <div class="field-line"></div>
            <span class="field-error" id="err-subject"></span>
          </div>

          <div class="field full" id="field-message">
            <label for="message">Message</label>
            <textarea id="message" name="message" placeholder="Tell us about your inquiry…"></textarea>
            <div class="field-line"></div>
            <span class="field-error" id="err-message"></span>
          </div>

        </div>

        <div class="submit-row">
          <span class="privacy-note">Protected by reCAPTCHA v3</span>
          <button type="submit" id="submitBtn"><span>Send Message →</span></button>
        </div>

      </form>

    </div>

    <p class="footer-note">We typically respond within one business day.</p>

  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://www.google.com/recaptcha/api.js?render=6LfvDvUsAAAAAFZJGspHnIcOTgX4cadJxEqZOpyi"></script>

  <script>
  $(function () {

    // ── Toast config ────────────────────────────────────────────────────────
    const Toast = Swal.mixin({
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 4000,
      timerProgressBar: true
    });

    // ── Client-side rules (mirrors server rules exactly) ────────────────────
    const rules = {
      name: [
        { test: v => v.length > 0,                      msg: 'Name is required.' },
        { test: v => v.length >= 2,                     msg: 'Name must be at least 2 characters.' },
        { test: v => v.length <= 100,                   msg: 'Name must not exceed 100 characters.' },
        { test: v => /^[\p{L}\s\-'\.]+$/u.test(v),     msg: 'Name contains invalid characters.' }
      ],
      email: [
        { test: v => v.length > 0,                      msg: 'Email address is required.' },
        { test: v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v), msg: 'Please enter a valid email address.' },
        { test: v => v.length <= 254,                   msg: 'Email address is too long.' }
      ],
      phone: [
        { test: v => v.length > 0,                      msg: 'Phone number is required.' },
        { test: v => /^[\+]?[\d\s\-\(\)]{7,20}$/.test(v), msg: 'Please enter a valid phone number.' }
      ],
      subject: [
        { test: v => v.length > 0,                      msg: 'Subject is required.' },
        { test: v => v.length >= 3,                     msg: 'Subject must be at least 3 characters.' },
        { test: v => v.length <= 150,                   msg: 'Subject must not exceed 150 characters.' }
      ],
      message: [
        { test: v => v.length > 0,                      msg: 'Message is required.' },
        { test: v => v.length >= 10,                    msg: 'Message must be at least 10 characters.' },
        { test: v => v.length <= 5000,                  msg: 'Message must not exceed 5000 characters.' }
      ]
    };

    // ── Validate a single field, return error string or null ────────────────
    function validateField(name, value) {
      const fieldRules = rules[name];
      if (!fieldRules) return null;
      for (const rule of fieldRules) {
        if (!rule.test(value.trim())) return rule.msg;
      }
      return null;
    }

    // ── Show / clear error on a field ───────────────────────────────────────
    function setError(name, msg) {
      const $field = $('#field-' + name);
      const $err   = $('#err-'   + name);
      if (msg) {
        $field.addClass('has-error');
        $err.text(msg);
      } else {
        $field.removeClass('has-error');
        $err.text('');
      }
    }

    // ── Apply a server errors map { name: msg, email: msg, … } ─────────────
    function applyServerErrors(errors) {
      $.each(errors, function (field, msg) { setError(field, msg); });
      // Scroll to first error
      const $first = $('.field.has-error').first();
      if ($first.length) {
        $('html, body').animate({ scrollTop: $first.offset().top - 80 }, 300);
      }
    }

    // ── Clear all errors ────────────────────────────────────────────────────
    function clearAllErrors() {
      Object.keys(rules).forEach(name => setError(name, null));
    }

    // ── Validate entire form, return true if all pass ───────────────────────
    function validateAll() {
      let valid = true;
      Object.keys(rules).forEach(function (name) {
        const val = $('#' + name).val() || '';
        const err = validateField(name, val);
        setError(name, err);
        if (err) valid = false;
      });
      return valid;
    }

    // ── Live validation: clear error as soon as field becomes valid ─────────
    Object.keys(rules).forEach(function (name) {
      $('#' + name).on('input blur', function () {
        const err = validateField(name, $(this).val() || '');
        setError(name, err);
      });
    });

    // ── Form submit ─────────────────────────────────────────────────────────
    $('#contactForm').on('submit', function (e) {
      e.preventDefault();

      clearAllErrors();

      // 1. Client-side validation gate
      if (!validateAll()) {
        // Shake the button to signal failure
        const $btn = $('#submitBtn');
        $btn.addClass('shake');
        setTimeout(() => $btn.removeClass('shake'), 450);
        Toast.fire({ icon: 'warning', title: 'Please fix the errors below.' });
        return;
      }

      const form = $(this);
      const btn  = $('#submitBtn');

      btn.prop('disabled', true).find('span').text('Verifying…');

      // 2. reCAPTCHA then AJAX
      grecaptcha.ready(function () {
        grecaptcha.execute('6LfvDvUsAAAAAFZJGspHnIcOTgX4cadJxEqZOpyi', { action: 'contact_submit' })
          .then(function (token) {

            $('#recaptchaToken').val(token);

            $.ajax({
              url:      'submit.php',
              type:     'POST',
              data:     form.serialize(),
              dataType: 'json',

              beforeSend: function () {
                btn.find('span').text('Sending…');
              },

              success: function (res) {
                if (res.status === 'success') {
                  Toast.fire({ icon: 'success', title: res.message || 'Message sent — thank you!' });
                  form[0].reset();
                  clearAllErrors();
                } else {
                  // Server returned field-level errors (422)
                  if (res.errors && typeof res.errors === 'object') {
                    applyServerErrors(res.errors);
                    Toast.fire({ icon: 'error', title: res.message || 'Please fix the errors below.' });
                  } else {
                    Toast.fire({ icon: 'error', title: res.message || 'Something went wrong.' });
                  }
                }
              },

              error: function (xhr) {
                // Parse JSON from non-2xx responses too
                let msg = 'Server error. Please try again.';
                try {
                  const body = JSON.parse(xhr.responseText);
                  if (body.errors) { applyServerErrors(body.errors); }
                  if (body.message) { msg = body.message; }
                } catch (_) {}
                Toast.fire({ icon: 'error', title: msg });
              },

              complete: function () {
                btn.prop('disabled', false).find('span').text('Send Message →');
              }
            });
          });
      });
    });

  });
  </script>

</body>
</html>