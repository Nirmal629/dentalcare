<div class="page-contact-form" id="visitor-review">
    <h2>Share your experience</h2>
    <p>Your review will appear only after approval. Please avoid sharing medical or other private details. Your display name and review will be public if approved.</p>
    @if (session('review_status'))<p role="status">{{ session('review_status') }}</p>@endif
    @if ($errors->any())
        <div role="alert"><p>Please check your review:</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="post" action="{{ route('reviews.submit') }}">
        @csrf
        <div class="form-grid">
            <label>Display name<input name="display_name" required maxlength="160" autocomplete="nickname" value="{{ old('display_name') }}"></label>
            <label>Rating<select name="rating" required><option value="">Choose a rating</option>@for ($rating = 5; $rating >= 1; $rating--)<option value="{{ $rating }}" @selected((string) old('rating') === (string) $rating)>{{ $rating }} out of 5</option>@endfor</select></label>
            <label class="form-full">Your review<textarea name="review_text" required minlength="10" maxlength="4000" rows="4">{{ old('review_text') }}</textarea></label>
        </div>
        <div hidden aria-hidden="true"><label>Leave this field empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
        <label><input type="checkbox" name="consent_confirmed" value="1" required @checked(old('consent_confirmed'))> I agree to publication of my display name, rating and review after approval.</label>
        <button type="submit" class="button form-submit">Submit review for approval</button>
    </form>
</div>
