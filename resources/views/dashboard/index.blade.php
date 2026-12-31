@extends('layouts.app')

@section('title', 'Dashboard - App manager')

@section('content')
<main class="container">
    @if ($errors->any())
        <div class="flash error">{{ $errors->first() }}</div>
    @endif

    <div class="page-heading">
        <div>
            <h2>Welcome back, {{ auth()->user()->name }}</h2>
            <p class="page-subtitle">Here’s how your redirects are performing.</p>
        </div>
    </div>

    <section class="stats-grid" aria-label="Redirect statistics">
        <article class="stat-card">
            <span class="stat-label">Total redirects</span>
            <strong class="stat-value">{{ $stats->total }}</strong>
            <span class="stat-hint">All current links</span>
        </article>
        <article class="stat-card">
            <span class="stat-label">Active</span>
            <strong class="stat-value">{{ $stats->active }}</strong>
            <span class="stat-hint">Available to visitors</span>
        </article>
        <article class="stat-card">
            <span class="stat-label">Disabled</span>
            <strong class="stat-value">{{ $stats->disabled }}</strong>
            <span class="stat-hint">Not currently redirecting</span>
        </article>
    </section>

    <section>
        <div class="page-heading">
            <div>
                <h2>All redirects</h2>
                <p class="page-subtitle">Manage, search, and monitor your short links.</p>
            </div>
            <a href="{{ route('redirects.create') }}" class="btn">Create redirect</a>
        </div>
        <form method="GET" action="{{ route('dashboard') }}" class="search-form" style="margin-bottom:1rem;">
            <input type="text" name="search" placeholder="Search application, slug, or URL" value="{{ $search }}">
            <button type="submit" class="btn">Search</button>
            @if ($search !== '')
                <a href="{{ route('dashboard') }}" class="btn secondary">Clear</a>
            @endif
        </form>
        @if ($redirects->count() > 0)
        <div class="dashboard-table-wrap">
            <table class="dashboard-table">
                <thead>
                <tr>
                    <th>Application</th>
                    <th>Slug</th>
                    <th>Destination</th>
                    <th>Short URL</th>
                    <th>Status</th>
                    <th>Created by</th>
                    <th>Created</th>
                    <th class="dashboard-actions-heading">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($redirects as $redirect)
                    @php($shortUrl = request()->getSchemeAndHttpHost().'/'.$redirect->slug)
                    <tr>
                        <td class="application-cell">{{ $redirect->application_name ?: '—' }}</td>
                        <td class="slug-cell">{{ $redirect->slug }}</td>
                        <td class="url-cell">{{ $redirect->url }}</td>
                        <td class="short-url-cell">
                            <a class="full-url" href="{{ $shortUrl }}" target="_blank" rel="noopener noreferrer">{{ $shortUrl }}</a>
                            <button type="button" class="copy-btn" data-url="{{ $shortUrl }}" aria-label="Copy {{ $shortUrl }}" title="Copy short URL">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                <span class="copy-label">Copy</span>
                            </button>
                            <span class="copy-feedback" role="status" aria-live="polite"></span>
                        </td>
                        <td><span class="badge {{ $redirect->is_active ? 'active' : 'inactive' }}">
                            {{ $redirect->is_active ? 'Active' : 'Disabled' }}
                        </span></td>
                        <td>{{ $redirect->creator_name ?: 'Unknown admin' }}</td>
                        <td class="created-cell">{{ \Illuminate\Support\Carbon::parse($redirect->created_at)->format('M j, Y g:i A') }}</td>
                        <td class="actions-cell">
                            <div class="row-actions">
                                <a href="{{ route('redirects.edit', $redirect->id) }}" class="table-action table-action-edit">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14 6 4 4M4 20l4.3-.9L19 8.4a2.1 2.1 0 0 0-3-3L5.3 16.1 4 20Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('redirects.manage') }}" onsubmit="return confirm('Toggle this redirect?');">
                                    @csrf
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="{{ $redirect->id }}">
                                    <button type="submit" class="table-action table-action-toggle">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v9m6.36-5.36a8 8 0 1 1-12.72 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        {{ $redirect->is_active ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('redirects.manage') }}" onsubmit="return confirm('Soft-delete this redirect? The slug stays taken.');">
                                    @csrf
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="{{ $redirect->id }}">
                                    <button type="submit" class="table-action table-action-delete">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16m-10 4v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($redirects->lastPage() > 1)
        <div class="pagination">
            @for ($page = 1; $page <= $redirects->lastPage(); $page++)
                @if ($page === $redirects->currentPage())
                    <span class="current">{{ $page }}</span>
                @else
                    <a href="{{ $redirects->url($page) }}">{{ $page }}</a>
                @endif
            @endfor
        </div>
        @endif
        @else
        <div class="empty">No redirects found.</div>
        @endif
    </section>

</main>
<script>
async function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            return;
        } catch (error) {
            // Fall back to the selection-based copy for clipboard permission failures.
        }
    }

    const temporaryInput = document.createElement('textarea');
    temporaryInput.value = text;
    temporaryInput.setAttribute('readonly', '');
    temporaryInput.style.position = 'fixed';
    temporaryInput.style.opacity = '0';
    document.body.appendChild(temporaryInput);
    temporaryInput.select();
    temporaryInput.setSelectionRange(0, text.length);
    let copied = false;
    try {
        copied = document.execCommand('copy');
    } finally {
        temporaryInput.remove();
    }

    if (!copied) {
        throw new Error('Clipboard copy was not permitted.');
    }
}

document.querySelectorAll('.copy-btn').forEach((button) => {
    button.addEventListener('click', async () => {
        const feedback = button.parentElement.querySelector('.copy-feedback');
        const label = button.querySelector('.copy-label');
        button.disabled = true;
        try {
            await copyText(button.dataset.url);
            label.textContent = 'Copied';
            button.classList.add('copied');
            feedback.textContent = 'Short URL copied to clipboard.';
            feedback.classList.remove('copy-failed');
        } catch (error) {
            label.textContent = 'Try again';
            feedback.textContent = 'Copy was blocked. Select the URL above and copy it manually.';
            feedback.classList.add('copy-failed');
        } finally {
            button.disabled = false;
            window.setTimeout(() => {
                label.textContent = 'Copy';
                button.classList.remove('copied');
            }, 1800);
        }
    });
});
</script>
@endsection
