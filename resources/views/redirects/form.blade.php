@extends('layouts.app')

@section('title', isset($redirect) ? 'Edit Redirect - App manager' : 'Create Redirect - App manager')

@section('content')
<main class="container create-redirect-page">
    <div class="create-page-heading">
        <div>
            <a class="create-back-link" href="{{ route('dashboard') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Back to dashboard
            </a>
            <p class="create-eyebrow">LINK MANAGEMENT</p>
            <h2>{{ isset($redirect) ? 'Edit redirect' : 'Create a redirect' }}</h2>
            <p class="page-subtitle">{{ isset($redirect) ? 'Update the application details and short link.' : 'Set up an application listing and give it a memorable short link.' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="flash error create-errors" role="alert">
            <strong>Check the details below</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="create-redirect-layout">
        <form class="create-redirect-form" method="POST" action="{{ isset($redirect) ? route('redirects.update', $redirect->id) : route('redirects.store') }}" enctype="multipart/form-data">
            @csrf
            <section class="create-form-section" aria-labelledby="application-details-title">
                <div class="create-section-heading">
                    <span class="create-section-number">01</span>
                    <div>
                        <h3 id="application-details-title">Application details</h3>
                        <p>Give people the context they need before opening your link.</p>
                    </div>
                </div>

                <div class="field-group">
                    <label for="application_name">Application name <span class="required-mark">*</span></label>
                    <input type="text" id="application_name" name="application_name" required maxlength="150"
                           placeholder="e.g. Employee Portal" value="{{ old('application_name', $redirect->application_name ?? '') }}">
                </div>
                <div class="field-group">
                    <label for="description">Description <span class="optional-mark">Optional</span></label>
                    <textarea id="description" name="description" maxlength="2000" rows="3"
                              placeholder="A short explanation of what this application is for.">{{ old('description', $redirect->description ?? '') }}</textarea>
                </div>
            </section>

            <section class="create-form-section" aria-labelledby="link-settings-title">
                <div class="create-section-heading">
                    <span class="create-section-number">02</span>
                    <div>
                        <h3 id="link-settings-title">Short link &amp; destination</h3>
                        <p>Choose the public address and where it should take people.</p>
                    </div>
                </div>

                <div class="field-group">
                    <label for="slug">Short link slug <span class="required-mark">*</span></label>
                    <div class="slug-input-wrap">
                        <span class="slug-prefix">{{ rtrim(url('/'), '/') }}/</span>
                        <input type="text" id="slug" name="slug" required maxlength="100"
                               placeholder="employee-portal" value="{{ old('slug', $redirect->slug ?? '') }}" autocomplete="off">
                    </div>
                    <div class="field-hint">Use lowercase letters, numbers, hyphens, or underscores.</div>
                </div>
                <div class="field-group">
                    <label for="preview_url">Preview URL <span class="readonly-tag">READ ONLY</span></label>
                    <input class="preview-url-input" type="url" id="preview_url" data-base-url="{{ url('/') }}"
                           value="{{ url('/').'/'.old('slug', $redirect->slug ?? '') }}" readonly aria-live="polite">
                </div>
                <div class="field-group">
                    <label for="url">Destination URL <span class="required-mark">*</span></label>
                    <input type="url" id="url" name="url" required
                           placeholder="https://example.com/application" value="{{ old('url', $redirect->url ?? '') }}">
                    <div class="field-hint">Use a full address starting with https:// or http://.</div>
                </div>
            </section>

            <section class="create-form-section create-form-section-last" aria-labelledby="appearance-title">
                <div class="create-section-heading">
                    <span class="create-section-number">03</span>
                    <div>
                        <h3 id="appearance-title">Appearance &amp; availability</h3>
                        <p>Add an optional image and choose whether the link is live immediately.</p>
                    </div>
                </div>

                <div class="field-group">
                    <label for="image">Application icon or image <span class="optional-mark">Optional</span></label>
                    <label class="image-upload" for="image">
                        <span class="image-upload-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <span class="image-upload-copy">
                            <strong id="image-file-name">{{ !empty($redirect->image_path) ? 'Current image will be kept unless replaced' : 'Choose an image to upload' }}</strong>
                            <span>JPG, PNG, or WebP · up to 4 MB</span>
                        </span>
                        <span class="image-upload-action">Browse</span>
                        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                    </label>
                </div>

                <div class="availability-row">
                    <div class="availability-copy">
                        <span class="availability-indicator {{ old('is_active', $redirect->is_active ?? true) ? '' : 'is-disabled' }}" aria-hidden="true"></span>
                        <span>
                            <strong>Enable this redirect</strong>
                            <small id="availability-hint">{{ old('is_active', $redirect->is_active ?? true) ? 'The short link will be available as soon as it is created.' : 'The short link will be saved but not available to visitors.' }}</small>
                        </span>
                    </div>
                    <label class="switch-control" for="is_active">
                        <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $redirect->is_active ?? true))>
                        <span class="switch-track" aria-hidden="true"></span>
                        <span class="visually-hidden">Enable this redirect</span>
                    </label>
                </div>
            </section>

            <div class="create-form-footer">
                <p>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7"/><path d="M5 20a7 7 0 0 1 14 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    Created by <strong>{{ $redirect->creator_name ?? auth()->user()->name }}</strong>
                    <span>{{ isset($redirect) ? 'Created '.\Illuminate\Support\Carbon::parse($redirect->created_at)->format('M j, Y g:i A') : 'Creation time is recorded automatically.' }}</span>
                </p>
                <div class="create-form-actions">
                    <a href="{{ route('dashboard') }}" class="btn secondary">Cancel</a>
                    <button type="submit" class="btn">
                        {{ isset($redirect) ? 'Save changes' : 'Create redirect' }}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
            </div>
        </form>

        <aside class="create-preview-column" aria-label="Live application preview">
            <div class="create-preview-card">
                <div class="create-preview-heading">
                    <span class="create-preview-dot" aria-hidden="true"></span>
                    <span>LIVE PREVIEW</span>
                </div>
                <p class="create-preview-label">PUBLIC DIRECTORY CARD</p>
                <div class="create-preview-app">
                    <div class="create-preview-icon" id="preview-icon">
                        <img id="preview-image" alt="" data-existing-image-url="{{ !empty($redirect->image_path) ? asset('storage/'.$redirect->image_path) : '' }}" src="{{ !empty($redirect->image_path) ? asset('storage/'.$redirect->image_path) : '' }}" @if (empty($redirect->image_path)) hidden @endif>
                        <span id="preview-icon-placeholder" aria-hidden="true" @if (!empty($redirect->image_path)) hidden @endif>
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M10 13a5 5 0 0 0 7.07 0l3-3A5 5 0 0 0 13 2.93l-1.72 1.72m2.72 6.35a5 5 0 0 0-7.07 0l-3 3A5 5 0 0 0 11 21.07l1.72-1.72" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                    </div>
                    <div class="create-preview-copy">
                        <h4 id="preview-name">{{ old('application_name', $redirect->application_name ?? '') ?: 'Application name' }}</h4>
                            <p id="preview-description">{{ old('description', $redirect->description ?? '') ?: 'Your app description will appear here.' }}</p>
                    </div>
                    <span class="create-preview-arrow" aria-hidden="true">↗</span>
                </div>
                <div class="create-preview-url">
                    <span>SHORT LINK</span>
                    <strong id="preview-slug">/{{ old('slug', $redirect->slug ?? '') ?: 'your-short-link' }}</strong>
                </div>
                <div class="create-preview-status {{ old('is_active', $redirect->is_active ?? true) ? '' : 'is-disabled' }}">
                    <span aria-hidden="true"></span>
                    <span id="preview-status">{{ old('is_active', $redirect->is_active ?? true) ? 'Enabled and ready to share' : 'Disabled until you enable it' }}</span>
                </div>
            </div>
            <div class="create-preview-tip">
                <span class="create-tip-icon" aria-hidden="true">i</span>
                <p>Visitors will see this card in the applications directory. The link opens your destination in a new tab.</p>
            </div>
        </aside>
    </div>
