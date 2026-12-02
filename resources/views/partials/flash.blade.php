@if (session('success') || session('error') || session('status') || $errors->any() || session('info'))
    <div class="alerts" role="status" aria-live="polite">
        @if (session('success'))
            <div class="alert alert--success">
                <i class="fas fa-circle-check" aria-hidden="true"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert--error">
                <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (session('status'))
            <div class="alert alert--success">
                <i class="fas fa-circle-check" aria-hidden="true"></i>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('info'))
            <div class="alert alert--info">
                <i class="fas fa-circle-info" aria-hidden="true"></i>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert--error">
                <i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif
    </div>
@endif
