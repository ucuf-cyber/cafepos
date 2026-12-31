@foreach(['success', 'error'] as $type)
    @if(session($type))
    <div hidden data-testid="flash-{{ $type }}">{{ session($type) }}</div>
    <script>addEventListener('DOMContentLoaded', () => toast({{ Js::from(session($type)) }}, '{{ $type }}'{{ $type === 'error' ? ', 6000' : '' }}));</script>
    @endif
@endforeach
