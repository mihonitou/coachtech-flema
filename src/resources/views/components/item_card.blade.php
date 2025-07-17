@php use Illuminate\Support\Str; @endphp

<div class="item-card">
    <div class="item-image-container">
        <a href="{{ route('items.show', $item) }}">
            @if ($item->sold)
            <div class="sold-label">Sold</div>
            @endif
            <img src="{{ Str::startsWith($item->image_path, ['http://', 'https://']) ? $item->image_path : asset('storage/' . $item->image_path) }}"
                alt="{{ $item->name }}" class="item-image">
        </a>
    </div>

    <div class="item-name">{{ $item->name }}</div>
</div>