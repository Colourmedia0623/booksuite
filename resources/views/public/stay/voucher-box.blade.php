{{-- Gift voucher code in the checkout summary. --}}
<div class="rp-vbox" data-voucherbox data-check="{{ route('public.stay.voucher', $r) }}">
  <input name="voucher" maxlength="40" placeholder="Gift voucher code" value="{{ old('voucher') }}" aria-label="Gift voucher code" style="text-transform:uppercase">
  <button type="button" data-vapply>Apply</button>
</div>
<p class="rp-vmsg" data-vmsg aria-live="polite">@error('voucher'){{ $message }}@enderror</p>
