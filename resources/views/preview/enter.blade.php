<form class="launch" method="post" action="{{ route('preview.enter') }}">
    @csrf
    <input type="hidden" name="role" value="admin">
    <button type="submit">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M10 7.6 17 12l-7 4.4Z" fill="currentColor"/></svg>
        Explore Live Demo <span aria-hidden="true">→</span>
    </button>
    <p>Read-only access · No account required</p>
</form>
