<form id="appointment" class="appointment-form page-contact-form" data-whatsapp-url="{{ $whatsappLink }}" data-whatsapp-appointment-intro="{{ data_get($siteCopy, 'home.appointment.whatsapp_appointment_intro') }}" data-whatsapp-contact-intro="{{ str_replace('{clinic}', $clinic['name'], data_get($siteCopy, 'home.appointment.whatsapp_contact_intro')) }}" data-clinic-name="{{ $clinic['name'] }}" data-label-first-name="{{ data_get($siteCopy, 'home.appointment.first_name') }}" data-label-last-name="{{ data_get($siteCopy, 'home.appointment.last_name') }}" data-label-full-name="{{ data_get($siteCopy, 'home.appointment.full_name') }}" data-label-phone="{{ data_get($siteCopy, 'home.appointment.phone') }}" data-label-email="{{ data_get($siteCopy, 'home.appointment.email') }}" data-label-clinic="{{ data_get($siteCopy, 'home.appointment.clinic') }}" data-label-concern="{{ data_get($siteCopy, 'home.appointment.concern') }}" data-label-message="{{ data_get($siteCopy, 'home.appointment.message') }}" aria-label="{{ data_get($siteCopy, 'home.appointment.form_aria') }}">
    <h3>{{ data_get($siteCopy, 'home.appointment.form_title') }}</h3>
    <p>{{ data_get($siteCopy, 'home.appointment.form_description') }}</p>
    <div class="form-grid">
        <label>{{ data_get($siteCopy, 'home.appointment.first_name') }}<input name="first_name" autocomplete="given-name" required></label>
        <label>{{ data_get($siteCopy, 'home.appointment.last_name') }}<input name="last_name" autocomplete="family-name" required></label>
        <label>{{ data_get($siteCopy, 'home.appointment.phone') }}<input name="phone" type="tel" autocomplete="tel" required></label>
        <label>{{ data_get($siteCopy, 'home.appointment.email') }}<input name="email" type="email" autocomplete="email"></label>
        <label class="form-full">{{ data_get($siteCopy, 'home.appointment.clinic') }}
            <select name="clinic">
                @foreach (data_get($homepage, 'appointment.available_clinics', []) as $availableClinic)
                    <option>{{ $availableClinic }}</option>
                @endforeach
            </select>
        </label>
        <label class="form-full">{{ data_get($siteCopy, 'home.appointment.concern') }}<textarea name="concern" rows="4" placeholder="{{ data_get($siteCopy, 'home.appointment.concern_placeholder') }}"></textarea></label>
    </div>
    <button class="button form-submit" type="submit">{{ data_get($siteCopy, 'home.appointment.send_request') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></button>
    <small class="form-privacy">{{ data_get($siteCopy, 'home.appointment.form_privacy') }}</small>
</form>
