<form id="appointment" class="appointment-form page-contact-form" data-whatsapp-url="{{ $whatsappLink }}" aria-label="Appointment request form">
    <h3>Get in touch with us</h3>
    <p>Share your details and the clinic will follow up to confirm availability.</p>
    <div class="form-grid">
        <label>First name<input name="first_name" autocomplete="given-name" required></label>
        <label>Last name<input name="last_name" autocomplete="family-name" required></label>
        <label>Phone<input name="phone" type="tel" autocomplete="tel" required></label>
        <label>Email<input name="email" type="email" autocomplete="email"></label>
        <label class="form-full">Clinic
            <select name="clinic">
                @foreach (config('homepage.appointment.available_clinics', []) as $availableClinic)
                    <option>{{ $availableClinic }}</option>
                @endforeach
            </select>
        </label>
        <label class="form-full">How can we help?<textarea name="concern" rows="4" placeholder="Tell us briefly about your dental concern"></textarea></label>
    </div>
    <button class="button form-submit" type="submit">Send appointment request <svg class="icon"><use href="#icon-arrow-up-right"/></svg></button>
    <small class="form-privacy">Your details will be used only to respond to your appointment request.</small>
</form>