</main>
<script>
    (() => {
        const slugInput = document.getElementById('slug');
        const previewUrl = document.getElementById('preview_url');
        const applicationName = document.getElementById('application_name');
        const description = document.getElementById('description');
        const imageInput = document.getElementById('image');
        const activeInput = document.getElementById('is_active');
        const imageName = document.getElementById('image-file-name');
        const previewImage = document.getElementById('preview-image');
        let currentImageUrl = null;

        const updatePreview = () => {
            const slug = slugInput.value.trim();
            const name = applicationName.value.trim();
            const summary = description.value.trim();
            const enabled = activeInput.checked;
            previewUrl.value = `${previewUrl.dataset.baseUrl.replace(/\/$/, '')}/${slug}`;
            document.getElementById('preview-slug').textContent = `/${slug || 'your-short-link'}`;
            document.getElementById('preview-name').textContent = name || 'Application name';
            document.getElementById('preview-description').textContent = summary || 'Your app description will appear here.';
            document.getElementById('preview-status').textContent = enabled ? 'Enabled and ready to share' : 'Disabled until you enable it';
            document.querySelector('.availability-indicator').classList.toggle('is-disabled', !enabled);
            document.querySelector('.create-preview-status').classList.toggle('is-disabled', !enabled);
            document.getElementById('availability-hint').textContent = enabled
                ? 'The short link will be available as soon as it is created.'
                : 'The short link will be saved but not available to visitors.';
        };

        [slugInput, applicationName, description, activeInput].forEach((input) => {
            input.addEventListener('input', updatePreview);
            input.addEventListener('change', updatePreview);
        });

        imageInput.addEventListener('change', () => {
            const file = imageInput.files[0];
            const existingImageUrl = previewImage.dataset.existingImageUrl;
            imageName.textContent = file ? file.name : (existingImageUrl ? 'Current image will be kept unless replaced' : 'Choose an image to upload');
            if (currentImageUrl) {
                URL.revokeObjectURL(currentImageUrl);
                currentImageUrl = null;
            }
            if (file) {
                currentImageUrl = URL.createObjectURL(file);
                previewImage.src = currentImageUrl;
                previewImage.hidden = false;
                document.getElementById('preview-icon-placeholder').hidden = true;
            } else {
                previewImage.src = existingImageUrl || '';
                previewImage.hidden = !existingImageUrl;
                document.getElementById('preview-icon-placeholder').hidden = Boolean(existingImageUrl);
            }
        });

        updatePreview();
    })();
</script>
@endsection
