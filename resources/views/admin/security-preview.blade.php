<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>What guests see when Turnstile isn’t sure · BookSuite</title>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<style>
body { font-family: system-ui, -apple-system, Segoe UI, sans-serif; background: #f7f4f0; color: #222; margin: 0; padding: 40px 20px; }
.box { max-width: 640px; margin: 0 auto; background: #fff; border: 1px solid #e6e0d6; border-radius: 14px; padding: 28px; }
.note { background: #fff7e0; border: 1px solid #f0dca0; border-radius: 10px; padding: 12px 14px; font-size: 14px; margin-bottom: 22px; }
label { display: flex; gap: 8px; align-items: center; margin: 10px 0; font-size: 15px; }
.btn { background: #345e41; color: #fff; border: 0; padding: 15px 30px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; font-size: 14px; cursor: pointer; margin-top: 14px; }
.cf-turnstile { margin-top: 18px; }
a { color: inherit; }
</style>
</head>
<body>
<div class="box">
  <p class="note">Preview only, using Cloudflare’s test key, which always asks. Real guests only see this box when Cloudflare isn’t sure about them; nearly everyone sees nothing. <a href="{{ route('admin.security') }}">Back to Security</a></p>
  <p style="margin:0 0 6px;color:#666">The end of a booking form, as a guest would see it:</p>
  <label><input type="checkbox"> Send me news and offers by email. I can unsubscribe at any time.</label>
  <label><input type="checkbox" checked> I agree to the booking terms.</label>
  <div class="cf-turnstile" data-sitekey="3x00000000000000000000FF" data-theme="light"></div>
  <button class="btn" type="button" onclick="this.textContent='Book this property (preview: nothing is sent)'">Book this property</button>
</div>
</body>
</html>
