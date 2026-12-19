<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-about">
                <a href="{{ route('home') }}" class="logo">{{ $site['site_name'] }}</a>
                <p>{{ $site['site_description'] }}</p>
            </div>
            <div class="footer-col">
                <h2>Browse</h2>
                <ul>
                    <li><a href="{{ route('catalog') }}">All manga</a></li>
                    <li><a href="{{ route('popular') }}">Popular</a></li>
                    <li><a href="{{ route('genres.index') }}">Genres</a></li>
                    <li><a href="{{ route('community') }}">Community</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h2>Your REED</h2>
                <ul>
                    <li><a href="{{ route('bookmarks') }}">Bookmarks and history</a></li>
                    @auth
                        <li><a href="{{ route('profile') }}">Profile</a></li>
                    @else
                        <li><a href="{{ route('login') }}">Sign in</a></li>
                        <li><a href="{{ route('register') }}">Create an account</a></li>
                    @endauth
                    <li><a href="{{ route('premium') }}">Premium</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h2>Help and contact</h2>
                <ul>
                    <li><a href="{{ route('help') }}">Help</a></li>
                    <li><a href="{{ route('terms') }}">Terms</a></li>
                    <li><a href="{{ route('privacy') }}">Privacy</a></li>
                </ul>
                @if (! empty($site['contact_email']) || ! empty($site['contact_instagram']))
                    <ul class="footer-contact" style="margin-top: 12px">
                        @if (! empty($site['contact_email']))
                            <li><x-icon name="mail" /><a href="mailto:{{ $site['contact_email'] }}">{{ $site['contact_email'] }}</a></li>
                        @endif
                        @if (! empty($site['contact_instagram']))
                            <li><x-icon name="instagram" /><a href="https://www.instagram.com/{{ ltrim($site['contact_instagram'], '@') }}/" rel="noopener" target="_blank">{{ $site['contact_instagram'] }}<span class="sr-only"> on Instagram (opens in a new tab)</span></a></li>
                        @endif
                    </ul>
                @endif
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; {{ now()->year }} {{ $site['site_name'] }}{{ ! empty($site['footer_note']) ? ' '.$site['footer_note'] : '' }}</span>
            <span>Series titles, names and artwork belong to their creators and publishers.</span>
        </div>
    </div>
</footer>
