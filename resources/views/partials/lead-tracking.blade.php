{{--
    Lead tracking for GA4 (gtag) or GTM (dataLayer): phone_click, whatsapp_click, email_click, form_submit,
    and generate_lead once when the thank-you page loads (/thank-you/ or /ar/thank-you/).
    All lead forms post to /request-demo and the server redirects to the thank-you page (no AJAX),
    so generate_lead on that page counts saved requests (once per browser session).
--}}
<script>
(function () {
  function send(name, params) {
    params = params || {};
    params.page_path = location.pathname;
    if (typeof window.gtag === 'function') {
      window.gtag('event', name, params);
    } else {
      window.dataLayer = window.dataLayer || [];
      var o = { event: name }; for (var k in params) o[k] = params[k];
      window.dataLayer.push(o);
    }
  }

  // Phone, WhatsApp and email clicks
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a) return;
    var href = a.getAttribute('href') || '';
    var text = (a.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 80);
    var base = { link_url: href.slice(0, 120), cta_text: text };
    if (href.indexOf('tel:') === 0) send('phone_click', base);
    else if (href.indexOf('wa.me') > -1 || href.indexOf('api.whatsapp.com') > -1) send('whatsapp_click', base);
    else if (href.indexOf('mailto:') === 0) send('email_click', base);
  }, true);

  // Form submit (demo form, Setup Builder, quote form)
  document.addEventListener('submit', function (e) {
    var f = e.target;
    send('form_submit', { form_id: f.id || f.getAttribute('name') || 'form', form_action: (f.getAttribute('action') || '').slice(0, 100) });
  }, true);

  // Lead confirmation: fires once when the thank-you page loads (English or Arabic)
  if (/^\/(?:ar\/)?thank-you\/?$/.test(location.pathname)) {
    try {
      if (!sessionStorage.getItem('lead_sent')) {
        sessionStorage.setItem('lead_sent', '1');
        send('generate_lead', { lead_source: document.referrer || 'direct' });
      }
    } catch (err) { send('generate_lead', {}); }
  }
})();
</script>
